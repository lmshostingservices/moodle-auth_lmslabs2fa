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

// If not verified, redirect back to login.
if (empty($SESSION->lmslabs2fa_verified)) {
    redirect(new moodle_url('/auth/lmslabs2fa/login.php'));
}

// BUG-2FA-10 FIX: Retrieve and clear the wantsurl stored before the 2FA redirect.
// Falls back to /my if no wantsurl was stored.
$wantsurl = !empty($SESSION->lmslabs2fa_wantsurl) ? $SESSION->lmslabs2fa_wantsurl : null;
unset($SESSION->lmslabs2fa_wantsurl);

$PAGE->set_url('/auth/lmslabs2fa/verify.php');
$PAGE->set_pagelayout('login');
$PAGE->set_context(context_system::instance());
$PAGE->set_title(get_string('twofactorauth', 'auth_lmslabs2fa'));

echo $OUTPUT->header();

echo html_writer::start_div('lmslabs2fa-success', ['style' => 'max-width: 400px; margin: 60px auto; text-align: center;']);

// Success icon.
echo html_writer::tag('div', '✓', ['style' => 'font-size: 60px; color: #28a745; margin-bottom: 20px;']);

echo html_writer::tag('h2', get_string('twofacomplete', 'auth_lmslabs2fa'));

echo html_writer::tag(
    'p',
    'Your identity has been verified. You now have full access to the site.',
    ['style' => 'color: #666; margin: 20px 0;']
);

echo html_writer::link(
    $wantsurl ?: new moodle_url('/my'),
    get_string('continue', 'auth_lmslabs2fa'),
    ['class' => 'btn btn-primary', 'style' => 'padding: 10px 30px;']
);

echo html_writer::end_div();

echo $OUTPUT->footer();
