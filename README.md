# LMS Labs Two-Factor Login and SSO (auth_lmslabs2fa)

## Summary

Two-factor authentication with any authenticator app, plus single sign-on, for the Moodle roles you choose.

## Description

LMS Labs Two-Factor Login and SSO asks the roles you pick (site administrators by default, or any role defined on your site) for a six-digit code from Google Authenticator, Microsoft Authenticator or any TOTP app after they log in. Users scan a QR code once to set it up. Wrong codes lock the account for a while, and a code can't be used twice. Single sign-on adds a "Log in with Google" (or Microsoft, Okta, Auth0) button for the roles you allow. Web-service token requests can be let through without a code.

## Setup

1. Enable it in *Site administration > Plugins > Authentication > Manage authentication* (click the eye icon).
2. Choose which roles need a code, and which may use single sign-on, in the plugin settings.
3. For single sign-on, register the redirect URI `https://<your site>/auth/lmslabs2fa/sso/callback.php` with your identity provider and enter its client ID, secret and URLs.

The plugin is unlocked with an LMS Labs Site ID and API key (from lms-labs.com) or AI Grader Central Config.

## Moving from auth_simple2fa

Before version 2.0.0 this plugin was called auth_simple2fa (Simple 2FA and SSO). Another plugin on the Moodle Marketplace uses that name, so it is now auth_lmslabs2fa. Install it on a site that has auth_simple2fa and it copies the settings and every user's authenticator (nobody has to scan again), takes the old plugin's place in Manage authentication and turns the old plugin's enforcement off. Change your single sign-on redirect URI to the new path above, then uninstall Simple 2FA from *Site administration > Plugins > Plugins overview*.

## Requirements

Moodle 4.0 to 5.3.

## Licence

GNU GPL v3 or later.
