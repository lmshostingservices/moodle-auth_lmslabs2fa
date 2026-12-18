# LMS Labs Two-Factor Login and SSO (auth_lmslabs2fa)

## Summary

Two-factor authentication with any authenticator app, plus single sign-on, for the Moodle roles you choose.

## Description

LMS Labs Two-Factor Login and SSO asks site administrators (and, once unlocked, any other roles you pick) for a six-digit code from Google Authenticator, Microsoft Authenticator or any TOTP app after they log in. Users scan a QR code once to set it up. Until the code is entered the session can do nothing else, wrong codes lock the account for a while, and a code can't be used twice. Secrets are stored encrypted. A lost authenticator is reset by a site administrator, and a user can move to a new app after entering a code. Single sign-on adds a "Log in with Google" (or Microsoft, Okta, Auth0) button for the roles you allow, and only signs in accounts whose email address the provider has verified.

## What is free and what the unlock adds

- Free, with no LMS Labs account: two-factor login for site administrators.
- One-time unlock for this site: two-factor login for any other role, and single sign-on.

**Bought on the Moodle Marketplace?** The purchase includes the unlock; there is nothing more to pay. Enter this Moodle site's address at checkout, register the same address at lms-labs.com to get a Site ID and API key, enter them in the plugin settings, then press Unlock on the plugin's Activation page (Site administration > Plugins > Authentication > Two-factor login: activation). LMS Labs finds the purchase and no credits are used.

Without a Marketplace purchase, the Activation page shows the one-time price in LMS Labs credits. Credits are only spent after you confirm that price; the plugin never spends credits by itself.

## Setup

1. Enable it in *Site administration > Plugins > Authentication > Manage authentication* (click the eye icon). Nothing is enforced before this.
2. Each administrator scans the QR code shown at their next page load and enters a code.
3. Optional (unlock needed): choose other roles that need a code, and which roles may use single sign-on.
4. For single sign-on, register the redirect URI `https://<your site>/auth/lmslabs2fa/sso/callback.php` with your identity provider and enter its client ID, secret and URLs.

## Lost authenticator

A site administrator resets it in *Site administration > Plugins > Authentication > Two-factor login: reset a user's authenticator*. A locked-out administrator can be reset on the server with `php auth/lmslabs2fa/cli/reset.php --username=<username>`.

## Moving from auth_simple2fa

Before version 2.0.0 this plugin was called auth_simple2fa (Simple 2FA and SSO). Another plugin on the Moodle Marketplace uses that name, so it is now auth_lmslabs2fa. Install it on a site that has auth_simple2fa and it copies the settings and every user's authenticator (nobody has to scan again), takes the old plugin's place in Manage authentication and turns the old plugin's enforcement off. Change your single sign-on redirect URI to the new path above, then uninstall Simple 2FA from *Site administration > Plugins > Plugins overview*.

## Requirements

Moodle 4.0 to 5.3.

## Licence

GNU GPL v3 or later.
