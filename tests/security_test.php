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

namespace auth_lmslabs2fa;

/**
 * Tests for the 2FA enforcement rule, single sign-on account matching and secret storage.
 *
 * @package    auth_lmslabs2fa
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \auth_lmslabs2fa\sso_account
 * @covers     \auth_lmslabs2fa\secret_store
 * @covers     ::auth_lmslabs2fa_user_requires_2fa
 */
final class security_test extends \advanced_testcase {
    /**
     * Load the library.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        require_once($CFG->dirroot . '/auth/lmslabs2fa/lib.php');
        $this->resetAfterTest();
        unlock_verifier::$transport = null;
    }

    /**
     * Nothing is enforced until the plugin is enabled.
     */
    public function test_nothing_enforced_until_enabled(): void {
        set_config('auth', 'email');
        $this->assertFalse(auth_lmslabs2fa_user_requires_2fa(get_admin()));
        set_config('auth', 'email,lmslabs2fa');
        $this->assertTrue(auth_lmslabs2fa_user_requires_2fa(get_admin()));
    }

    /**
     * Other roles are enforced only once unlocked, and nothing spends credits automatically.
     */
    public function test_roles_need_unlock(): void {
        set_config('auth', 'email,lmslabs2fa');
        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        set_config('enforce_role_editingteacher', 1, 'auth_lmslabs2fa');
        set_config('siteid', 'site', 'auth_lmslabs2fa');
        set_config('apikey', 'key', 'auth_lmslabs2fa');

        $urls = [];
        unlock_verifier::$transport = function ($method, $url) use (&$urls) {
            $urls[] = $url;
            return [200, '{"unlocked":false,"credits":5000}'];
        };
        $this->assertFalse(auth_lmslabs2fa_user_requires_2fa($teacher));
        $this->assertSame(['https://lms-labs.com/api/plugin-unlock/verify'], $urls);

        unlock_verifier::clear_cache();
        unlock_verifier::$transport = fn() => [200, '{"unlocked":true}'];
        $this->assertTrue(auth_lmslabs2fa_user_requires_2fa($teacher));
    }

    /**
     * SSO refuses unverified addresses, suspended accounts and shared addresses, and creates nothing by default.
     */
    public function test_sso_account_rules(): void {
        set_config('auth', 'email,lmslabs2fa');
        set_config('sso_allow_role_student', 1, 'auth_lmslabs2fa');
        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_and_enrol($course, 'student', ['email' => 'pat@example.com']);

        $this->assertSame((int)$user->id, (int)sso_account::resolve(['email' => 'PAT@example.com', 'email_verified' => true])->id);
        $this->assert_refused('sso_emailnotverified', ['email' => 'pat@example.com']);
        $this->assert_refused('sso_emailnotverified', ['email' => 'pat@example.com', 'email_verified' => false]);
        $this->assert_refused('sso_noaccount', ['email' => 'new@example.com', 'email_verified' => true]);

        $this->getDataGenerator()->create_user(['email' => 'pat@example.com']);
        $this->assert_refused('sso_ambiguous', ['email' => 'pat@example.com', 'email_verified' => true]);

        $this->getDataGenerator()->create_and_enrol($course, 'student', ['email' => 's@example.com', 'suspended' => 1]);
        $this->assert_refused('sso_suspended', ['email' => 's@example.com', 'email_verified' => true]);

        set_config('sso_create_accounts', 1, 'auth_lmslabs2fa');
        $created = sso_account::resolve(['email' => 'new@example.com', 'email_verified' => true]);
        $this->assertSame('lmslabs2fa', $created->auth);
    }

    /**
     * Secrets are stored encrypted and old base64 values are converted.
     */
    public function test_secret_store(): void {
        global $DB;
        $stored = secret_store::encode('JBSWY3DPEHPK3PXP');
        $this->assertTrue(secret_store::is_encrypted($stored));
        $this->assertStringNotContainsString('JBSWY3DPEHPK3PXP', $stored);
        $this->assertSame('JBSWY3DPEHPK3PXP', secret_store::decode($stored));

        $id = $DB->insert_record('auth_lmslabs2fa', (object)[
            'userid' => 2, 'secret' => base64_encode('JBSWY3DPEHPK3PXP'), 'confirmed' => 1, 'timecreated' => time(),
        ]);
        $this->assertSame(1, secret_store::encrypt_legacy_secrets());
        $this->assertSame('JBSWY3DPEHPK3PXP', secret_store::decode($DB->get_field('auth_lmslabs2fa', 'secret', ['id' => $id])));
    }

    /**
     * Asserts that a sign-in is refused with the given error.
     *
     * @param string $errorcode Expected error string.
     * @param array $userinfo Claims.
     */
    private function assert_refused(string $errorcode, array $userinfo): void {
        try {
            sso_account::resolve($userinfo);
            $this->fail('Expected ' . $errorcode);
        } catch (\moodle_exception $e) {
            $this->assertSame($errorcode, $e->errorcode);
        }
    }
}
