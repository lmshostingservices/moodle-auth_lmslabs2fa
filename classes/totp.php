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
 * TOTP (Time-based One-Time Password) helper class for Google Authenticator.
 *
 * This is a pure PHP implementation that doesn't require external dependencies.
 *
 * @package   auth_lmslabs2fa
 * @copyright 2025 LMS Labs
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace auth_lmslabs2fa;

/**
 * Totp.
 *
 * @package    auth_lmslabs2fa
 */
class totp {
    /** @var string Base32chars. */
    private static $base32chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /**
     * Generate a random secret key for TOTP.
     *
     * @param int $length Length of secret (default 16)
     * @return string Base32 encoded secret
     */
    public static function create_secret($length = 16) {
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= self::$base32chars[random_int(0, 31)];
        }
        return $secret;
    }

    /**
     * Verify a TOTP code against a secret.
     *
     * @param string $secret The base32 secret
     * @param string $code The 6-digit code to verify
     * @param int $discrepancy Number of 30-second windows to check before/after (default 1)
     * @return bool True if code is valid
     */
    public static function verify($secret, $code, $discrepancy = 1) {
        $currenttimeslice = floor(time() / 30);

        for ($i = -$discrepancy; $i <= $discrepancy; $i++) {
            $calculatedcode = self::get_code($secret, $currenttimeslice + $i);
            if (self::timing_safe_equals($calculatedcode, $code)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the TOTP code for a given time slice.
     *
     * @param string $secret The base32 secret
     * @param int|null $timeslice The time slice (default: current)
     * @return string 6-digit code
     */
    public static function get_code($secret, $timeslice = null) {
        if ($timeslice === null) {
            $timeslice = floor(time() / 30);
        }

        $secretkey = self::base32_decode($secret);
        $time = pack('N*', 0) . pack('N*', $timeslice);
        $hash = hash_hmac('sha1', $time, $secretkey, true);
        $offset = ord(substr($hash, -1)) & 0x0F;
        $hashpart = substr($hash, $offset, 4);
        $value = unpack('N', $hashpart)[1] & 0x7FFFFFFF;
        $modulo = pow(10, 6);

        return str_pad($value % $modulo, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Build the otpauth:// provisioning URI for TOTP setup.
     *
     * @param string $label  Account label (usually email address).
     * @param string $secret The base32 secret.
     * @param string $issuer Issuer / site name.
     * @return string
     */
    public static function otpauth_url(string $label, string $secret, string $issuer = 'Moodle'): string {
        return 'otpauth://totp/' . rawurlencode($issuer . ':' . $label)
            . '?secret=' . $secret
            . '&issuer=' . rawurlencode($issuer)
            . '&algorithm=SHA1&digits=6&period=30';
    }

    /**
     * Generate a QR code as a PNG data URI using Moodle's bundled endroid/qr-code.
     *
     * Returns null if the library is unavailable (Moodle < 4.1 without tool_mfa).
     * Callers should fall back to the otpauth_url() deep-link + manual key in that case.
     *
     * BUG-2FA-7 FIX: The previous qr() method sent the TOTP secret to the external
     * api.qrserver.com service via a browser <img> request, leaking every user's 2FA
     * secret to a third party. This method generates the QR image entirely on the
     * Moodle server — no external requests are made.
     *
     * @param string $label  Account label (usually email address).
     * @param string $secret The base32 secret.
     * @param string $issuer Issuer / site name.
     * @return string|null PNG data URI (data:image/png;base64,…) or null.
     */
    public static function qr_data_uri(string $label, string $secret, string $issuer = 'Moodle'): ?string {
        $url = self::otpauth_url($label, $secret, $issuer);

        // BUG-2FA-12 FIX: Generate the QR code with the plugin's own encoder.
        // The previous implementation relied on \Endroid\QrCode, which is NOT
        // autoloadable on every Moodle install, so qr_data_uri() returned null and
        // users only ever saw the deep-link button and the manual key — no QR code,
        // despite the page telling them to scan one.
        require_once(__DIR__ . '/qrencoder.php');
        $datauri = qrencoder::data_uri($url, 240);
        if ($datauri !== null) {
            return $datauri;
        }

        // Belt and braces: if the payload were ever too long for the built-in
        // encoder (versions 1-15), fall back to endroid where it is available.
        if (class_exists('\Endroid\QrCode\Builder\Builder')) {
            try {
                $result = \Endroid\QrCode\Builder\Builder::create()
                    ->data($url)
                    ->size(240)
                    ->margin(10)
                    ->build();
                return $result->getDataUri();
            } catch (\Throwable $e) {
                // Fall through to the null return below.
                debugging('auth_lmslabs2fa: QR code generation failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }
        return null; // Caller should display the otpauth_url() link + manual key.
    }

    /**
     * Generate a QR code URL for Google Authenticator.
     *
     * @deprecated Use qr_data_uri() + otpauth_url() instead. This method previously
     *             sent the TOTP secret to an external service (api.qrserver.com) via
     *             a browser <img> request (security: secret leaked to third party).
     *             It now delegates to qr_data_uri() for backward compatibility.
     *
     * @param string $label  Account label.
     * @param string $secret The base32 secret.
     * @param string $issuer Issuer name.
     * @return string Data URI if library available, otherwise empty string.
     */
    public static function qr($label, $secret, $issuer = 'Moodle') {
        return self::qr_data_uri($label, $secret, $issuer) ?? '';
    }

    /**
     * Decode a base32 string to binary.
     *
     * @param string $b32 Base32 encoded string
     * @return string Binary data
     */
    private static function base32_decode($b32) {
        $b32 = strtoupper($b32);
        $l = strlen($b32);
        $n = 0;
        $j = 0;
        $binary = '';

        for ($i = 0; $i < $l; $i++) {
            $n = $n << 5;
            $n = $n + stripos(self::$base32chars, $b32[$i]);
            $j = $j + 5;

            if ($j >= 8) {
                $j = $j - 8;
                $binary .= chr(($n & (0xFF << $j)) >> $j);
            }
        }

        return $binary;
    }

    /**
     * Timing-safe string comparison.
     *
     * @param string $a First string
     * @param string $b Second string
     * @return bool True if equal
     */
    private static function timing_safe_equals($a, $b) {
        if (function_exists('hash_equals')) {
            return hash_equals($a, $b);
        }

        $alen = strlen($a);
        $blen = strlen($b);

        if ($alen !== $blen) {
            return false;
        }

        $result = 0;
        for ($i = 0; $i < $alen; $i++) {
            $result |= ord($a[$i]) ^ ord($b[$i]);
        }

        return $result === 0;
    }
}
