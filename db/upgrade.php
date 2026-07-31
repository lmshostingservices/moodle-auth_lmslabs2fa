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
 * Upgrade steps for auth_simple2fa.
 *
 * @package   auth_simple2fa
 * @copyright 2025 AI Grader
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Execute auth_simple2fa upgrade from the given old version.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_auth_simple2fa_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    // v1.1.7: Web Service Bypass setting added. No DB schema changes.
    if ($oldversion < 202601160102) {
        upgrade_plugin_savepoint(true, 202601160102, 'auth', 'simple2fa');
    }

    // v1.1.8: VERSION BUMP — clean release. No DB schema changes.
    if ($oldversion < 202603260108) {
        upgrade_plugin_savepoint(true, 202603260108, 'auth', 'simple2fa');
    }

    // v1.1.9: Role-based 2FA enforcement and SSO role access control. No DB schema changes.
    if ($oldversion < 202603262400) {
        upgrade_plugin_savepoint(true, 202603262400, 'auth', 'simple2fa');
    }

    // v1.2.0: BUGFIX — all missing lang strings added for 2FA Role Enforcement and SSO Role Access settings.
    if ($oldversion < 202603270001) {
        upgrade_plugin_savepoint(true, 202603270001, 'auth', 'simple2fa');
    }

    // v1.3.0: RELEASE — correct numeric version to guarantee upgrade over any v1.2.0 installation.
    if ($oldversion < 202603270100) {
        upgrade_plugin_savepoint(true, 202603270100, 'auth', 'simple2fa');
    }

    // v1.3.1: BUGFIX — 5 security/correctness bugs fixed.
    // BUG-2FA-1: login.php used is_siteadmin() — teachers/students bypassed 2FA
    // BUG-2FA-2: auth.php loginpage_hook used is_siteadmin() — enforce_* settings non-functional
    // BUG-2FA-3: lib.php had blanket /admin/ bypass — unverified admins accessed all admin pages
    // BUG-SSO-1: callback.php completed login BEFORE SSO access check
    // BUG-SSO-2: settings.php missing SSO config section heading — SSO appeared non-existent
    if ($oldversion < 202603280101) {
        upgrade_plugin_savepoint(true, 202603280101, 'auth', 'simple2fa');
    }

    // v1.3.2: SECURITY BUGFIX — 5 critical/high/medium security bugs fixed.
    // BUG-2FA-7: totp::qr() sent TOTP secret to external api.qrserver.com service via browser
    //            <img> request — every user's 2FA secret was leaked to a third party.
    //            Fixed: use Moodle's bundled endroid/qr-code (Moodle 4.1+) for local QR
    //            generation; fall back to otpauth:// deep-link + manual key on older Moodle.
    // BUG-SSO-3: New SSO-provisioned users always denied because auth_simple2fa_user_sso_allowed()
    //            requires role assignments that brand-new accounts don't have yet.
    //            Fixed: skip role check for newly created users in callback.php.
    // BUG-2FA-8: No TOTP replay protection — a code remained usable for up to 90 s.
    //            Fixed: store lastcode + lastcodetime after successful verification; reject
    //            the same code if re-submitted within ±1 timeslice.
    // BUG-2FA-9: No brute-force lockout — unlimited TOTP attempts possible.
    //            Fixed: lock account for 15 minutes after 10 consecutive failures.
    // BUG-2FA-10: wantsurl lost through 2FA redirect — user always landed on /my.
    //             Fixed: store qualified_me() in $SESSION->simple2fa_wantsurl before
    //             redirecting; verify.php uses it for the "Continue" button.
    // DB: 4 new columns added to {auth_simple2fa}.
    if ($oldversion < 202603310101) {
        $table = new xmldb_table('auth_simple2fa');

        // lastcode — last verified TOTP code (replay attack prevention).
        // Nullable (no default) — XMLDB forbids '' (empty string) as DEFAULT for CHAR NOT NULL.
        // NULL means no code has ever been verified (safe: replay check guards are strlen-guarded).
        $field = new xmldb_field('lastcode', XMLDB_TYPE_CHAR, '6', null, null, null, null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // lastcodetime — timeslice when lastcode was verified.
        $field = new xmldb_field('lastcodetime', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // failedattempts — consecutive failed TOTP attempts.
        $field = new xmldb_field('failedattempts', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // lockuntil — unix timestamp until which 2FA login is locked (0 = unlocked).
        $field = new xmldb_field('lockuntil', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 202603310101, 'auth', 'simple2fa');
    }

    // v1.3.3: DB UPGRADE FIX — two bugs in the v1.3.2 upgrade block.
    //   BUG-DB-1: global $DB / $dbman = $DB->get_manager() were missing from
    //     xmldb_auth_simple2fa_upgrade(). Every call to $dbman->field_exists() crashed
    //     with "Call to a member function field_exists() on null", causing the entire
    //     upgrade to fail with a fatal exception and leaving all 4 new columns uninstalled.
    //   BUG-DB-2: lastcode xmldb_field was defined as CHAR NOT NULL with DEFAULT ''.
    //     XMLDB forbids empty-string defaults on CHAR NOT NULL columns (fires a debugging()
    //     warning and auto-removes the default, resulting in a schema mismatch).
    //     Fixed: lastcode is now nullable (NOTNULL=false, no default). The replay-attack
    //     guard in login.php already handles NULL safely (strlen guard short-circuits).
    //   install.xml updated to match (NOTNULL="false", DEFAULT removed from lastcode).
    //   No new DB columns. The 4 columns from v1.3.2 are added above if still missing.
    if ($oldversion < 202603310102) {
        upgrade_plugin_savepoint(true, 202603310102, 'auth', 'simple2fa');
    }

    // v1.4.0: Dynamic role enforcement — no DB schema changes.
    // Role settings are now stored as enforce_role_{shortname} / sso_allow_role_{shortname}
    // config entries created automatically by admin_setting_configcheckbox on first save.
    // Legacy enforce_teachers, enforce_students, sso_allow_teachers, sso_allow_students
    // settings remain in mdl_config_plugins and are still honoured for backward compat.
    if ($oldversion < 2026040300100) {
        upgrade_plugin_savepoint(true, 2026040300100, 'auth', 'simple2fa');
    }

    // v1.4.1: Unlock cache reduced 1 h → 10 min; credentials saved in plugin settings
    // now auto-clear the unlock cache via set_updatedcallback so newly-unlocked
    // plugins are recognised on next page load without a manual cache purge.
    // No DB schema changes.
    if ($oldversion < 2026040300101) {
        upgrade_plugin_savepoint(true, 2026040300101, 'auth', 'simple2fa');
    }

    // v1.5.0: Full audit pass — all 13 PHP files lint-clean, all savepoints verified
    // strictly ascending, install.xml confirmed matching DB schema (9 fields, 2 keys),
    // all lang strings verified present for every get_string() call across plugin.
    // No DB schema changes.
    if ($oldversion < 2026040400001) {
        upgrade_plugin_savepoint(true, 2026040400001, 'auth', 'simple2fa');
    }

    // v1.5.1: FIX — unlock_verifier.php switched from raw PHP curl_init() to Moodle's \curl
    // class (require_once $CFG->libdir/filelib.php). Raw curl_init() bypassed Moodle's SSL
    // cert bundle, causing silent API call failures on Moodle hosting environments.
    // Moodle \curl uses the correct CA bundle and respects proxy settings.
    // No DB schema changes. version.php → 2026041000151.
    if ($oldversion < 2026041000151) {
        upgrade_plugin_savepoint(true, 2026041000151, 'auth', 'simple2fa');
    }

    if ($oldversion < 2026072300202) {
        // FIX-API-DOMAIN: Updated all API endpoint URLs from lms-labs.com to lms-labs.com.
        // lms-labs.com has no DNS resolution from Moodle server side; lms-labs.com is the
        // correct working domain. All ajax.php, api_client, unlock_verifier, lib.php calls updated.
        if (function_exists('opcache_invalidate')) {
            $_pluginDir = realpath(__DIR__ . '/..');
            foreach (['version.php', 'db/upgrade.php'] as $_f) {
                $_full = $_pluginDir . '/' . $_f;
                if (file_exists($_full)) {
                    opcache_invalidate($_full, true);
                }
            }
        } elseif (function_exists('opcache_reset')) {
            opcache_reset();
        }
        upgrade_plugin_savepoint(true, 2026072300202, 'auth', 'simple2fa');
    }

    if ($oldversion < 2026072300203) {
        // FIX-API-DOMAIN: Reverted API endpoint to lms-labs.com (correct domain).
        // essaygraderai.app was the original single-plugin domain; lms-labs.com is correct.
        if (function_exists('opcache_invalidate')) {
            $_pluginDir = realpath(__DIR__ . '/..');
            foreach (['version.php', 'db/upgrade.php'] as $_f) {
                $_full = $_pluginDir . '/' . $_f;
                if (file_exists($_full)) { opcache_invalidate($_full, true); }
            }
        } elseif (function_exists('opcache_reset')) { opcache_reset(); }
        upgrade_plugin_savepoint(true, 2026072300203, 'auth', 'simple2fa');
    }

    if ($oldversion < 2026072300204) {
        // Domain update: lms-labs.com → lms-labs.com
        if (function_exists('opcache_invalidate')) {
            $_pluginDir = realpath(__DIR__ . '/..');
            foreach (['version.php', 'lib.php', 'db/upgrade.php'] as $_f) {
                $_full = $_pluginDir . '/' . $_f;
                if (file_exists($_full)) { opcache_invalidate($_full, true); }
            }
        } elseif (function_exists('opcache_reset')) { opcache_reset(); }
        upgrade_plugin_savepoint(true, 2026072300204, 'auth', 'simple2fa');
    }

    return true;
}