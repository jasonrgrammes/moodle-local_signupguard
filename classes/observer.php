<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace local_signupguard;

defined('MOODLE_INTERNAL') || die();

/** Track a user created in the same request as a validated native email signup. */
final class observer {
    private static ?array $expected = null;

    public static function expect_signup(object $data): void {
        self::$expected = [$data->username, $data->email];
    }

    public static function created(\core\event\user_created $event): void {
        global $DB;
        if (self::$expected === null || (!$event->objectid)) {
            return;
        }
        $user = $DB->get_record('user', ['id' => $event->objectid], 'id,username,email,auth,confirmed,timecreated');
        if (!$user || $user->auth !== 'email' || $user->confirmed
                || self::$expected !== [$user->username, $user->email]) {
            return;
        }
        self::$expected = null;
        $key = get_config('local_signupguard', 'ipkey');
        $ip = getremoteaddr();
        $hash = ($key && filter_var($ip, FILTER_VALIDATE_IP)) ? hash_hmac('sha256', $ip, $key) : null;
        $record = (object)['userid' => $user->id, 'timecreated' => $user->timecreated ?: time(), 'iphash' => $hash];
        $DB->insert_record('local_signupguard', $record);
    }

    public static function deleted(\core\event\user_deleted $event): void {
        global $DB;
        $DB->delete_records('local_signupguard', ['userid' => $event->objectid]);
    }
}
