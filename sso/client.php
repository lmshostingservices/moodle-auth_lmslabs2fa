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
 * SSO OAuth2/OIDC client for LMS Labs Two-Factor Login.
 *
 * @package   auth_lmslabs2fa
 * @copyright 2025 LMS Labs
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/filelib.php');

/**
 * Simple OAuth2/OIDC client for SSO authentication.
 */
class lmslabs2fa_sso_client {
    /**
     * Exchange authorization code for access token.
     *
     * @param string $code The authorization code from the callback
     * @return array Token response including access_token
     */
    public function exchange($code) {
        $curl = new curl();

        $params = [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => (new moodle_url('/auth/lmslabs2fa/sso/callback.php'))->out(false),
            'client_id' => get_config('auth_lmslabs2fa', 'clientid'),
            'client_secret' => get_config('auth_lmslabs2fa', 'clientsecret'),
        ];

        $tokenurl = get_config('auth_lmslabs2fa', 'tokenurl');
        $response = $curl->post($tokenurl, $params);

        return json_decode($response, true) ?: [];
    }

    /**
     * Get user info from the identity provider.
     *
     * @param string $token The access token
     * @return array User info including email, name, etc.
     */
    public function userinfo($token) {
        $curl = new curl();
        $curl->setHeader(['Authorization: Bearer ' . $token]);

        $userinfourl = get_config('auth_lmslabs2fa', 'userinfourl');
        $response = $curl->get($userinfourl);

        return json_decode($response, true) ?: [];
    }
}
