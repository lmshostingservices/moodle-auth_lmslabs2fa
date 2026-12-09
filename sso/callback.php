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
 * SSO callback handler.
 *
 * Handles the OAuth2/OIDC callback from the identity provider.
 *
 * @package   auth_lmslabs2fa
 * @copyright 2025 LMS Labs
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore moodle.Files.RequireLogin.Missing -- SSO endpoint: the user is not signed in yet.
require_once(__DIR__ . '/../../../config.php');
require_once(__DIR__ . '/client.php');

global $CFG, $DB, $SESSION;

// Get authorization code and state from callback.
$code = required_param('code', PARAM_TEXT);
$state = required_param('state', PARAM_TEXT);

// Verify state to prevent CSRF attacks.
if (empty($SESSION->lmslabs2fa_oauth_state) || $state !== $SESSION->lmslabs2fa_oauth_state) {
    throw new moodle_exception('invalidoauthstate', 'auth_lmslabs2fa');
}

// Clear the state.
unset($SESSION->lmslabs2fa_oauth_state);

// Exchange code for tokens.
$client = new lmslabs2fa_sso_client();
$token = $client->exchange($code);

if (empty($token['access_token'])) {
    throw new moodle_exception('Failed to obtain access token from identity provider');
}

// Get user info from identity provider.
$userinfo = $client->userinfo($token['access_token']);

if (empty($userinfo['email'])) {
    throw new moodle_exception('Email not provided by identity provider');
}

$email = core_text::strtolower($userinfo['email']);

// Find existing user first so we can detect brand-new provisioning.
$existing = $DB->get_record('user', ['email' => $email, 'deleted' => 0]);

// BUG-SSO-3 FIX: Track whether this is a first-time SSO provisioning.
// auth_lmslabs2fa_user_sso_allowed() checks role assignments; a newly
// created user has none yet and would always be denied. The role-access
// settings restrict which EXISTING Moodle users may use SSO — they are
// not intended to block provisioning of brand-new accounts.
$isnewuser = !$existing;
$user = $existing;

if (!$user) {
    // Create new user from SSO data.
    $user = create_user_record($email, bin2hex(random_bytes(16)));
    $user->email = $email;
    $user->firstname = $userinfo['given_name'] ?? $userinfo['name'] ?? 'SSO';
    $user->lastname = $userinfo['family_name'] ?? 'User';
    $user->auth = 'lmslabs2fa';
    $user->confirmed = 1;
    $user->mnethostid = $CFG->mnet_localhost_id;
    $DB->update_record('user', $user);

    // Reload so role queries use the persisted record.
    $user = $DB->get_record('user', ['id' => $user->id]);
}

// BUG-SSO-1 FIX: Check SSO role access BEFORE completing login.
// Previously: complete_user_login() was called first, then if the access
// check failed we called require_logout() — meaning the user was briefly
// fully authenticated, which is incorrect security behaviour.
// BUG-SSO-3 FIX (continued): Skip role check for newly provisioned users.
require_once($CFG->dirroot . '/auth/lmslabs2fa/lib.php');
if (!$isnewuser && !auth_lmslabs2fa_user_sso_allowed($user)) {
    throw new moodle_exception('sso_role_denied', 'auth_lmslabs2fa');
}

// All checks passed — complete the login.
complete_user_login($user);

// If this user's role requires 2FA, send them to the verification page.
if (auth_lmslabs2fa_user_requires_2fa($user)) {
    redirect(new moodle_url('/auth/lmslabs2fa/login.php'));
}

// Redirect to dashboard.
redirect(new moodle_url('/'));
