# Authentications for Moodle 5.3

Authentications helps Moodle administrators review potentially abusive accounts
created through Moodle's built-in email self-registration form. The plugin
records signup provenance, scans accounts on a schedule, and reports new
signals to the primary site administrator. It is a local plugin
(`local_signupguard`) and uses Moodle's existing email confirmation process.

## What administrators can do

- Add an optional, server-validated arithmetic question alongside Moodle's
  reCAPTCHA. The question uses plain text and supports keyboard and screen
  reader use. It adds friction for simple automated signups.
- Review unconfirmed accounts after 24 hours, confirmed accounts with no
  recorded login after seven days, matches against a configurable exact-domain
  watchlist, and registration bursts from a shared IP address. The watchlist
  and burst rules apply even if an account has already logged in.
- Run scans once daily at a selected time or every 15, 30, or 60 minutes.
  Receive an optional email with usernames, the reasons for review, and a
  link to the administrator review screen when new flags appear.
- Review, dismiss, reopen, suspend, restore, or permanently delete selected
  tracked accounts. The settings and review pages link directly to each other.

Scheduled scans only flag accounts. Staff-created accounts are outside the
tracked queue. Older registrations appear as read-only leads when Moodle's
standard logs contain a matching web creation event. Flags are signals for
administrative review and may include legitimate registrations.

## Installation and setup

Install the ZIP under **Site administration → Plugins → Install plugins**.
For a manual installation, extract the signupguard folder into **local/**
under the Moodle web root that contains login/signup.php, then complete the
Moodle upgrade.

1. Open **Site administration → Plugins → Local plugins → Authentications**.
2. Choose a daily time or an interval of 15, 30 or 60 minutes. Daily times use
   Moodle’s server timezone, displayed on the review page. Keep the
   Authentications scheduled task enabled at the default every-minute cadence. Moodle cron
   must run regularly.
3. Turn on text verification to require a short number question on native email
   self-registration. The setting starts off and works alongside Moodle’s
   reCAPTCHA. Automated clients can solve arithmetic, so use this as one layer.
4. Enable the email digest once outgoing Moodle mail is working. The primary
   site administrator receives usernames, reasons and the review link when
   new flags appear. Each scan sends at most 100 accounts. Subsequent scans
   send remaining new flags. Scans with no new flags send no email.
5. Open **Site administration → Users → Accounts → Authentications review**.
   The **Open Authentications Review** button in settings opens the same page.
   Choose **Authentications Settings** on the review page to return to settings.
   Scan now refreshes the queue without sending mail or changing the scheduled
   cadence. Select rows to suspend, restore, dismiss, reopen or delete as
   appropriate. Permanent deletion requires a separate checkbox.

The review queue uses positive provenance from the built-in Moodle web email
sign-up form after installation. The Older accounts tab provides read-only
leads from up to 90 days of standard logs, subject to logging and retention.
It cannot establish which form or process originally created a user.

Signals include email unconfirmed for 24 hours, confirmed without a recorded
login after seven days, a watched email domain or a burst of nearby signups
from a shared IP. Moodle can log users in during confirmation. Domain and
burst signals can flag accounts that have logged in. Shared networks can
trigger the burst flag. The plugin clears keyed IP fingerprints after two
days of regular scans. Moodle’s unconfirmed-account cleanup still applies.

Scans only flag accounts. Moodle roles, enrolments and recorded grades protect
accounts from suspension or deletion through this plugin. Check outside Moodle
for any separate payment or CRM records. To roll back the signup form change,
turn off text verification. Uninstalling deletes the plugin’s tracking table.
If appropriate, restore any accounts the plugin suspended before uninstalling.

## License

GNU General Public License version 3 or later. See `LICENSE.txt`.
