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
 * Language strings for auth_lmslabs2fa.
 *
 * @package   auth_lmslabs2fa
 * @copyright 2025 LMS Labs
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['adminsonly'] = 'Two-factor authentication is required for site administrators only.';
$string['apicredentials'] = 'API Credentials';
$string['apicredentials_desc'] = 'Enter your LMS Labs credentials to enable plugin unlock verification. These credentials are available from your LMS Labs dashboard at lms-labs.com.';
$string['apikey'] = 'API Key';
$string['apikey_desc'] = 'Your API Key from the LMS Labs dashboard.';
$string['auth_lmslabs2fadescription'] = 'Two-factor authentication using Microsoft Authenticator, Google Authenticator, or any TOTP-compatible app, with optional SSO support.';
$string['authurl'] = 'Authorization URL';
$string['authurl_desc'] = 'OAuth2 authorization endpoint URL';
$string['bypass_webservice']      = 'Bypass 2FA for web service token requests';
$string['bypass_webservice_desc'] = 'When enabled, requests using a Moodle web service token will skip the 2FA check. Required for external integrations like the LMS Dashboard Hub.';
$string['centralconfig_fallback'] = '(Fallback - Central Config takes priority if installed)';
$string['clientid'] = 'Client ID';
$string['clientid_desc'] = 'OAuth2 Client ID from your identity provider';
$string['clientsecret'] = 'Client Secret';
$string['clientsecret_desc'] = 'OAuth2 Client Secret from your identity provider';
$string['continue'] = 'Continue to Dashboard';
$string['enablesso'] = 'Enable SSO';
$string['enablesso_desc'] = 'Enable Single Sign-On via OAuth2/OIDC (Google, Microsoft, etc.)';
$string['enforce_admins']             = 'Enforce 2FA for Site Administrators';
$string['enforce_admins_desc']        = 'Site administrators must complete 2FA on every login session. Recommended: leave enabled.';
$string['enforce_role_desc']          = 'Users assigned the {$a} role in any context must complete two-factor authentication on login.';
$string['enforce_students']           = 'Enforce 2FA for Students';
$string['enforce_students_desc']      = 'Users assigned the Student role in any course must complete 2FA on login.';
$string['enforce_teachers']           = 'Enforce 2FA for Teachers';
$string['enforce_teachers_desc']      = 'Users assigned the Editing Teacher or Non-editing Teacher role in any course must complete 2FA on login.';
$string['entercode'] = 'Enter the 6-digit code from your authenticator app';
$string['heading_2fa_roles']          = '2FA Role Enforcement';
$string['heading_2fa_roles_desc']     = 'Choose which roles must complete two-factor authentication on login. Site Administrators are listed separately above because they are managed by Moodle\'s site-admin system, not a role assignment. All other Moodle roles defined on this site appear below — tick any role to require 2FA for users who hold that role.';
$string['heading_sso_config'] = 'SSO / OAuth2 Configuration (Optional)';
$string['heading_sso_config_desc'] = 'Single Sign-On lets users log in via an external identity provider (Google, Microsoft, Okta, etc.) using the OAuth2/OIDC standard. Leave all fields blank if you only need TOTP-based 2FA (Google Authenticator). To enable SSO: tick \'Enable SSO\', enter your OAuth2 credentials from your identity provider, then purge Moodle caches — a "Sign in with [Provider]" button will appear on the login page.';
$string['heading_sso_roles']          = 'SSO Role Access';
$string['heading_sso_roles_desc']     = 'Choose which roles are allowed to log in via Single Sign-On. Site Administrators are listed separately above. All other Moodle roles defined on this site appear below — tick any role to permit SSO login for users who hold that role. Users with no ticked role will be denied SSO access.';
$string['heading_webservice']     = 'Web Service Access';
$string['invalidcode'] = 'Invalid verification code. Please try again.';
$string['invalidoauthstate'] = 'Invalid OAuth state - possible CSRF attack';
$string['loginwith'] = 'Log in with {$a}';
$string['lost_authenticator_hint']     = 'Got a new phone or switched to a different authenticator app?';
$string['manualentrycode']    = 'Manual entry key';
$string['pluginname'] = 'LMS Labs Two-Factor Login and SSO';
$string['privacy:metadata:auth_lmslabs2fa'] = 'Each user\'s two-factor authenticator details.';
$string['privacy:metadata:auth_lmslabs2fa:confirmed'] = 'Whether the user finished setting up their authenticator app.';
$string['privacy:metadata:auth_lmslabs2fa:failedattempts'] = 'How many wrong codes were entered in a row.';
$string['privacy:metadata:auth_lmslabs2fa:lastcodetime'] = 'When the last code was accepted, used to stop a code being reused.';
$string['privacy:metadata:auth_lmslabs2fa:lockuntil'] = 'When a lockout after too many wrong codes ends.';
$string['privacy:metadata:auth_lmslabs2fa:secret'] = 'The secret key shared with the user\'s authenticator app.';
$string['privacy:metadata:auth_lmslabs2fa:timecreated'] = 'When the authenticator was set up.';
$string['privacy:metadata:auth_lmslabs2fa:userid'] = 'The user the authenticator belongs to.';
$string['privacy:metadata:ssoprovider'] = 'When single sign-on is turned on, users sign in at the identity provider the administrator set up (for example Google or Microsoft), which returns their email address to this site.';
$string['privacy:metadata:ssoprovider:email'] = 'The email address used to match the signed-in user to a Moodle account.';
$string['qrcode_alt']         = 'QR code — scan with Microsoft Authenticator, Google Authenticator, or any TOTP app';
$string['reset_authenticator']         = 'Set up a new authenticator app';
$string['reset_authenticator_confirm'] = 'This will generate a new QR code and invalidate your current authenticator app entry. You will need to scan the new QR code with your app.\n\nAre you sure you want to continue?';
$string['scanqrcode'] = 'Scan this QR code with Microsoft Authenticator, Google Authenticator, or any TOTP app';
$string['setupnoqr'] = 'Set up your authenticator app using the button or the manual key below';
$string['siteid'] = 'Site ID';
$string['siteid_desc'] = 'Your unique Site ID from the LMS Labs dashboard.';
$string['sso_allow_admins']           = 'Allow SSO for Site Administrators';
$string['sso_allow_admins_desc']      = 'Site administrators can use SSO to log in.';
$string['sso_allow_role_desc']        = 'Users assigned the {$a} role in any context are permitted to log in via Single Sign-On.';
$string['sso_allow_students']         = 'Allow SSO for Students';
$string['sso_allow_students_desc']    = 'Users with a Student role in any course can use SSO to log in.';
$string['sso_allow_teachers']         = 'Allow SSO for Teachers';
$string['sso_allow_teachers_desc']    = 'Users with an Editing Teacher or Non-editing Teacher role in any course can use SSO to log in.';
$string['sso_role_denied']            = 'Your account role is not permitted to use Single Sign-On on this site.';
$string['ssodisabled'] = 'Single Sign-On is not enabled';
$string['ssologin'] = 'Sign in with SSO';
$string['tokenurl'] = 'Token URL';
$string['tokenurl_desc'] = 'OAuth2 token endpoint URL';
$string['totp_locked']        = 'Too many failed attempts. Your 2FA access is locked for {$a} minute(s). Please try again later.';
$string['totp_open_app']      = 'Tap to open in Authenticator App (mobile)';
$string['totp_open_app_hint'] = 'On mobile: tap the button above to add your account directly to Microsoft Authenticator, Google Authenticator, or any compatible app. On desktop: use the manual key below — open your authenticator app, choose "Add account → Other account" (or "Enter setup key"), then type the key shown.';
$string['totp_replay']        = 'This code has already been used. Please wait for your authenticator app to generate a new code before trying again.';
$string['twofacomplete'] = 'Two-factor authentication verified successfully.';
$string['twofactorauth'] = 'Two-Factor Authentication';
$string['unlock_required'] = 'This plugin requires 1000 AI credits to unlock. Please visit your LMS Labs dashboard at lms-labs.com to unlock this plugin.';
$string['userinfourl'] = 'User Info URL';
$string['userinfourl_desc'] = 'OAuth2 userinfo endpoint URL';
$string['verify'] = 'Verify';
