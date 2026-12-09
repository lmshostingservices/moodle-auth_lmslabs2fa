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
 * Plugin unlock verification for LMS Labs plugins.
 *
 * @package    auth_lmslabs2fa
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace auth_lmslabs2fa;

/**
 * Unlock verifier.
 *
 * @package    auth_lmslabs2fa
 */
class unlock_verifier {
    /** @var string Licence id on lms-labs.com, kept from auth_simple2fa so existing unlocks carry over. */
    const PLUGIN_ID = 'simple2fa';
    /** @var int Credits required. */
    const CREDITS_REQUIRED = 1000;
    /** @var string Api url. */
    const API_URL = 'https://lms-labs.com/api/plugin-unlock/verify';
    /** @var string Unlock url. */
    const UNLOCK_URL = 'https://lms-labs.com/api/plugin-unlock';
    /** @var string Cache key. */
    const CACHE_KEY = 'auth_lmslabs2fa_unlocked';
    /** @var int Cache duration. */
    const CACHE_DURATION = 600; // 10 minutes

    /**
     * Is unlocked.
     *
     * @return bool
     */
    public static function is_unlocked(): bool {
        $cache = \cache::make('core', 'config');
        $cached = $cache->get(self::CACHE_KEY);

        if ($cached !== false && is_array($cached)) {
            if (isset($cached['expires']) && $cached['expires'] > time()) {
                return !empty($cached['unlocked']);
            }
        }

        // First check if already unlocked.
        $result = self::verify_with_api();

        // If not unlocked but has valid credentials, try to auto-unlock.
        if (!$result['unlocked'] && $result['has_credentials'] && $result['has_credits']) {
            $autounlockresult = self::auto_unlock();
            if ($autounlockresult) {
                $result['unlocked'] = true;
            }
        }

        $cache->set(self::CACHE_KEY, [
            'unlocked' => $result['unlocked'],
            'expires' => time() + self::CACHE_DURATION,
        ]);

        return $result['unlocked'];
    }

    /**
     * Clear cache.
     */
    public static function clear_cache(): void {
        $cache = \cache::make('core', 'config');
        $cache->delete(self::CACHE_KEY);
    }

    /**
     * Verify with api.
     *
     * @return array
     */
    private static function verify_with_api(): array {
        global $CFG;
        $credentials = self::get_credentials();

        if (empty($credentials['siteid']) || empty($credentials['apikey'])) {
            return ['unlocked' => false, 'has_credentials' => false, 'has_credits' => false];
        }

        require_once($CFG->libdir . '/filelib.php');
        $curl = new \curl();
        $curl->setopt(['CURLOPT_TIMEOUT' => 10, 'CURLOPT_CONNECTTIMEOUT' => 5]);

        $response = $curl->get(self::API_URL, [
            'pluginId' => self::PLUGIN_ID,
            'siteId'   => $credentials['siteid'],
            'apiKey'   => $credentials['apikey'],
        ]);
        $httpcode = (int)($curl->info['http_code'] ?? 0);

        if ($httpcode !== 200 || empty($response)) {
            // SECURITY: Fail-closed - deny access if API unreachable.
            return ['unlocked' => false, 'has_credentials' => true, 'has_credits' => false];
        }

        $data = json_decode($response, true);
        $credits = isset($data['credits']) ? (int)$data['credits'] : 0;

        return [
            'unlocked' => !empty($data['unlocked']),
            'has_credentials' => true,
            // A balance of -1 means unlimited credits.
            'has_credits' => ($credits >= self::CREDITS_REQUIRED) || ($credits === -1),
        ];
    }

    /**
     * Auto-unlock the plugin by calling the unlock API endpoint.
     * This deducts credits and creates an unlock record.
     */
    private static function auto_unlock(): bool {
        global $CFG;
        $credentials = self::get_credentials();

        if (empty($credentials['siteid']) || empty($credentials['apikey'])) {
            return false;
        }

        require_once($CFG->libdir . '/filelib.php');
        $curl = new \curl();
        $curl->setopt([
            'CURLOPT_TIMEOUT'        => 15,
            'CURLOPT_CONNECTTIMEOUT' => 5,
            'CURLOPT_HTTPHEADER'     => ['Content-Type: application/json', 'Accept: application/json'],
        ]);

        $postdata = json_encode([
            'pluginId' => self::PLUGIN_ID,
            'siteId'   => $credentials['siteid'],
            'apiKey'   => $credentials['apikey'],
        ]);

        $response = $curl->post(self::UNLOCK_URL, $postdata);
        $httpcode  = (int)($curl->info['http_code'] ?? 0);

        if ($httpcode === 200 && !empty($response)) {
            $data = json_decode($response, true);
            return !empty($data['success']);
        }

        return false;
    }

    /**
     * Get credentials.
     *
     * @return array
     */
    private static function get_credentials(): array {
        $siteid = '';
        $apikey = '';

        // Priority 1: Central Config (recommended for multi-plugin setups).
        if (class_exists('\\local_aiconfig\\config')) {
            $siteid = \local_aiconfig\config::get_site_id();
            $apikey = \local_aiconfig\config::get_api_key();
        }

        // Priority 2: Plugin settings as fallback.
        if (empty($siteid)) {
            $siteid = get_config('auth_lmslabs2fa', 'siteid');
        }
        if (empty($apikey)) {
            $apikey = get_config('auth_lmslabs2fa', 'apikey');
        }

        return ['siteid' => $siteid ?: '', 'apikey' => $apikey ?: ''];
    }

    /**
     * Show unlock notice.
     */
    public static function show_unlock_notice(): void {
        $message = get_string('unlock_required', 'auth_lmslabs2fa');
        if (empty($message) || $message === '[[unlock_required]]') {
            $message = 'This plugin requires ' . self::CREDITS_REQUIRED . ' AI credits to unlock. ' .
                       'Please visit your LMS Labs dashboard at lms-labs.com to unlock this plugin.';
        }
        \core\notification::warning($message);
    }

    /**
     * Check and notify.
     *
     * @return bool
     */
    public static function check_and_notify(): bool {
        if (self::is_unlocked()) {
            return true;
        }
        self::show_unlock_notice();
        return false;
    }
}
