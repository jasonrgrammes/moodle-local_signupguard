<?php
// SPDX-License-Identifier: GPL-3.0-or-later
require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->dirroot . '/user/lib.php');

use local_signupguard\review;

admin_externalpage_setup('local_signupguard_review');
$context = context_system::instance();
require_capability('moodle/site:config', $context);
$component = review::COMPONENT;
$views = ['open' => review::OPEN, 'suspended' => review::SUSPENDED, 'dismissed' => review::DISMISSED, 'older' => null];
$view = optional_param('view', 'open', PARAM_ALPHA);
if (!array_key_exists($view, $views)) {
    $view = 'open';
}
$page = min(1000000, max(0, optional_param('page', 0, PARAM_INT)));
$base = new moodle_url('/local/signupguard/index.php', ['view' => $view]);
$url = new moodle_url($base, ['page' => $page]);
$PAGE->set_url($url);
$actions = match ($view) {
    'open' => ['suspend', 'dismiss', 'delete'],
    'suspended' => ['restore', 'delete'],
    'dismissed' => ['reopen'],
    default => [],
};
$actions = array_values(array_filter($actions, static fn(string $action): bool =>
    has_capability($action === 'delete' ? 'moodle/user:delete' : 'moodle/user:update', $context)));
if ($actions) {
    $PAGE->requires->js_init_code("
        const selectAll = document.getElementById('signupguard-selectall');
        if (selectAll) {
            selectAll.addEventListener('change', function() {
                selectAll.form.querySelectorAll('input[name=\"selected[]\"]').forEach(function(input) {
                    input.checked = selectAll.checked;
                });
            });
        }
    ");
}

if (data_submitted()) {
    require_sesskey();
    $action = optional_param('action', '', PARAM_ALPHA);
    if ($action === 'scan') {
        $count = review::scan(false);
        redirect($url, get_string('scanresult', $component, $count));
    }
    $ids = optional_param_array('selected', [], PARAM_INT);
    if (!$ids || !in_array($action, $actions, true)) {
        throw new moodle_exception('invalidaction', $component, $url);
    }
    if ($action === 'delete' && !optional_param('confirmdelete', 0, PARAM_BOOL)) {
        throw new moodle_exception('requireddelete', $component, $url);
    }
    redirect($url, get_string('actionresult', $component, review::moderate($ids, $action)));
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('review', $component));
$settingsurl = new moodle_url('/' . $CFG->admin . '/settings.php', ['section' => 'local_signupguard_settings']);
echo html_writer::div(
    html_writer::link($settingsurl, get_string('opensettings', $component), ['class' => 'btn btn-secondary']),
    'mb-3'
);
$tabs = [];
foreach ($views as $key => $state) {
    $tabs[] = new tabobject($key, new moodle_url('/local/signupguard/index.php', ['view' => $key]),
        get_string('tab' . $key, $component));
}
echo $OUTPUT->tabtree($tabs, $view);
echo html_writer::tag('p', get_string($view === 'older' ? 'olderintro' : 'intro', $component));
if ($view === 'open') {
    $last = (int)get_config($component, 'lastscheduled');
    $lastlabel = $last ? userdate($last) : get_string('notscanned', $component);
    echo html_writer::tag('p', get_string('timing', $component, $lastlabel) . ' · '
        . get_string('serverzone', $component, core_date::get_server_timezone_object()->getName()));
    echo $OUTPUT->single_button(new moodle_url($url, ['action' => 'scan']), get_string('scannow', $component), 'post');
}

$perpage = 50;
$params = ['auth' => 'email', 'host' => $CFG->mnet_localhost_id];
if ($view === 'older') {
    if (!$DB->get_manager()->table_exists('logstore_standard_log')) {
        echo $OUTPUT->notification(get_string('olderunavailable', $component), 'info');
        echo $OUTPUT->footer();
        exit;
    }
    $params += ['cutoff' => time() - 90 * DAYSECS, 'createdevent' => '\\core\\event\\user_created',
        'origin' => 'web', 'guest' => (int)$CFG->siteguest];
    $from = "FROM {user} u
             WHERE u.deleted = 0 AND u.auth = :auth AND u.mnethostid = :host AND u.timecreated >= :cutoff
                   AND NOT EXISTS (SELECT 1 FROM {local_signupguard} g WHERE g.userid = u.id)
                   AND EXISTS (SELECT 1 FROM {logstore_standard_log} l
                                WHERE l.eventname = :createdevent AND l.origin = :origin
                                      AND l.objectid = u.id AND (l.userid = 0 OR l.userid = :guest)
                                      AND l.timecreated BETWEEN u.timecreated AND u.timecreated + 120)";
    $fields = 'u.*, 0 AS flags';
    $sort = 'u.timecreated DESC, u.id DESC';
} else {
    $params['state'] = $views[$view];
    $from = "FROM {user} u
             JOIN {local_signupguard} g ON g.userid = u.id
            WHERE u.deleted = 0 AND u.auth = :auth AND u.mnethostid = :host AND g.state = :state";
    if ($view === 'open') {
        $from .= ' AND g.flags > 0';
    }
    $fields = 'u.*, g.flags';
    $sort = 'g.timecreated DESC, g.id DESC';
}
$total = $DB->count_records_sql("SELECT COUNT(1) $from", $params);
$records = $DB->get_records_sql("SELECT $fields $from ORDER BY $sort", $params, $page * $perpage, $perpage);
if (!$records) {
    echo $OUTPUT->notification(get_string('empty', $component), 'info');
    echo $OUTPUT->paging_bar($total, $page, $perpage, $base);
    echo $OUTPUT->footer();
    exit;
}

$table = new html_table();
$table->head = [get_string('account', $component), get_string('created', $component),
    get_string('accountstatus', $component), get_string('signal', $component)];
if ($actions) {
    array_unshift($table->head, html_writer::empty_tag('input', ['type' => 'checkbox', 'id' => 'signupguard-selectall',
        'aria-label' => get_string('selections', $component)]) . ' ' . get_string('selections', $component));
    echo html_writer::start_tag('form', ['method' => 'post', 'action' => $url->out(false)]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
}
foreach ($records as $user) {
    $account = html_writer::link(new moodle_url('/user/profile.php', ['id' => $user->id]), s(fullname($user)))
        . html_writer::empty_tag('br') . html_writer::tag('small', s($user->username) . ' · ' . s($user->email));
    $status = review::status($user);
    if ($user->suspended) {
        $status .= ' · ' . get_string('suspended', $component);
    }
    $reason = $view === 'older' ? get_string('olderreason', $component) : review::reasons($user->flags);
    $row = [$account, userdate($user->timecreated), s($status), s($reason)];
    if ($actions) {
        $selection = html_writer::empty_tag('input', ['type' => 'checkbox', 'name' => 'selected[]',
            'class' => 'form-check-input position-static', 'value' => $user->id,
            'aria-label' => get_string('select', $component, $user->username)]);
        if (in_array($view, ['open', 'suspended'], true) && review::protected_account($user)) {
            $selection .= ' ' . html_writer::tag('small', get_string('protected', $component));
        }
        array_unshift($row, $selection);
    }
    $table->data[] = $row;
}
echo html_writer::div(html_writer::table($table), 'table-responsive');
if ($actions) {
    $options = [];
    foreach ($actions as $action) {
        $options[$action] = get_string($action, $component);
    }
    echo html_writer::label(get_string('action', $component), 'signupguard-action');
    echo html_writer::select($options, 'action', '', ['' => get_string('choosedots')],
        ['id' => 'signupguard-action', 'class' => 'form-select mb-3']);
    if (in_array('delete', $actions, true)) {
        echo html_writer::div(html_writer::empty_tag('input', ['type' => 'checkbox', 'name' => 'confirmdelete',
            'id' => 'signupguard-delete', 'value' => 1]) . ' '
            . html_writer::label(get_string('confirmdelete', $component), 'signupguard-delete'), 'mb-3');
    }
    echo html_writer::tag('button', get_string('apply', $component), ['type' => 'submit', 'class' => 'btn btn-primary']);
    echo html_writer::end_tag('form');
}
echo $OUTPUT->paging_bar($total, $page, $perpage, $base);
echo $OUTPUT->footer();
