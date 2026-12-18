## [v2.1.0] - 2026-12-18

Security release following the Moodle Marketplace review. Upgrade as soon as you can; nothing needs to be set up again.

### Security
- The authenticator can no longer be replaced with only the password. Before, anyone who knew a user's password could ask the 2FA page for a new QR code and register their own app. Now a new app can only be set up after entering a correct code from the current one (the new "Set up a new authenticator app" link after verifying), or by a site administrator: Site administration > Plugins > Authentication > "Two-factor login: reset a user's authenticator", or `php auth/lmslabs2fa/cli/reset.php --username=<user>` on the server.
- A session that has passed only the password can do nothing else until the code is entered. AJAX, web service and other requests are now refused instead of being let through. Token web services still work when "Bypass 2FA for web service token requests" is on.
- Single sign-on only signs in an account when the identity provider says the email address is verified, exactly one active account has that address, the account is not suspended and its authentication method is enabled. New accounts are only created when the new "Create accounts on first SSO sign-in" setting is on and the site allows account creation (off by default; before, accounts were always created). If your provider does not send email_verified (some Microsoft Entra ID set-ups), see the new "Trust email addresses from this provider" setting.
- Authenticator secrets are now encrypted with Moodle's encryption API (the key is in the site's data directory). Existing secrets are encrypted during the upgrade; nobody has to scan again.

### Changed
- Nothing is enforced until the plugin is enabled in Manage authentication. Before, installing it sent every administrator to the 2FA set-up page straight away.
- One rule everywhere: 2FA for site administrators is free and needs no account; 2FA for other roles and single sign-on need the one-time LMS Labs unlock. The settings page now has a status box saying exactly what is active.
- The plugin no longer spends LMS Labs credits by itself. A new Activation page (Site administration > Plugins > Authentication > "Two-factor login: activation") explains that a Moodle Marketplace purchase includes the unlock, and asks for confirmation of the price before any credits are spent. Sites that are already unlocked stay unlocked.
- All text is translatable, the pages use templates and a stylesheet, and the plugin's classes are autoloaded.

## [v2.0.0] - 2026-12-09

### Changed
- New name: Simple 2FA and SSO (auth_simple2fa) is now LMS Labs Two-Factor Login and SSO (auth_lmslabs2fa), because another plugin on the Moodle Marketplace already uses the name auth_simple2fa. It installs as a new plugin in auth/lmslabs2fa.
- Moving from the old plugin: install this one on a site that has auth_simple2fa and it copies the settings and every user's authenticator, so nobody has to scan a new QR code. It takes the old plugin's place in Manage authentication and switches the old plugin's enforcement off, so users are not asked for a code twice. Then uninstall Simple 2FA from Site administration > Plugins > Plugins overview.
- If you use single sign-on, change the redirect URI at your identity provider (Google, Microsoft, Okta or Auth0) from /auth/simple2fa/sso/callback.php to /auth/lmslabs2fa/sso/callback.php.
- The privacy provider now describes the stored authenticator details and supports export and deletion.

## [v1.5.12] - 2026-12-07

### Changed
- Supports Moodle 5.3. The declared supported range now runs to Moodle 5.3 (tested on 5.3.2), so the plugins overview no longer warns that this plugin does not support the site's Moodle version. Also tidies the code so it passes Moodle's own plugin checks (code style, documentation and build files only; no change to how it works). Nothing to do after upgrading.

## [v1.5.11] - 2026-11-02

### Fixed
- Run unlock verification and load Moodle roles only on this plugin's own settings page, rather than during unrelated administration settings-tree builds.

## [v1.5.10] - 2026-09-11

### Fixed
- The setup QR code now renders on every install. It was previously drawn by `\Endroid\QrCode`, which is not autoloadable on all Moodle sites, so `qr_data_uri()` returned null and users enrolling a new device saw only the deep-link button and manual key while the page still told them to scan a code.
- QR codes are now produced by a self-contained encoder bundled with the plugin (`classes/qrencoder.php`): byte mode, EC level M, versions 1-15, rendered as a scalable SVG. No external service, no third-party library, no GD requirement.

### Changed
- The setup page now shows the QR code, the mobile deep-link button and the manual key together, rather than the button only as a fallback.
- The "Scan this QR code" heading is only shown when a QR code is actually rendered.

## [v1.5.9] - 2026-09-08

### Changed
- Rebuilt the v1.5.8 web-service handling fix without internal release metadata in the public Moodle package.

## [v1.5.8] - 2026-09-08

### Fixed
- Authenticated Moodle web-service token requests now bypass the interactive Simple2FA redirect in both enforcement hooks when the existing Web service token requests setting is enabled.
- Ordinary browser logins still require 2FA, and invalid web-service tokens remain subject to Moodle's standard rejection.

## [v1.5.7] - 2026-08-29

### Changed
- RELEASE RECOVERY: Republished the reviewed authoritative source under a new immutable tag because the historical tag contained a different source tree. No functional changes.

# Changelog - auth_simple2fa

