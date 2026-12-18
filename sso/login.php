<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.
// require_login() — deliberately omitted: this endpoint uses its own authentication or is not a user-facing web page.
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
 * SSO login initiation page.
 *
 * Redirects to the configured OAuth2/OIDC provider.
 *
 * @package   auth_lmslabs2fa
 * @copyright 2025 LMS Labs
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore moodle.Files.RequireLogin.Missing -- SSO endpoint: the user is not signed in yet.
require_once(__DIR__ . '/../../../config.php');
require_once($CFG->dirroot . '/auth/lmslabs2fa/lib.php');

use auth_lmslabs2fa\sso_client;
use auth_lmslabs2fa\unlock_verifier;

global $SESSION;

$PAGE->set_url('/auth/lmslabs2fa/sso/login.php');
$PAGE->set_context(context_system::instance());

if (!auth_lmslabs2fa_is_enabled() || !get_config('auth_lmslabs2fa', 'enablesso') || !unlock_verifier::can_use()) {
    throw new moodle_exception('ssodisabled', 'auth_lmslabs2fa');
}

$authurl = get_config('auth_lmslabs2fa', 'authurl');
if (empty($authurl)) {
    throw new moodle_exception('sso_notconfigured', 'auth_lmslabs2fa');
}

// Remember where to go afterwards (local addresses only).
$wantsurl = optional_param('wantsurl', '', PARAM_LOCALURL);
$SESSION->lmslabs2fa_sso_wantsurl = $wantsurl ?: null;

// Generate state token for CSRF protection.
$state = bin2hex(random_bytes(16));
$SESSION->lmslabs2fa_oauth_state = $state;

$params = [
    'response_type' => 'code',
    'client_id' => get_config('auth_lmslabs2fa', 'clientid'),
    'redirect_uri' => sso_client::redirect_uri(),
    'scope' => 'openid email profile',
    'state' => $state,
];

redirect($authurl . (strpos($authurl, '?') === false ? '?' : '&') . http_build_query($params, '', '&'));
