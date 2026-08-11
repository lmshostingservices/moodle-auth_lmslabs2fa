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
 * Language strings for auth_simple2fa.
 *
 * @package   auth_simple2fa
 * @copyright 2025 AI Grader
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Simple 2FA and SSO';
$string['auth_simple2fadescription'] = 'Two-factor authentication using Microsoft Authenticator, Google Authenticator, or any TOTP-compatible app, with optional SSO support.';

// SSO Configuration section heading (BUG-SSO-2 FIX)
$string['heading_sso_config'] = 'SSO / OAuth2 Configuration (Optional)';
$string['heading_sso_config_desc'] = 'Single Sign-On lets users log in via an external identity provider (Google, Microsoft, Okta, etc.) using the OAuth2/OIDC standard. Leave all fields blank if you only need TOTP-based 2FA (Google Authenticator). To enable SSO: tick \'Enable SSO\', enter your OAuth2 credentials from your identity provider, then purge Moodle caches — a "Sign in with [Provider]" button will appear on the login page.';

// Settings
$string['enablesso'] = 'Enable SSO';
$string['enablesso_desc'] = 'Enable Single Sign-On via OAuth2/OIDC (Google, Microsoft, etc.)';
$string['clientid'] = 'Client ID';
$string['clientid_desc'] = 'OAuth2 Client ID from your identity provider';
$string['clientsecret'] = 'Client Secret';
$string['clientsecret_desc'] = 'OAuth2 Client Secret from your identity provider';
$string['authurl'] = 'Authorization URL';
$string['authurl_desc'] = 'OAuth2 authorization endpoint URL';
$string['tokenurl'] = 'Token URL';
$string['tokenurl_desc'] = 'OAuth2 token endpoint URL';
$string['userinfourl'] = 'User Info URL';
$string['userinfourl_desc'] = 'OAuth2 userinfo endpoint URL';

// 2FA pages
$string['twofactorauth'] = 'Two-Factor Authentication';
$string['scanqrcode'] = 'Scan this QR code with Microsoft Authenticator, Google Authenticator, or any TOTP app';
$string['entercode'] = 'Enter the 6-digit code from your authenticator app';
$string['verify'] = 'Verify';
$string['invalidcode'] = 'Invalid verification code. Please try again.';
$string['twofacomplete'] = 'Two-factor authentication verified successfully.';
$string['continue'] = 'Continue to Dashboard';

// SSO
$string['ssodisabled'] = 'Single Sign-On is not enabled';
$string['invalidoauthstate'] = 'Invalid OAuth state - possible CSRF attack';
$string['ssologin'] = 'Sign in with SSO';
$string['loginwith'] = 'Log in with {$a}';

// Errors
$string['adminsonly'] = 'Two-factor authentication is required for site administrators only.';

// Unlock verification
$string['unlock_required'] = 'This plugin requires 1000 AI credits to unlock. Please visit your AI Grader dashboard at lms-labs.com to unlock this plugin.';

// API Credentials
$string['apicredentials'] = 'API Credentials';
$string['apicredentials_desc'] = 'Enter your AI Grader credentials to enable plugin unlock verification. These credentials are available from your AI Grader dashboard at lms-labs.com.';
$string['siteid'] = 'Site ID';
$string['siteid_desc'] = 'Your unique Site ID from the AI Grader dashboard.';
$string['apikey'] = 'API Key';
$string['apikey_desc'] = 'Your API Key from the AI Grader dashboard.';
$string['centralconfig_fallback'] = '(Fallback - Central Config takes priority if installed)';

// Web service bypass
$string['heading_webservice']     = 'Web Service Access';
$string['bypass_webservice']      = 'Bypass 2FA for web service token requests';
$string['bypass_webservice_desc'] = 'When enabled, requests using a Moodle web service token will skip the 2FA check. Required for external integrations like the LMS Dashboard Hub.';

// 2FA Role Enforcement
$string['heading_2fa_roles']          = '2FA Role Enforcement';
$string['heading_2fa_roles_desc']     = 'Choose which roles must complete two-factor authentication on login. Site Administrators are listed separately above because they are managed by Moodle\'s site-admin system, not a role assignment. All other Moodle roles defined on this site appear below — tick any role to require 2FA for users who hold that role.';
$string['enforce_admins']             = 'Enforce 2FA for Site Administrators';
$string['enforce_admins_desc']        = 'Site administrators must complete 2FA on every login session. Recommended: leave enabled.';
$string['enforce_teachers']           = 'Enforce 2FA for Teachers';
$string['enforce_teachers_desc']      = 'Users assigned the Editing Teacher or Non-editing Teacher role in any course must complete 2FA on login.';
$string['enforce_students']           = 'Enforce 2FA for Students';
$string['enforce_students_desc']      = 'Users assigned the Student role in any course must complete 2FA on login.';
$string['enforce_role_desc']          = 'Users assigned the {$a} role in any context must complete two-factor authentication on login.';

// SSO Role Access
$string['heading_sso_roles']          = 'SSO Role Access';
$string['heading_sso_roles_desc']     = 'Choose which roles are allowed to log in via Single Sign-On. Site Administrators are listed separately above. All other Moodle roles defined on this site appear below — tick any role to permit SSO login for users who hold that role. Users with no ticked role will be denied SSO access.';
$string['sso_allow_role_desc']        = 'Users assigned the {$a} role in any context are permitted to log in via Single Sign-On.';
$string['sso_allow_admins']           = 'Allow SSO for Site Administrators';
$string['sso_allow_admins_desc']      = 'Site administrators can use SSO to log in.';
$string['sso_allow_teachers']         = 'Allow SSO for Teachers';
$string['sso_allow_teachers_desc']    = 'Users with an Editing Teacher or Non-editing Teacher role in any course can use SSO to log in.';
$string['sso_allow_students']         = 'Allow SSO for Students';
$string['sso_allow_students_desc']    = 'Users with a Student role in any course can use SSO to log in.';
$string['sso_role_denied']            = 'Your account role is not permitted to use Single Sign-On on this site.';

// Brute force lockout and replay protection (v1.3.2)
$string['totp_locked']        = 'Too many failed attempts. Your 2FA access is locked for {$a} minute(s). Please try again later.';
$string['totp_replay']        = 'This code has already been used. Please wait for your authenticator app to generate a new code before trying again.';
$string['totp_open_app']      = 'Tap to open in Authenticator App (mobile)';
$string['totp_open_app_hint'] = 'On mobile: tap the button above to add your account directly to Microsoft Authenticator, Google Authenticator, or any compatible app. On desktop: use the manual key below — open your authenticator app, choose "Add account → Other account" (or "Enter setup key"), then type the key shown.';
$string['manualentrycode']    = 'Manual entry key';
$string['qrcode_alt']         = 'QR code — scan with Microsoft Authenticator, Google Authenticator, or any TOTP app';

// Re-enrolment (new device / switched authenticator app)
$string['lost_authenticator_hint']     = 'Got a new phone or switched to a different authenticator app?';
$string['reset_authenticator']         = 'Set up a new authenticator app';
$string['reset_authenticator_confirm'] = 'This will generate a new QR code and invalidate your current authenticator app entry. You will need to scan the new QR code with your app.\n\nAre you sure you want to continue?';

$string['privacy:metadata'] = 'The auth_simple2fa plugin does not store any personal data.';
$string['privacy:metadata:auth_simple2fa'] = 'The Simple 2FA plugin stores each administrator\'s TOTP configuration.';
$string['privacy:metadata:auth_simple2fa:userid'] = 'The Moodle user ID.';
$string['privacy:metadata:auth_simple2fa:secret'] = 'The encrypted TOTP secret key.';
$string['privacy:metadata:auth_simple2fa:confirmed'] = 'Whether the user has confirmed their 2FA setup.';
$string['privacy:metadata:auth_simple2fa:timecreated'] = 'The time the 2FA record was created.';
$string['privacy:metadata:auth_simple2fa:lastcodetime'] = 'The time slot of the last verified code.';
$string['privacy:metadata:auth_simple2fa:failedattempts'] = 'The number of consecutive failed login attempts.';
$string['privacy:metadata:auth_simple2fa:lockuntil'] = 'The time until which 2FA login is locked.';
