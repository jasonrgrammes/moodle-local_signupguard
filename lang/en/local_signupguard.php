<?php
// SPDX-License-Identifier: GPL-3.0-or-later
defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Authentications';
$string['review'] = 'Authentications review';
$string['openreview'] = 'Open Authentications Review';
$string['opensettings'] = 'Authentications Settings';
$string['verification'] = 'Text verification on email signups';
$string['verification_desc'] = 'Require a short number question on Moodle’s native signup form. Compatible with screen readers and Moodle reCAPTCHA.';
$string['question'] = 'Human verification: What is {$a->left} plus {$a->right}?';
$string['wronganswer'] = 'Enter the correct number. Reload the signup page for a new question if it has expired or you have tried five times.';
$string['schedule'] = 'Scan frequency';
$string['schedule_desc'] = 'Leave the Authentications scheduled task enabled and running every minute. Actual timing depends on Moodle cron.';
$string['daily'] = 'Once daily';
$string['dailytime'] = 'Daily scan time';
$string['dailytime_desc'] = 'Uses Moodle’s server timezone. Runs at the next cron opportunity after this time.';
$string['digest'] = 'Email the primary site administrator';
$string['digest_desc'] = 'Email usernames, reasons and a review link when accounts have new flags. Maximum 100 accounts per scan.';
$string['domains'] = 'Email domains to flag';
$string['domains_desc'] = 'Separate exact domains with spaces or commas. A domain can flag an account even after it has logged in.';
$string['burstlimit'] = 'Signup burst threshold';
$string['burstlimit_desc'] = 'Flag recent signups associated with the same address near one another. A shared network can trigger this flag.';
$string['disabled'] = 'Off';
$string['unconfirmed'] = 'Email unconfirmed for at least 24 hours';
$string['neverlogged'] = 'Confirmed, no recorded login after seven days';
$string['domainmatch'] = 'Email domain on watchlist';
$string['burstmatch'] = 'Registration burst from shared address';
$string['statusunconfirmed'] = 'Unconfirmed';
$string['statusnever'] = 'Confirmed, no recorded login';
$string['statuslogged'] = 'Confirmed and logged in';
$string['digestsubject'] = 'Authentications accounts for review';
$string['digestbody'] = '{$a->count} email self-registration accounts have new reasons for review.

{$a->accounts}

Open the administrator review page:
{$a->link}';
$string['digestfailed'] = 'Moodle could not send the Authentications email. Check outgoing email and the primary administrator’s mailbox.';
$string['scantask'] = 'Check for due Authentications scan';
$string['scanresult'] = 'Scan complete. Open review candidates: {$a}.';
$string['scannow'] = 'Scan now without sending email';
$string['busy'] = 'Authentications is already scanning or applying an action. Try again shortly.';
$string['tabopen'] = 'Needs review';
$string['tabsuspended'] = 'Suspended by Authentications';
$string['tabdismissed'] = 'Dismissed';
$string['tabolder'] = 'Older accounts';
$string['olderintro'] = 'Read-only leads from the last 90 days of available standard Moodle logs. These accounts use email authentication and have an anonymous web creation event. The log cannot establish the exact signup form.';
$string['olderreason'] = 'Anonymous web creation event';
$string['olderunavailable'] = 'The standard Moodle log table is unavailable.';
$string['intro'] = 'Review accounts created through native email self-registration. Shared networks and delayed confirmations can produce false positives.';
$string['timing'] = 'Last scheduled scan: {$a}';
$string['notscanned'] = 'No scheduled scan yet';
$string['serverzone'] = 'Scheduled time zone: {$a}';
$string['account'] = 'Account';
$string['accountstatus'] = 'Email and login status';
$string['signal'] = 'Reason for review';
$string['created'] = 'Created';
$string['select'] = 'Select {$a}';
$string['selections'] = 'Select all on page';
$string['protected'] = 'Protected account';
$string['suspended'] = 'Suspended';
$string['empty'] = 'No accounts found.';
$string['action'] = 'Choose a bulk action';
$string['apply'] = 'Apply to selected accounts';
$string['suspend'] = 'Suspend';
$string['restore'] = 'Restore access';
$string['delete'] = 'Permanently delete';
$string['dismiss'] = 'Dismiss from review';
$string['reopen'] = 'Reopen for review';
$string['invalidaction'] = 'Choose an action and select at least one account.';
$string['confirmdelete'] = 'I understand that deleting selected users removes their accounts and can remove Moodle data.';
$string['requireddelete'] = 'Tick the permanent deletion confirmation before applying Delete.';
$string['actionresult'] = 'Accounts updated: {$a->changed}. Accounts skipped or failed: {$a->skipped}.';
$string['privacy:metadata:local_signupguard'] = 'Signup provenance and administrator review state.';
$string['privacy:metadata:userid'] = 'Moodle user ID.';
$string['privacy:metadata:timecreated'] = 'Account creation time.';
$string['privacy:metadata:iphash'] = 'Short-lived keyed fingerprint of the signup IP address.';
$string['privacy:metadata:burst'] = 'Registration burst result.';
$string['privacy:metadata:flags'] = 'Reasons for review.';
$string['privacy:metadata:notified'] = 'Reasons already sent to the primary administrator.';
$string['privacy:metadata:state'] = 'Administrator review state.';
