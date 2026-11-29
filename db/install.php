<?php
// SPDX-License-Identifier: GPL-3.0-or-later
defined('MOODLE_INTERNAL') || die();

function xmldb_local_signupguard_install(): void {
    set_config('ipkey', bin2hex(random_bytes(32)), 'local_signupguard');
}
