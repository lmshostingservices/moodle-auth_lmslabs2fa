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
require_once($CFG->dirroot . '/auth/lmslabs2fa/lib.php');

use auth_lmslabs2fa\sso_account;
use auth_lmslabs2fa\sso_client;
use auth_lmslabs2fa\unlock_verifier;

global $CFG, $DB, $SESSION;

$PAGE->set_url('/auth/lmslabs2fa/sso/callback.php');
$PAGE->set_context(context_system::instance());

if (!auth_lmslabs2fa_is_enabled() || !get_config('auth_lmslabs2fa', 'enablesso') || !unlock_verifier::can_use()) {
    throw new moodle_exception('ssodisabled', 'auth_lmslabs2fa');
}

// Get authorization code and state from callback.
$code = required_param('code', PARAM_TEXT);
$state = required_param('state', PARAM_ALPHANUM);

// Verify state to prevent CSRF attacks.
if (empty($SESSION->lmslabs2fa_oauth_state) || !hash_equals($SESSION->lmslabs2fa_oauth_state, $state)) {
    throw new moodle_exception('invalidoauthstate', 'auth_lmslabs2fa');
}
unset($SESSION->lmslabs2fa_oauth_state);
$wantsurl = $SESSION->lmslabs2fa_sso_wantsurl ?? null;
unset($SESSION->lmslabs2fa_sso_wantsurl);

// Exchange code for tokens.
$client = new sso_client();
$token = $client->exchange($code);
if (empty($token['access_token'])) {
    throw new moodle_exception('sso_notoken', 'auth_lmslabs2fa');
}

// Find the account: verified email, one active account, allowed role (see sso_account).
$user = sso_account::resolve($client->userinfo($token['access_token']));

// All checks passed — complete the login.
complete_user_login($user);

// If this user's role requires 2FA, send them to the verification page first.
if (auth_lmslabs2fa_user_requires_2fa($user)) {
    if ($wantsurl) {
        $SESSION->lmslabs2fa_wantsurl = $wantsurl;
    }
    redirect(new moodle_url('/auth/lmslabs2fa/login.php'));
}

redirect($wantsurl ?: new moodle_url('/'));
