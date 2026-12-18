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
 * OAuth2 / OpenID Connect client for single sign-on.
 *
 * @package   auth_lmslabs2fa
 * @copyright 2025 LMS Labs
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sso_client {
    /** @var callable|null Test seam: fn(string $method, string $url, array $params, array $headers): string. */
    public static $transport = null;

    /**
     * Exchange the authorization code for tokens.
     *
     * @param string $code The authorization code from the callback.
     * @return array Token response including access_token.
     */
    public function exchange(string $code): array {
        $params = [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => self::redirect_uri(),
            'client_id' => get_config('auth_lmslabs2fa', 'clientid'),
            'client_secret' => get_config('auth_lmslabs2fa', 'clientsecret'),
        ];
        $response = $this->request('POST', (string)get_config('auth_lmslabs2fa', 'tokenurl'), $params, []);
        return json_decode($response, true) ?: [];
    }

    /**
     * Get the signed-in person's details from the identity provider.
     *
     * @param string $token The access token.
     * @return array User info including email and email_verified.
     */
    public function userinfo(string $token): array {
        $response = $this->request(
            'GET',
            (string)get_config('auth_lmslabs2fa', 'userinfourl'),
            [],
            ['Authorization: Bearer ' . $token]
        );
        return json_decode($response, true) ?: [];
    }

    /**
     * The redirect URI registered with the identity provider.
     *
     * @return string
     */
    public static function redirect_uri(): string {
        return (new \moodle_url('/auth/lmslabs2fa/sso/callback.php'))->out(false);
    }

    /**
     * Sends a request to the identity provider.
     *
     * @param string $method GET or POST.
     * @param string $url Endpoint.
     * @param array $params Form parameters (POST only).
     * @param array $headers Extra headers.
     * @return string Response body.
     */
    protected function request(string $method, string $url, array $params, array $headers): string {
        global $CFG;
        if (self::$transport) {
            return (string)(self::$transport)($method, $url, $params, $headers);
        }
        require_once($CFG->libdir . '/filelib.php');
        $curl = new \curl();
        if ($headers) {
            $curl->setHeader($headers);
        }
        $options = ['CURLOPT_TIMEOUT' => 15, 'CURLOPT_CONNECTTIMEOUT' => 5];
        $response = $method === 'POST' ? $curl->post($url, $params, $options) : $curl->get($url, [], $options);
        return (string)$response;
    }
}
