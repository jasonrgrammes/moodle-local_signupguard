<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace local_signupguard\task;

defined('MOODLE_INTERNAL') || die();

/** Dispatch scans when the configured interval or daily local time is due. */
final class scan extends \core\task\scheduled_task {
    public function get_name(): string {
        return get_string('scantask', 'local_signupguard');
    }

    public function execute(): void {
        $component = 'local_signupguard';
        $schedule = get_config($component, 'schedule') ?: 'daily';
        $last = (int)get_config($component, 'lastscheduled');
        $now = time();
        if ($schedule === 'daily') {
            $timezone = \core_date::get_server_timezone_object();
            $today = (new \DateTimeImmutable('@' . $now))->setTimezone($timezone);
            $hour = get_config($component, 'dailyhour');
            $minute = (int)get_config($component, 'dailyminute');
            $due = $today->setTime($hour === false ? 8 : (int)$hour, $minute);
            $lastday = (new \DateTimeImmutable('@' . $last))->setTimezone($timezone);
            if ($now < $due->getTimestamp() || ($last && $lastday->format('Y-m-d') === $today->format('Y-m-d'))) {
                return;
            }
        } else if ($now - $last < (int)$schedule * MINSECS) {
            return;
        }
        $count = \local_signupguard\review::scan();
        set_config('lastscheduled', $now, $component);
        mtrace(get_string('scanresult', $component, $count));
    }
}
