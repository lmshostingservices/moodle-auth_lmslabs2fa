<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Second-factor page: first-time authenticator set-up and code entry.
 *
 * A new QR code is only ever shown for an account that has not finished setting up an
 * authenticator. Once set up, the authenticator can only be replaced after a correct
 * code (newdevice.php) or by a site administrator (manage.php or cli/reset.php).
 *
 * @package   auth_lmslabs2fa
 * @copyright 2025 LMS Labs
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_login();
require_once($CFG->dirroot . '/auth/lmslabs2fa/lib.php');

use auth_lmslabs2fa\secret_store;
use auth_lmslabs2fa\totp;

global $DB, $USER, $SESSION, $PAGE, $OUTPUT, $CFG;

if (!empty($SESSION->lmslabs2fa_verified) || !auth_lmslabs2fa_user_requires_2fa($USER)) {
    redirect(new moodle_url('/my'));
}

$PAGE->set_url('/auth/lmslabs2fa/login.php');
$PAGE->set_pagelayout('login');
$PAGE->set_context(context_system::instance());
$PAGE->set_title(get_string('twofactorauth', 'auth_lmslabs2fa'));

// Get or create the 2FA record for this user.
$record = $DB->get_record('auth_lmslabs2fa', ['userid' => $USER->id]);
if (!$record) {
    $secret = totp::create_secret();
    $record = (object)[
        'userid' => $USER->id,
        'secret' => secret_store::encode($secret),
        'confirmed' => 0,
        'timecreated' => time(),
    ];
    $record->id = $DB->insert_record('auth_lmslabs2fa', $record);
} else {
    $secret = secret_store::decode((string)$record->secret);
}

$error = null;
if ($secret === null) {
    // The stored secret cannot be decrypted (for example the site moved without its key).
    $error = get_string('secret_unreadable', 'auth_lmslabs2fa');
} else if (optional_param('submit', false, PARAM_BOOL)) {
    require_sesskey();
    $code = preg_replace('/[^0-9]/', '', required_param('code', PARAM_TEXT));

    $now = time();
    $currenttimeslice = (int)floor($now / 30);
    $lockuntil = (int)($record->lockuntil ?? 0);
    $failedattempts = (int)($record->failedattempts ?? 0);
    $lastcode = (string)($record->lastcode ?? '');
    $lastcodetime = (int)($record->lastcodetime ?? 0);

    if ($lockuntil > $now) {
        // Brute force protection.
        $error = get_string('totp_locked', 'auth_lmslabs2fa', (int)ceil(($lockuntil - $now) / 60));
    } else if (strlen($lastcode) === 6 && $code === $lastcode && $currenttimeslice <= $lastcodetime + 1) {
        // A code is valid for about 90 seconds: never accept the same one twice.
        $error = get_string('totp_replay', 'auth_lmslabs2fa');
    } else if (totp::verify($secret, $code)) {
        $record->confirmed = 1;
        $record->failedattempts = 0;
        $record->lockuntil = 0;
        $record->lastcode = $code;
        $record->lastcodetime = $currenttimeslice;
        $DB->update_record('auth_lmslabs2fa', $record);

        $SESSION->lmslabs2fa_verified = true;
        redirect(new moodle_url('/auth/lmslabs2fa/verify.php'));
    } else {
        // Lock for 15 minutes after 10 wrong codes in a row.
        $failedattempts++;
        $record->failedattempts = $failedattempts;
        if ($failedattempts >= 10) {
            $record->lockuntil = $now + 900;
            $error = get_string('totp_locked', 'auth_lmslabs2fa', 15);
        } else {
            $error = get_string('invalidcode', 'auth_lmslabs2fa');
        }
        $DB->update_record('auth_lmslabs2fa', $record);
    }
}

$data = [
    'setup' => $secret !== null && empty($record->confirmed),
    'canenter' => $secret !== null,
    'error' => $error,
    'actionurl' => $PAGE->url->out(false),
    'sesskey' => sesskey(),
    'logouturl' => (new moodle_url('/login/logout.php', ['sesskey' => sesskey()]))->out(false),
];
if ($data['setup']) {
    $issuer = get_site()->shortname ?: 'Moodle';
    $data['qr'] = totp::qr_data_uri($USER->email, $secret, $issuer);
    $data['otpauthurl'] = totp::otpauth_url($USER->email, $secret, $issuer);
    $data['secret'] = $secret;
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('auth_lmslabs2fa/login', $data);
echo $OUTPUT->footer();
