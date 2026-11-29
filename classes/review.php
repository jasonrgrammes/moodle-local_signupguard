<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace local_signupguard;

defined('MOODLE_INTERNAL') || die();

/** Scan and moderate only accounts with positive signup provenance. */
final class review {
    public const OPEN = 0;
    public const DISMISSED = 1;
    public const SUSPENDED = 2;
    public const UNCONFIRMED = 1;
    public const NEVERLOGGED = 2;
    public const DOMAIN = 4;
    public const BURST = 8;
    public const COMPONENT = 'local_signupguard';

    public static function reasons(int $flags): string {
        $names = [self::UNCONFIRMED => 'unconfirmed', self::NEVERLOGGED => 'neverlogged',
            self::DOMAIN => 'domainmatch', self::BURST => 'burstmatch'];
        $reasons = [];
        foreach ($names as $bit => $name) {
            if ($flags & $bit) {
                $reasons[] = get_string($name, self::COMPONENT);
            }
        }
        return implode(' / ', $reasons);
    }

    public static function scan(bool $send = true): int {
        global $CFG, $DB;
        $lock = self::lock();
        if (!$lock) {
            throw new \moodle_exception('busy', self::COMPONENT);
        }
        try {
            $now = time();
            $domains = preg_split('/[\s,;]+/', strtolower((string)get_config(self::COMPONENT, 'domains')),
                -1, PREG_SPLIT_NO_EMPTY);
            $configured = get_config(self::COMPONENT, 'burstlimit');
            $burstlimit = $configured === false ? 5 : (int)$configured;
            $lastid = 0;
            do {
                $sql = "SELECT g.*, u.email, u.confirmed, u.lastlogin
                          FROM {local_signupguard} g
                          JOIN {user} u ON u.id = g.userid
                         WHERE g.id > :lastid AND g.state = 0 AND u.auth = :auth
                               AND u.deleted = 0 AND u.mnethostid = :host
                      ORDER BY g.id";
                $batch = $DB->get_records_sql($sql, ['lastid' => $lastid, 'auth' => 'email', 'host' => $CFG->mnet_localhost_id],
                    0, 500);
                foreach ($batch as $entry) {
                    $lastid = $entry->id;
                    $burst = (int)$entry->burst;
                    if ($burstlimit && !$burst && $entry->iphash) {
                        // Include accounts created just before and after this registration.
                        $count = $DB->count_records_select('local_signupguard',
                            'iphash = :hash AND timecreated BETWEEN :starttime AND :endtime',
                            ['hash' => $entry->iphash, 'starttime' => $entry->timecreated - 600,
                                'endtime' => $entry->timecreated + 600]);
                        $burst = (int)($count >= $burstlimit);
                    }
                    $age = $now - $entry->timecreated;
                    $domain = strtolower(substr(strrchr($entry->email, '@') ?: '', 1));
                    $flags = 0;
                    if (!$entry->confirmed && $age >= DAYSECS) {
                        $flags |= self::UNCONFIRMED;
                    }
                    if ($entry->confirmed && !$entry->lastlogin && $age >= WEEKSECS) {
                        $flags |= self::NEVERLOGGED;
                    }
                    if (in_array($domain, $domains, true)) {
                        $flags |= self::DOMAIN;
                    }
                    if ($burstlimit && $burst) {
                        $flags |= self::BURST;
                    }
                    $notified = $entry->notified & $flags;
                    if ($flags != $entry->flags || $burst != $entry->burst || $notified != $entry->notified) {
                        $DB->update_record('local_signupguard', (object)[
                            'id' => $entry->id, 'flags' => $flags, 'burst' => $burst, 'notified' => $notified,
                        ]);
                    }
                }
            } while (count($batch) === 500);
            // Keep pseudonymous network data briefly even on dismissed or suspended accounts.
            $DB->set_field_select('local_signupguard', 'iphash', null,
                'iphash IS NOT NULL AND timecreated < :cutoff', ['cutoff' => $now - 2 * DAYSECS]);
            if ($send && get_config(self::COMPONENT, 'digest')) {
                self::send_digest();
            }
            return $DB->count_records_sql("SELECT COUNT(1)
                                            FROM {local_signupguard} g
                                            JOIN {user} u ON u.id = g.userid
                                           WHERE g.state = 0 AND g.flags > 0
                                                 AND u.auth = :auth AND u.deleted = 0 AND u.mnethostid = :host",
                ['auth' => 'email', 'host' => $CFG->mnet_localhost_id]);
        } finally {
            $lock->release();
        }
    }

    private static function lock(): ?\core\lock\lock {
        return \core\lock\lock_config::get_lock_factory(self::COMPONENT)->get_lock('review', 2) ?: null;
    }

    private static function send_digest(): void {
        global $CFG, $DB;
        $sql = "SELECT g.id, g.flags, u.username, u.confirmed, u.lastlogin
                  FROM {local_signupguard} g
                  JOIN {user} u ON u.id = g.userid
                 WHERE g.state = 0 AND g.flags <> g.notified AND g.flags > 0
                       AND u.deleted = 0 AND u.auth = :auth AND u.mnethostid = :host
              ORDER BY g.id";
        $entries = $DB->get_records_sql($sql, ['auth' => 'email', 'host' => $CFG->mnet_localhost_id], 0, 100);
        if (!$entries) {
            return;
        }
        $link = (new \moodle_url('/local/signupguard/index.php'))->out(false);
        $lines = [];
        foreach ($entries as $entry) {
            $lines[] = "{$entry->username} — " . self::reasons($entry->flags) . ' — ' . self::status($entry);
        }
        $a = (object)['count' => count($entries), 'link' => $link, 'accounts' => implode("\n", $lines)];
        $admin = get_admin();
        if (!$admin || !email_to_user($admin, \core_user::get_noreply_user(),
                get_string('digestsubject', self::COMPONENT), get_string('digestbody', self::COMPONENT, $a))) {
            throw new \moodle_exception('digestfailed', self::COMPONENT);
        }
        foreach ($entries as $entry) {
            $DB->set_field('local_signupguard', 'notified', $entry->flags, ['id' => $entry->id]);
        }
    }

    public static function status(object $user): string {
        if (!$user->confirmed) {
            return get_string('statusunconfirmed', self::COMPONENT);
        }
        return get_string($user->lastlogin ? 'statuslogged' : 'statusnever', self::COMPONENT);
    }

    public static function protected_account(object $user): bool {
        global $DB, $USER;
        return $user->id == $USER->id || is_siteadmin($user->id) || isguestuser($user->id)
            || $DB->record_exists('role_assignments', ['userid' => $user->id])
            || $DB->record_exists('user_enrolments', ['userid' => $user->id])
            || $DB->record_exists('grade_grades', ['userid' => $user->id]);
    }

    public static function moderate(array $ids, string $action): object {
        $context = \context_system::instance();
        require_capability('moodle/site:config', $context);
        require_capability($action === 'delete' ? 'moodle/user:delete' : 'moodle/user:update', $context);
        if (!in_array($action, ['delete', 'suspend', 'restore', 'dismiss', 'reopen'], true)) {
            throw new \moodle_exception('invalidaction', self::COMPONENT);
        }
        $lock = self::lock();
        if (!$lock) {
            throw new \moodle_exception('busy', self::COMPONENT);
        }
        $result = (object)['changed' => 0, 'skipped' => 0];
        try {
            foreach (array_slice(array_unique($ids), 0, 50) as $id) {
                try {
                    if (self::moderate_one($id, $action)) {
                        $result->changed++;
                    } else {
                        $result->skipped++;
                    }
                } catch (\Exception $e) {
                    $result->skipped++;
                    error_log('Authentications action failed for user ID ' . (int)$id . ' (' . get_class($e) . ')');
                }
            }
        } finally {
            $lock->release();
        }
        return $result;
    }

    private static function moderate_one(int $id, string $action): bool {
        global $CFG, $DB;
        $entry = $DB->get_record('local_signupguard', ['userid' => $id]);
        $user = $DB->get_record('user', ['id' => $id, 'auth' => 'email', 'deleted' => 0,
            'mnethostid' => $CFG->mnet_localhost_id]);
        if (!$entry || !$user) {
            return false;
        }
        $state = (int)$entry->state;
        if ($action === 'reopen' && $state === self::DISMISSED) {
            $DB->set_field('local_signupguard', 'state', self::OPEN, ['id' => $entry->id]);
            return true;
        }
        if ($action === 'dismiss' && $state === self::OPEN && $entry->flags) {
            $DB->set_field('local_signupguard', 'state', self::DISMISSED, ['id' => $entry->id]);
            return true;
        }
        if ($action === 'restore' && $state === self::SUSPENDED) {
            self::set_suspension($entry, $user, false);
            return true;
        }
        if (self::protected_account($user) || ($state !== self::SUSPENDED && ($state !== self::OPEN || !$entry->flags))) {
            return false;
        }
        if (($entry->flags & self::UNCONFIRMED) && $user->confirmed && !($entry->flags & ~self::UNCONFIRMED)) {
            return false;
        }
        if (($entry->flags & self::NEVERLOGGED) && $user->lastlogin && !($entry->flags & ~self::NEVERLOGGED)) {
            return false;
        }
        if ($action === 'suspend' && $state === self::OPEN && !$user->suspended) {
            self::set_suspension($entry, $user, true);
            return true;
        }
        if ($action === 'delete') {
            return (bool)delete_user($user);
        }
        return false;
    }

    private static function set_suspension(object $entry, object $user, bool $suspend): void {
        global $DB;
        $transaction = $DB->start_delegated_transaction();
        try {
            if ((bool)$user->suspended !== $suspend) {
                user_update_user((object)['id' => $user->id, 'suspended' => (int)$suspend], false);
            }
            $DB->set_field('local_signupguard', 'state', $suspend ? self::SUSPENDED : self::OPEN,
                ['id' => $entry->id]);
            $transaction->allow_commit();
        } catch (\Exception $e) {
            $transaction->rollback($e);
        }
        if ($suspend) {
            \core\session\manager::kill_user_sessions($user->id);
        }
    }
}
