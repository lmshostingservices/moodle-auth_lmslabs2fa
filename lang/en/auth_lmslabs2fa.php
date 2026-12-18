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

$string['apicredentials'] = 'API Credentials';
$string['apicredentials_desc'] = 'Enter your LMS Labs Site ID and API key to unlock 2FA for other roles and single sign-on. Two-factor login for site administrators works without them. Get them by registering this site at lms-labs.com (use the same site address you gave at Moodle Marketplace checkout).';
$string['apikey'] = 'API Key';
$string['apikey_desc'] = 'Your API Key from the LMS Labs dashboard.';
$string['auth_lmslabs2fadescription'] = 'Two-factor login with Google Authenticator, Microsoft Authenticator or any TOTP app, with optional single sign-on. Nothing is enforced until the plugin is enabled in Manage authentication.';
$string['authurl'] = 'Authorization URL';
$string['authurl_desc'] = 'OAuth2 authorization endpoint URL';
$string['bypass_webservice'] = 'Bypass 2FA for web service token requests';
$string['bypass_webservice_desc'] = 'When enabled, requests using a Moodle web service token will skip the 2FA check. Required for external integrations like the LMS Dashboard Hub.';
$string['centralconfig_fallback'] = '(LMS Labs Central Config takes priority if it is installed.)';
$string['cli_reset_done'] = 'The authenticator of {$a} was reset. They will set up a new authenticator app at their next sign-in.';
$string['cli_reset_help'] = 'Reset a user\'s two-factor authenticator, for example when an administrator is locked out.

Options:
-u, --username=USERNAME  The user to reset
-h, --help               Show this help

Example:
php auth/lmslabs2fa/cli/reset.php --username=admin';
$string['cli_reset_nouser'] = 'No active user with the username {$a}.';
$string['clientid'] = 'Client ID';
$string['clientid_desc'] = 'OAuth2 Client ID from your identity provider';
$string['clientsecret'] = 'Client Secret';
$string['clientsecret_desc'] = 'OAuth2 Client Secret from your identity provider';
$string['continue'] = 'Continue';
$string['enablesso'] = 'Enable SSO';
$string['enablesso_desc'] = 'Enable Single Sign-On via OAuth2/OIDC (Google, Microsoft, etc.)';
$string['enforce_admins'] = 'Enforce 2FA for Site Administrators';
$string['enforce_admins_desc'] = 'Site administrators must enter a code from their authenticator app in every new session. Free, no LMS Labs account needed. Applies only once the plugin is enabled in Manage authentication.';
$string['enforce_role_desc'] = 'Users assigned the {$a} role in any context must complete two-factor authentication on login.';
$string['enforce_students'] = 'Enforce 2FA for Students';
$string['enforce_students_desc'] = 'Users assigned the Student role in any course must complete 2FA on login.';
$string['enforce_teachers'] = 'Enforce 2FA for Teachers';
$string['enforce_teachers_desc'] = 'Users assigned the Editing Teacher or Non-editing Teacher role in any course must complete 2FA on login.';
$string['entercode'] = 'Enter the 6-digit code from your authenticator app';
$string['heading_2fa_roles'] = '2FA Role Enforcement';
$string['heading_2fa_roles_desc'] = 'Choose which other roles must complete two-factor login. Requiring 2FA for roles other than site administrators is part of the one-time LMS Labs unlock: until the plugin is unlocked, these ticks are saved but not enforced (the status box at the top of this page shows whether they are active).';
$string['heading_sso_config'] = 'SSO / OAuth2 Configuration (Optional)';
$string['heading_sso_config_desc'] = 'Single sign-on lets people sign in with an OAuth2 / OpenID Connect provider (Google, Microsoft, Okta, Auth0). It is part of the one-time LMS Labs unlock. Register the redirect URI https://YOUR-SITE/auth/lmslabs2fa/sso/callback.php with the provider. Only accounts whose email address the provider has verified are signed in, and only if exactly one active Moodle account has that address.';
$string['heading_sso_roles'] = 'SSO Role Access';
$string['heading_sso_roles_desc'] = 'Choose which roles are allowed to log in via Single Sign-On. Site Administrators are listed separately above. All other Moodle roles defined on this site appear below — tick any role to permit SSO login for users who hold that role. Users with no ticked role will be denied SSO access.';
$string['heading_webservice'] = 'Web Service Access';
$string['invalidcode'] = 'Invalid verification code. Please try again.';
$string['invalidoauthstate'] = 'The sign-in request has expired or was not started from this site. Please try again.';
$string['loginwith'] = 'Log in with {$a}';
$string['lost_authenticator_hint'] = 'Lost your phone or authenticator app? Ask a site administrator to reset your two-factor login. You can set up a new app yourself after entering a code.';
$string['manage_intro'] = 'Users who have set up (or started setting up) an authenticator app. Resetting removes it: the user sets up a new app at their next sign-in. Only reset after confirming the person\'s identity.';
$string['manage_more'] = 'Showing the first 100 of {$a}. Search to narrow the list.';
$string['manage_none'] = 'No users found.';
$string['manage_reset'] = 'Reset authenticator';
$string['manage_resetconfirm'] = 'Reset the authenticator of {$a}? Their current app stops working and they set up a new one at their next sign-in.';
$string['manage_resetdone'] = 'The authenticator of {$a} was reset.';
$string['manage_search'] = 'Name, username or email';
$string['manage_since'] = 'Set up on';
$string['manage_status_active'] = 'Set up';
$string['manage_status_locked'] = 'Locked after wrong codes';
$string['manage_status_pending'] = 'Set-up not finished';
$string['manage_title'] = 'Two-factor login: reset a user\'s authenticator';
$string['manualentrycode'] = 'Manual entry key';
$string['newdevice_done'] = 'Your new authenticator app is set up. The old one no longer works.';
$string['newdevice_hint'] = 'New phone or different app?';
$string['newdevice_restart'] = 'Too many wrong codes. A new QR code has been made; scan it and try again.';
$string['newdevice_title'] = 'Set up a new authenticator app';
$string['pluginname'] = 'LMS Labs Two-Factor Login and SSO';
$string['privacy:metadata:auth_lmslabs2fa'] = 'Each user\'s two-factor authenticator details.';
$string['privacy:metadata:auth_lmslabs2fa:confirmed'] = 'Whether the user finished setting up their authenticator app.';
$string['privacy:metadata:auth_lmslabs2fa:failedattempts'] = 'How many wrong codes were entered in a row.';
$string['privacy:metadata:auth_lmslabs2fa:lastcodetime'] = 'When the last code was accepted, used to stop a code being reused.';
$string['privacy:metadata:auth_lmslabs2fa:lockuntil'] = 'When a lockout after too many wrong codes ends.';
$string['privacy:metadata:auth_lmslabs2fa:secret'] = 'The secret key shared with the user\'s authenticator app.';
$string['privacy:metadata:auth_lmslabs2fa:timecreated'] = 'When the authenticator was set up.';
$string['privacy:metadata:auth_lmslabs2fa:userid'] = 'The user the authenticator belongs to.';
$string['privacy:metadata:lms_labs_unlock'] = 'To check and activate role enforcement and single sign-on, the site sends its LMS Labs Site ID and API key to lms-labs.com. No user data is sent.';
$string['privacy:metadata:lms_labs_unlock:siteid'] = 'The LMS Labs Site ID configured for this Moodle site.';
$string['privacy:metadata:ssoprovider'] = 'When single sign-on is turned on, users sign in at the identity provider the administrator set up (for example Google or Microsoft), which returns their email address to this site.';
$string['privacy:metadata:ssoprovider:email'] = 'The email address used to match the signed-in user to a Moodle account.';
$string['qrcode_alt'] = 'QR code — scan with Microsoft Authenticator, Google Authenticator, or any TOTP app';
$string['quickstart_desc'] = '<p><strong>Quick start, 2FA for administrators (free):</strong> enable LMS Labs Two-Factor Login in <a href="{$a->manageauths}">Manage authentication</a> (eye icon). Each administrator then scans a QR code with an authenticator app at their next page load and enters a 6-digit code in every new session. Nothing is enforced before the plugin is enabled.</p><p><strong>Role enforcement and single sign-on</strong> need the one-time LMS Labs unlock. A Moodle Marketplace purchase includes it; see the <a href="{$a->unlock}">Activation page</a>. No credits are ever spent without your confirmation there.</p><p>Someone lost their authenticator? <a href="{$a->manage}">Reset a user\'s authenticator</a>.</p>';
$string['reset_authenticator'] = 'Set up a new authenticator app';
$string['scanqrcode'] = 'Scan this QR code with Microsoft Authenticator, Google Authenticator, or any TOTP app';
$string['secret_unreadable'] = 'Your authenticator details cannot be read on this server (the site\'s encryption key has changed). Ask a site administrator to reset your two-factor login.';
$string['setupnoqr'] = 'Set up your authenticator app using the button or the manual key below';
$string['siteid'] = 'Site ID';
$string['siteid_desc'] = 'Your unique Site ID from the LMS Labs dashboard.';
$string['sso_allow_admins'] = 'Allow SSO for Site Administrators';
$string['sso_allow_admins_desc'] = 'Site administrators can use SSO to log in.';
$string['sso_allow_role_desc'] = 'Users assigned the {$a} role in any context are permitted to log in via Single Sign-On.';
$string['sso_allow_students'] = 'Allow SSO for Students';
$string['sso_allow_students_desc'] = 'Users with a Student role in any course can use SSO to log in.';
$string['sso_allow_teachers'] = 'Allow SSO for Teachers';
$string['sso_allow_teachers_desc'] = 'Users with an Editing Teacher or Non-editing Teacher role in any course can use SSO to log in.';
$string['sso_ambiguous'] = 'More than one account uses this email address, so single sign-on cannot tell which one is yours. Contact a site administrator.';
$string['sso_authnotallowed'] = 'This account cannot sign in with single sign-on.';
$string['sso_create_accounts'] = 'Create accounts on first SSO sign-in';
$string['sso_create_accounts_desc'] = 'When on, a person with no account here gets a new one at their first single sign-on (only if account creation is not prevented in the site\'s authentication settings). When off, only existing accounts can sign in.';
$string['sso_emailnotverified'] = 'Your identity provider did not confirm that this email address is verified, so you cannot sign in with it.';
$string['sso_noaccount'] = 'There is no account on this site for this email address.';
$string['sso_noemail'] = 'The identity provider did not return an email address.';
$string['sso_notconfigured'] = 'Single sign-on is not configured yet.';
$string['sso_notoken'] = 'The identity provider did not return an access token. Please try again.';
$string['sso_role_denied'] = 'Your account role is not permitted to use Single Sign-On on this site.';
$string['sso_suspended'] = 'This account is suspended.';
$string['sso_trust_email'] = 'Trust email addresses from this provider';
$string['sso_trust_email_desc'] = 'Off (recommended): an account is only signed in when the provider marks the email address as verified (email_verified). Turn on only for a provider that issues every address itself and does not send email_verified, such as a Microsoft Entra ID tenant limited to your organisation. Anyone who can set any address at the provider could then sign in as the owner of that address here.';
$string['ssodisabled'] = 'Single Sign-On is not enabled';
$string['ssoprovider_default'] = 'single sign-on';
$string['status_admins'] = 'Two-factor login for site administrators';
$string['status_enabled'] = 'Plugin enabled in <a href="{$a}">Manage authentication</a> (nothing is enforced until it is)';
$string['status_heading'] = 'Status';
$string['status_off'] = 'Off';
$string['status_on'] = 'On';
$string['status_roles'] = 'Two-factor login for other roles (ticked: {$a})';
$string['status_sso'] = 'Single sign-on';
$string['status_unlocked'] = 'One-time LMS Labs unlock for role enforcement and single sign-on (<a href="{$a}">Activation page</a>)';
$string['tokenurl'] = 'Token URL';
$string['tokenurl_desc'] = 'OAuth2 token endpoint URL';
$string['totp_locked'] = 'Too many failed attempts. Your 2FA access is locked for {$a} minute(s). Please try again later.';
$string['totp_open_app'] = 'Tap to open in Authenticator App (mobile)';
$string['totp_open_app_hint'] = 'On mobile: tap the button above to add your account directly to Microsoft Authenticator, Google Authenticator, or any compatible app. On desktop: use the manual key below — open your authenticator app, choose "Add account → Other account" (or "Enter setup key"), then type the key shown.';
$string['totp_replay'] = 'This code has already been used. Please wait for your authenticator app to generate a new code before trying again.';
$string['twofacomplete'] = 'Two-factor authentication verified successfully.';
$string['twofactorauth'] = 'Two-Factor Authentication';
$string['twofactorrequired'] = 'Two-factor login is required. Open the site in your browser and enter the code from your authenticator app first.';
$string['unlock_balance'] = 'LMS Labs credit balance: {$a}';
$string['unlock_button'] = 'Unlock';
$string['unlock_check'] = 'Check access';
$string['unlock_checkedat'] = '(checked {$a})';
$string['unlock_confirm'] = 'Activate LMS Labs Two-Factor Login and SSO for this site? If LMS Labs finds a Moodle Marketplace purchase for this site, nothing is charged. Otherwise {$a} LMS Labs credits are spent once. This cannot be undone.';
$string['unlock_confirmbutton'] = 'Unlock (at most {$a} credits)';
$string['unlock_credits'] = '{$a} credits';
$string['unlock_credits_text'] = 'No Marketplace purchase? The activation costs {$a} LMS Labs credits, charged once for this site. Credits are only spent when you press Unlock and confirm the price. Checking access is free, and nothing is ever charged automatically.';
$string['unlock_credits_text_noprice'] = 'No Marketplace purchase? The activation can also be paid once with LMS Labs credits. The price is shown here when LMS Labs can be reached, and credits are only spent after you confirm it.';
$string['unlock_credits_title'] = 'Activating with LMS Labs credits';
$string['unlock_intro'] = 'Two-factor login for site administrators is free. Requiring it for other roles, and single sign-on, need a one-time unlock for this site.';
$string['unlock_marketplace_intro'] = 'Buying LMS Labs Two-Factor Login and SSO on the Moodle Marketplace includes the one-time activation for one site. You do not pay again and no LMS Labs credits are used. LMS Labs recognises the purchase from the Moodle site address entered at checkout.';
$string['unlock_marketplace_support'] = 'If the purchase is not recognised (for example because a different site address was entered at checkout), contact LMS Labs support with your Marketplace order details. Pressing Unlock again will not fix it.';
$string['unlock_marketplace_title'] = 'Bought on the Moodle Marketplace?';
$string['unlock_msg_locked'] = 'Access checked: this site is not activated yet.';
$string['unlock_msg_unknown'] = 'LMS Labs could not be reached. Try again later; anything already unlocked keeps working meanwhile.';
$string['unlock_msg_unlocked'] = 'Access checked: LMS Labs Two-Factor Login and SSO is activated on this site.';
$string['unlock_nocredentials'] = 'Enter your LMS Labs Site ID and API key in the <a href="{$a}">plugin settings</a> first.';
$string['unlock_noprice'] = 'LMS Labs did not confirm the activation price, so nothing can be unlocked right now. Try again later.';
$string['unlock_outcome_already'] = 'This site was already activated. Nothing was charged.';
$string['unlock_outcome_ambiguous'] = 'Not activated: LMS Labs could not match this site to a single Marketplace purchase. Contact LMS Labs support; trying again will not fix this. {$a->message}';
$string['unlock_outcome_changed'] = 'Not activated: the price changed after you confirmed it. Nothing was charged. Review the new price and try again.';
$string['unlock_outcome_insufficient'] = 'Not activated: not enough LMS Labs credits. Nothing was charged. {$a->message}';
$string['unlock_outcome_nocredentials'] = 'Not activated: enter your LMS Labs Site ID and API key first. Nothing was sent.';
$string['unlock_outcome_purchase'] = 'LMS Labs Two-Factor Login and SSO is activated from your Moodle Marketplace purchase. No credits were used.';
$string['unlock_outcome_refused'] = 'Not activated: LMS Labs refused the request ({$a->message}).';
$string['unlock_outcome_unknown'] = 'LMS Labs did not give a clear answer ({$a->message}). Press Check access before trying again.';
$string['unlock_outcome_unlocked'] = 'LMS Labs Two-Factor Login and SSO is activated on this site. LMS Labs recorded {$a->credits} credits for the activation.';
$string['unlock_required'] = 'Role enforcement and single sign-on are not unlocked on this site yet, so only site administrators are asked for a code. If you bought the plugin on the Moodle Marketplace, the purchase includes the unlock and there is nothing more to pay: open the <a href="{$a}">Activation page</a> to link it. Without a Marketplace purchase, the same page shows the one-time LMS Labs credit price; credits are only spent after you confirm it.';
$string['unlock_status'] = 'Activation status';
$string['unlock_status_locked'] = 'Not activated';
$string['unlock_status_unlocked'] = 'Activated';
$string['unlock_step1'] = 'At Marketplace checkout, enter this Moodle site\'s web address.';
$string['unlock_step2'] = 'Register this site at lms-labs.com with the same web address. This gives you a Site ID and an API key.';
$string['unlock_step3'] = 'Enter the Site ID and API key in the <a href="{$a}">plugin settings</a> (or in LMS Labs Central Config if you use it).';
$string['unlock_step4'] = 'Come back to this page and press Unlock. LMS Labs finds your Marketplace purchase and activates the plugin without any charge.';
$string['unlock_title'] = 'Two-factor login: activation';
$string['unlock_unlimited'] = 'Unlimited';
$string['unlock_what_free'] = 'Free, without the unlock: two-factor login for site administrators.';
$string['unlock_what_paid'] = 'Added by the unlock: two-factor login for any other role you tick, and single sign-on with Google, Microsoft, Okta or Auth0.';
$string['unlock_what_title'] = 'What the unlock adds';
$string['userinfourl'] = 'User Info URL';
$string['userinfourl_desc'] = 'OAuth2 userinfo endpoint URL';
$string['verified_text'] = 'Your identity has been verified. You now have full access to the site.';
$string['verify'] = 'Verify';
