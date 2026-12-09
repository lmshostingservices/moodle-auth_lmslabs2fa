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
 * 2FA login/setup page for site administrators.
 *
 * @package   auth_lmslabs2fa
 * @copyright 2025 LMS Labs
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_login();

global $DB, $USER, $SESSION, $PAGE, $OUTPUT, $CFG;

// BUG-2FA-1 FIX: Use role-aware check instead of admin-only hardcode.
// Previously: if (!is_siteadmin($USER)) which silently bypassed 2FA for
// teachers/students even when enforce_teachers/enforce_students were enabled.
require_once($CFG->dirroot . '/auth/lmslabs2fa/lib.php');
if (!auth_lmslabs2fa_user_requires_2fa($USER)) {
    redirect(new moodle_url('/my'));
}

$PAGE->set_url('/auth/lmslabs2fa/login.php');
$PAGE->set_pagelayout('login');
$PAGE->set_context(context_system::instance());
$PAGE->set_title(get_string('twofactorauth', 'auth_lmslabs2fa'));

require_once(__DIR__ . '/classes/totp.php');

use auth_lmslabs2fa\totp;

// Get or create 2FA record for this user.
$record = $DB->get_record('auth_lmslabs2fa', ['userid' => $USER->id]);

if (!$record) {
    // Generate new secret.
    $secret = totp::create_secret();
    $record = (object)[
        'userid' => $USER->id,
        'secret' => base64_encode($secret), // Simple encoding for storage.
        'confirmed' => 0,
        'timecreated' => time(),
    ];
    $record->id = $DB->insert_record('auth_lmslabs2fa', $record);
} else {
    $secret = base64_decode($record->secret);
}

$error = null;

// Handle re-enrolment — user with a new device (or lost/switched authenticator) requests a fresh QR code.
// Security: the user already proved identity via Moodle username + password to reach this page.
// Resetting their OWN record is acceptable. A brand-new secret is generated so the old app
// entry becomes invalid immediately.
if (optional_param('reset_2fa', false, PARAM_BOOL)) {
    require_sesskey();
    $secret = totp::create_secret();
    $record->secret    = base64_encode($secret);
    $record->confirmed = 0;
    $record->failedattempts = 0;
    $record->lockuntil  = 0;
    $DB->update_record('auth_lmslabs2fa', $record);
    redirect(new moodle_url('/auth/lmslabs2fa/login.php'));
}

// Handle form submission.
if (optional_param('submit', false, PARAM_BOOL)) {
    require_sesskey();
    $code = required_param('code', PARAM_TEXT);
    $code = preg_replace('/[^0-9]/', '', $code); // Clean to digits only.

    $now             = time();
    $currenttimeslice = (int)floor($now / 30);
    $lockuntil       = isset($record->lockuntil) ? (int)$record->lockuntil : 0;
    $failedattempts  = isset($record->failedattempts) ? (int)$record->failedattempts : 0;
    $lastcode        = isset($record->lastcode) ? (string)$record->lastcode : '';
    $lastcodetime    = isset($record->lastcodetime) ? (int)$record->lastcodetime : 0;

    // BUG-2FA-9 FIX: Brute force protection — check lockout before attempting verification.
    if ($lockuntil > $now) {
        $remaining = (int)ceil(($lockuntil - $now) / 60);
        $error = get_string('totp_locked', 'auth_lmslabs2fa', $remaining);

        // BUG-2FA-8 FIX: Replay attack prevention — reject codes that have already been used
        // within the current ±1 timeslice window (codes remain mathematically valid for ~90 s).
    } else if (strlen($lastcode) === 6 && $code === $lastcode && $currenttimeslice <= $lastcodetime + 1) {
        $error = get_string('totp_replay', 'auth_lmslabs2fa');
    } else if (totp::verify($secret, $code)) {
        // Successful verification: mark confirmed, reset counters, record used code.
        $record->confirmed     = 1;
        $record->failedattempts = 0;
        $record->lockuntil     = 0;
        $record->lastcode      = $code;
        $record->lastcodetime  = $currenttimeslice;
        $DB->update_record('auth_lmslabs2fa', $record);

        // Mark session as verified.
        $SESSION->lmslabs2fa_verified = true;

        // Redirect to success/continue page.
        redirect(new moodle_url('/auth/lmslabs2fa/verify.php'));
    } else {
        // Failed attempt: increment counter, lock after 10 consecutive failures.
        $failedattempts++;
        $record->failedattempts = $failedattempts;
        if ($failedattempts >= 10) {
            $record->lockuntil = $now + 900; // 15-minute lockout.
            $DB->update_record('auth_lmslabs2fa', $record);
            $error = get_string('totp_locked', 'auth_lmslabs2fa', 15);
        } else {
            $DB->update_record('auth_lmslabs2fa', $record);
            $error = get_string('invalidcode', 'auth_lmslabs2fa');
        }
    }
}

echo $OUTPUT->header();

echo html_writer::start_div('lmslabs2fa-container', ['style' => 'max-width: 400px; margin: 40px auto; text-align: center;']);

echo html_writer::tag('h2', get_string('twofactorauth', 'auth_lmslabs2fa'));

// Show QR code if not yet confirmed.
if (!$record->confirmed) {
    $siteissuer = get_site()->shortname ?: 'Moodle';
    $otpauthurl = totp::otpauth_url($USER->email, $secret, $siteissuer);

    // BUG-2FA-7 FIX: Generate QR code locally — never call an external service.
    // BUG-2FA-12 FIX: the QR image is now produced by the plugin's own encoder, so it
    // renders on every install. The deep-link button stays on as a mobile convenience.
    $qrdatauri = totp::qr_data_uri($USER->email, $secret, $siteissuer);

    // Only promise a QR code if one is actually about to be drawn.
    echo html_writer::tag(
        'p',
        get_string($qrdatauri ? 'scanqrcode' : 'setupnoqr', 'auth_lmslabs2fa'),
        ['style' => 'margin: 20px 0;']
    );

    if ($qrdatauri) {
        echo html_writer::empty_tag('img', [
            'src'   => $qrdatauri,
            'alt'   => get_string('qrcode_alt', 'auth_lmslabs2fa'),
            'width' => 240,
            'height' => 240,
            'style' => 'margin: 20px auto; display: block; border: 1px solid #ddd; padding: 10px; ' .
                       'background: #fff; max-width: 100%; height: auto;',
        ]);
    }

    // Mobile deep-link + instructions for desktop.
    echo html_writer::tag(
        'div',
        html_writer::link(
            $otpauthurl,
            get_string('totp_open_app', 'auth_lmslabs2fa'),
            ['class' => 'btn btn-info', 'style' => 'margin: 10px 0;']
        ),
        ['style' => 'text-align: center; margin: 10px 0;']
    );
    echo html_writer::tag(
        'p',
        get_string('totp_open_app_hint', 'auth_lmslabs2fa'),
        ['style' => 'color: #888; font-size: 12px; margin: 5px 0;']
    );

    echo html_writer::tag(
        'p',
        html_writer::tag('strong', get_string('manualentrycode', 'auth_lmslabs2fa') . ': ') .
        html_writer::tag('code', $secret, ['style' => 'font-size: 14px; letter-spacing: 2px;']),
        ['style' => 'margin: 10px 0; font-size: 12px; color: #666;']
    );
}

// Show error if any.
if ($error) {
    echo $OUTPUT->notification($error, 'error');
}

// Verification form.
echo html_writer::start_tag('form', ['method' => 'post', 'style' => 'margin-top: 20px;']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);

echo html_writer::tag('p', get_string('entercode', 'auth_lmslabs2fa'), ['style' => 'margin-bottom: 10px;']);

echo html_writer::empty_tag('input', [
    'type' => 'text',
    'name' => 'code',
    'pattern' => '[0-9]{6}',
    'maxlength' => '6',
    'required' => 'required',
    'placeholder' => '123456',
    'autocomplete' => 'one-time-code',
    'inputmode' => 'numeric',
    'style' => 'font-size: 24px; text-align: center; width: 150px; padding: 10px; letter-spacing: 5px;',
]);

echo html_writer::empty_tag('br');
echo html_writer::empty_tag('br');

echo html_writer::empty_tag('input', [
    'type' => 'submit',
    'name' => 'submit',
    'value' => get_string('verify', 'auth_lmslabs2fa'),
    'class' => 'btn btn-primary',
    'style' => 'padding: 10px 30px;',
]);

echo html_writer::end_tag('form');

// Re-enrol section — shown to already-confirmed users so they can set up a new device
// (new phone, switched to Microsoft Authenticator, etc.) without needing admin help.
if ($record->confirmed) {
    echo html_writer::start_div('', ['style' => 'margin-top: 24px; padding-top: 16px; border-top: 1px solid' .
        ' #e5e7eb; text-align: center;']);
    echo html_writer::tag(
        'p',
        get_string('lost_authenticator_hint', 'auth_lmslabs2fa'),
        ['style' => 'font-size: 12px; color: #9ca3af; margin: 0 0 8px;']
    );
    echo html_writer::start_tag('form', ['method' => 'post']);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'reset_2fa', 'value' => '1']);
    echo html_writer::tag(
        'button',
        get_string('reset_authenticator', 'auth_lmslabs2fa'),
        [
            'type'    => 'submit',
            'class'   => 'btn btn-sm btn-link',
            'style'   => 'color: #9ca3af; font-size: 12px; padding: 0; border: none; background: none; cursor: pointer;',
            'onclick' => 'return confirm(' . json_encode(get_string('reset_authenticator_confirm', 'auth_lmslabs2fa')) . ');',
        ]
    );
    echo html_writer::end_tag('form');
    echo html_writer::end_div();
}

echo html_writer::end_div();

echo $OUTPUT->footer();
