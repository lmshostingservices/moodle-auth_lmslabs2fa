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

global $SESSION;

// Check if SSO is enabled.
if (!get_config('auth_lmslabs2fa', 'enablesso')) {
    throw new moodle_exception('ssodisabled', 'auth_lmslabs2fa');
}

// Generate state token for CSRF protection.
$state = bin2hex(random_bytes(16));
$SESSION->lmslabs2fa_oauth_state = $state;

// Build authorization URL.
$params = [
    'response_type' => 'code',
    'client_id' => get_config('auth_lmslabs2fa', 'clientid'),
    'redirect_uri' => (new moodle_url('/auth/lmslabs2fa/sso/callback.php'))->out(false),
    'scope' => 'openid email profile',
    'state' => $state,
];

$authurl = get_config('auth_lmslabs2fa', 'authurl');
if (empty($authurl)) {
    throw new moodle_exception('SSO authorization URL not configured');
}

// Redirect to identity provider.
redirect($authurl . '?' . http_build_query($params));
