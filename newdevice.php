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
 * Replace the authenticator app (new phone, different app).
 *
 * Only a session that has already passed the second factor can open this page. The new
 * secret is kept in the session and replaces the stored one only after a correct code
 * from the new app, so the old app keeps working until then.
 *
 * @package   auth_lmslabs2fa
 * @copyright 2026 LMS Labs
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_login();

use auth_lmslabs2fa\secret_store;
use auth_lmslabs2fa\totp;

global $DB, $SESSION, $USER, $PAGE, $OUTPUT;

// The after_require_login callback refuses unverified sessions; this check is belt and braces.
if (empty($SESSION->lmslabs2fa_verified)) {
    redirect(new moodle_url('/auth/lmslabs2fa/login.php'));
}
$record = $DB->get_record('auth_lmslabs2fa', ['userid' => $USER->id, 'confirmed' => 1]);
if (!$record) {
    redirect(new moodle_url('/my'));
}

$url = new moodle_url('/auth/lmslabs2fa/newdevice.php');
$PAGE->set_url($url);
$PAGE->set_pagelayout('login');
$PAGE->set_context(context_system::instance());
$PAGE->set_title(get_string('newdevice_title', 'auth_lmslabs2fa'));

if (empty($SESSION->lmslabs2fa_newsecret)) {
    $SESSION->lmslabs2fa_newsecret = totp::create_secret();
    $SESSION->lmslabs2fa_newtries = 0;
}
$secret = $SESSION->lmslabs2fa_newsecret;
$error = null;

if (optional_param('submit', false, PARAM_BOOL)) {
    require_sesskey();
    $code = preg_replace('/[^0-9]/', '', required_param('code', PARAM_TEXT));
    if (totp::verify($secret, $code)) {
        $record->secret = secret_store::encode($secret);
        $record->failedattempts = 0;
        $record->lockuntil = 0;
        $record->lastcode = $code;
        $record->lastcodetime = (int)floor(time() / 30);
        $DB->update_record('auth_lmslabs2fa', $record);
        unset($SESSION->lmslabs2fa_newsecret, $SESSION->lmslabs2fa_newtries);
        redirect(
            new moodle_url('/my'),
            get_string('newdevice_done', 'auth_lmslabs2fa'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
    $SESSION->lmslabs2fa_newtries = (int)($SESSION->lmslabs2fa_newtries ?? 0) + 1;
    if ($SESSION->lmslabs2fa_newtries >= 10) {
        // Start again with a fresh secret after 10 wrong codes.
        unset($SESSION->lmslabs2fa_newsecret, $SESSION->lmslabs2fa_newtries);
        redirect($url, get_string('newdevice_restart', 'auth_lmslabs2fa'), null, \core\output\notification::NOTIFY_ERROR);
    }
    $error = get_string('invalidcode', 'auth_lmslabs2fa');
}

$issuer = get_site()->shortname ?: 'Moodle';
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('auth_lmslabs2fa/login', [
    'setup' => true,
    'canenter' => true,
    'newdevice' => true,
    'error' => $error,
    'qr' => totp::qr_data_uri($USER->email, $secret, $issuer),
    'otpauthurl' => totp::otpauth_url($USER->email, $secret, $issuer),
    'secret' => $secret,
    'actionurl' => $url->out(false),
    'sesskey' => sesskey(),
    'cancelurl' => (new moodle_url('/my'))->out(false),
]);
echo $OUTPUT->footer();
