<?php
// SPDX-License-Identifier: GPL-3.0-or-later
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $component = 'local_signupguard';
    $reviewurl = new moodle_url('/local/signupguard/index.php');
    $ADMIN->add('accounts', new admin_externalpage(
        'local_signupguard_review',
        get_string('review', $component),
        $reviewurl
    ));
    $settings = new admin_settingpage('local_signupguard_settings', get_string('pluginname', $component));
    $ADMIN->add('localplugins', $settings);
    if ($ADMIN->fulltree) {
        $settings->add(new admin_setting_heading("$component/reviewlink", '',
            html_writer::link($reviewurl, get_string('openreview', $component), ['class' => 'btn btn-primary'])));
        $settings->add(new admin_setting_configcheckbox("$component/verification",
            get_string('verification', $component), get_string('verification_desc', $component), 0));
        $settings->add(new admin_setting_configselect("$component/schedule",
            get_string('schedule', $component), get_string('schedule_desc', $component), 'daily',
            ['daily' => get_string('daily', $component), '15' => '15 min', '30' => '30 min', '60' => '60 min']));
        $settings->add(new admin_setting_configtime("$component/dailyhour", "$component/dailyminute",
            get_string('dailytime', $component), get_string('dailytime_desc', $component), ['h' => 8, 'm' => 0]));
        $settings->add(new admin_setting_configcheckbox("$component/digest",
            get_string('digest', $component), get_string('digest_desc', $component), 0));
        $settings->add(new admin_setting_configtext("$component/domains",
            get_string('domains', $component), get_string('domains_desc', $component), '', PARAM_RAW_TRIMMED));
        $settings->add(new admin_setting_configselect("$component/burstlimit",
            get_string('burstlimit', $component), get_string('burstlimit_desc', $component), '5',
            ['0' => get_string('disabled', $component), '3' => '3', '5' => '5', '10' => '10', '20' => '20']));
    }
}
