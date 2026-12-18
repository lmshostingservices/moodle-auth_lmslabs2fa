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
 * 2FA verification success page.
 *
 * @package   auth_lmslabs2fa
 * @copyright 2025 LMS Labs
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_login();

global $SESSION, $PAGE, $OUTPUT;

// If not verified, the after_require_login callback has already sent the user to login.php.
if (empty($SESSION->lmslabs2fa_verified)) {
    redirect(new moodle_url('/auth/lmslabs2fa/login.php'));
}

// Return to the page the user asked for before the 2FA step.
$wantsurl = !empty($SESSION->lmslabs2fa_wantsurl) ? $SESSION->lmslabs2fa_wantsurl : null;
unset($SESSION->lmslabs2fa_wantsurl);

$PAGE->set_url('/auth/lmslabs2fa/verify.php');
$PAGE->set_pagelayout('login');
$PAGE->set_context(context_system::instance());
$PAGE->set_title(get_string('twofactorauth', 'auth_lmslabs2fa'));

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('auth_lmslabs2fa/verified', [
    'continueurl' => $wantsurl ?: (new moodle_url('/my'))->out(false),
    'newdeviceurl' => (new moodle_url('/auth/lmslabs2fa/newdevice.php'))->out(false),
]);
echo $OUTPUT->footer();
