<?php
// SPDX-License-Identifier: GPL-3.0-or-later
defined('MOODLE_INTERNAL') || die();

$observers = [
    ['eventname' => '\\core\\event\\user_created', 'callback' => '\\local_signupguard\\observer::created'],
    ['eventname' => '\\core\\event\\user_deleted', 'callback' => '\\local_signupguard\\observer::deleted'],
];
