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
 * Stores authenticator (TOTP) secrets encrypted with Moodle's encryption API.
 *
 * Secrets are encrypted with \core\encryption, whose key lives in the site's data
 * directory, so a copy of the database or of a database backup alone cannot be used
 * to produce codes. Versions before 2.1.0 stored the secret only base64 encoded;
 * such values are still read and are encrypted again on the next upgrade.
 *
 * @package    auth_lmslabs2fa
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class secret_store {
    /**
     * Encrypts a base32 secret for storage.
     *
     * @param string $secret Base32 TOTP secret.
     * @return string Value for the secret column.
     */
    public static function encode(string $secret): string {
        return \core\encryption::encrypt($secret);
    }

    /**
     * Reads a stored secret.
     *
     * @param string $stored Value of the secret column.
     * @return string|null Base32 secret, or null when it cannot be decrypted (for example
     *                     the database was moved to a server without this site's key).
     */
    public static function decode(string $stored): ?string {
        if (self::is_encrypted($stored)) {
            try {
                return \core\encryption::decrypt($stored);
            } catch (\moodle_exception $e) {
                return null;
            }
        }
        // Stored by a version before 2.1.0: base64 of the base32 secret.
        $legacy = base64_decode($stored, true);
        return ($legacy !== false && preg_match('/^[A-Z2-7]+$/', $legacy)) ? $legacy : null;
    }

    /**
     * Whether a stored value is already encrypted.
     *
     * Encrypted values start with the method name and a colon (for example "sodium:"),
     * which base64 text never contains.
     *
     * @param string $stored Value of the secret column.
     * @return bool
     */
    public static function is_encrypted(string $stored): bool {
        return strpos($stored, ':') !== false;
    }

    /**
     * Encrypts every secret still stored the old way. Used by install and upgrade.
     *
     * @return int Number of secrets encrypted.
     */
    public static function encrypt_legacy_secrets(): int {
        global $DB;
        $count = 0;
        $records = $DB->get_recordset('auth_lmslabs2fa', null, '', 'id, secret');
        foreach ($records as $record) {
            if (self::is_encrypted((string)$record->secret)) {
                continue;
            }
            $secret = self::decode((string)$record->secret);
            if ($secret === null) {
                continue;
            }
            $DB->set_field('auth_lmslabs2fa', 'secret', self::encode($secret), ['id' => $record->id]);
            $count++;
        }
        $records->close();
        return $count;
    }
}
