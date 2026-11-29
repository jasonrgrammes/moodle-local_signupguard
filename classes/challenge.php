<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace local_signupguard;

defined('MOODLE_INTERNAL') || die();

/** Session-bound challenge with one successful signup per token. */
final class challenge {
    private const TTL = 1800;
    private const MAX_FORMS = 8;
    private const MAX_ATTEMPTS = 5;

    private static ?string $verified = null;

    public static function enabled(): bool {
        global $CFG;
        return ($CFG->registerauth ?? '') === 'email' && (bool)get_config('local_signupguard', 'verification');
    }

    public static function issue(): array {
        global $SESSION;
        $now = time();
        $forms = array_filter($SESSION->local_signupguard_forms ?? [],
            static fn(array $form): bool => $form['expires'] >= $now);
        $submitted = optional_param('signupguardtoken', '', PARAM_ALPHANUM);
        if (isset($forms[$submitted])) {
            $form = $forms[$submitted];
            return [$submitted, (object)['left' => $form['left'], 'right' => $form['right']]];
        }
        $id = bin2hex(random_bytes(20));
        $left = random_int(2, 12);
        $right = random_int(2, 12);
        $forms[$id] = ['left' => $left, 'right' => $right, 'expires' => $now + self::TTL, 'tries' => 0];
        $SESSION->local_signupguard_forms = array_slice($forms, -self::MAX_FORMS, null, true);
        return [$id, (object)['left' => $left, 'right' => $right]];
    }

    public static function verify(string $id, string $answer): bool {
        global $SESSION;
        if (!preg_match('/\A[a-f0-9]{40}\z/', $id) || !isset($SESSION->local_signupguard_forms[$id])) {
            return false;
        }
        $form = $SESSION->local_signupguard_forms[$id];
        if ($form['expires'] < time() || $form['tries'] >= self::MAX_ATTEMPTS) {
            return false;
        }
        if (!hash_equals((string)($form['left'] + $form['right']), trim($answer))) {
            $SESSION->local_signupguard_forms[$id]['tries']++;
            return false;
        }
        self::$verified = $id;
        return true;
    }

    public static function consume(): void {
        global $SESSION;
        if (self::$verified !== null) {
            unset($SESSION->local_signupguard_forms[self::$verified]);
            self::$verified = null;
        }
    }
}
