<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace local_signupguard\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

defined('MOODLE_INTERNAL') || die();

/** Privacy API for tracked registrations. */
final class provider implements \core_privacy\local\metadata\provider, \core_privacy\local\request\plugin\provider,
        \core_privacy\local\request\core_userlist_provider {
    public static function get_metadata(collection $collection): collection {
        $fields = [];
        foreach (['userid', 'timecreated', 'iphash', 'burst', 'flags', 'notified', 'state'] as $field) {
            $fields[$field] = 'privacy:metadata:' . $field;
        }
        return $collection->add_database_table('local_signupguard', $fields, 'privacy:metadata:local_signupguard');
    }

    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;
        $list = new contextlist();
        if ($DB->record_exists('local_signupguard', ['userid' => $userid])) {
            $list->add_system_context();
        }
        return $list;
    }

    public static function get_users_in_context(userlist $userlist): void {
        if ($userlist->get_context()->contextlevel === CONTEXT_SYSTEM) {
            $userlist->add_from_sql('userid', 'SELECT userid FROM {local_signupguard}', []);
        }
    }

    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $context = \context_system::instance();
        if (!in_array($context->id, $contextlist->get_contextids())) {
            return;
        }
        $record = $DB->get_record('local_signupguard', ['userid' => $contextlist->get_user()->id]);
        if ($record) {
            unset($record->id, $record->userid);
            $record->timecreated = \core_privacy\local\request\transform::datetime($record->timecreated);
            writer::with_context($context)->export_data([get_string('pluginname', 'local_signupguard')], $record);
        }
    }

    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($context->contextlevel === CONTEXT_SYSTEM) {
            $DB->delete_records('local_signupguard');
        }
    }

    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;
        if (in_array(\context_system::instance()->id, $contextlist->get_contextids())) {
            $DB->delete_records('local_signupguard', ['userid' => $contextlist->get_user()->id]);
        }
    }

    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;
        if ($userlist->get_context()->contextlevel === CONTEXT_SYSTEM && $userlist->get_userids()) {
            $DB->delete_records_list('local_signupguard', 'userid', $userlist->get_userids());
        }
    }
}
