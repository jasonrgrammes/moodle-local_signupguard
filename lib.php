<?php
// SPDX-License-Identifier: GPL-3.0-or-later
defined('MOODLE_INTERNAL') || die();

use local_signupguard\challenge;
use local_signupguard\observer;

/** Add a server-validated, text-only challenge to the built-in email signup form. */
function local_signupguard_extend_signup_form($form): void {
    if (!challenge::enabled()) {
        return;
    }
    [$id, $prompt] = challenge::issue();
    $form->addElement('hidden', 'signupguardtoken', $id);
    $form->setType('signupguardtoken', PARAM_ALPHANUM);
    $form->addElement('text', 'signupguardanswer', get_string('question', 'local_signupguard', $prompt),
        ['autocomplete' => 'off', 'inputmode' => 'numeric', 'maxlength' => 3]);
    $form->setType('signupguardanswer', PARAM_RAW_TRIMMED);
}

/** Validate the submitted token even when the client omits the extra fields. */
function local_signupguard_validate_extend_signup_form(array $data): array {
    if (!challenge::enabled()) {
        return [];
    }
    if (challenge::verify((string)($data['signupguardtoken'] ?? ''), (string)($data['signupguardanswer'] ?? ''))) {
        return [];
    }
    return ['signupguardanswer' => get_string('wronganswer', 'local_signupguard')];
}

/** Capture request-local provenance only after the native signup form passes validation. */
function local_signupguard_post_signup_requests(object $data): void {
    if (($data->auth ?? '') === 'email' && (!isloggedin() || isguestuser())) {
        challenge::consume();
        observer::expect_signup($data);
    }
}
