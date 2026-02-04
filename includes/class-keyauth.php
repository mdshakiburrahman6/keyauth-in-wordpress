<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Generate Domain-based HWID (Web equivalent of HWID)
 */
function tk_get_domain_hwid() {
    $domain = parse_url( home_url(), PHP_URL_HOST );
    return hash( 'sha256', strtolower( $domain ) );
}

class TK_KeyAuth_API {

    private $name;
    private $ownerid;
    private $sessionid;

    /**
     * Constructor with HARDCODED credentials
     */
    public function __construct() {

        // 🔐 HARDCODED KEYAUTH CREDENTIALS
        $this->name    = 'PFB';
        $this->ownerid = 'cXXAauF7gO';
    }

    /**
     * Initialize KeyAuth session
     */
    public function init() {

        if ( empty( $this->name ) || strlen( $this->ownerid ) !== 10 ) {
            return new WP_Error(
                'keyauth_invalid_credentials',
                'Invalid KeyAuth App Name or Owner ID'
            );
        }

        $response = $this->request([
            'type'    => 'init',
            'name'    => $this->name,
            'ownerid' => $this->ownerid,
        ]);

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $json = json_decode( $response, true );

        if ( empty( $json['success'] ) || ! $json['success'] ) {
            return new WP_Error(
                'keyauth_init_failed',
                $json['message'] ?? 'KeyAuth init failed'
            );
        }

        $this->sessionid = $json['sessionid'];

        return true;
    }

    /**
     * Username & Password login
     */
    public function user_login( $username, $password ) {

        if ( empty( $this->sessionid ) ) {
            return new WP_Error(
                'keyauth_no_session',
                'KeyAuth session not initialized'
            );
        }

        $response = $this->request([
            'type'      => 'login',
            'username'  => sanitize_text_field( $username ),
            'pass'      => sanitize_text_field( $password ),
            'sessionid' => $this->sessionid,
            'name'      => $this->name,
            'ownerid'   => $this->ownerid,
        ]);

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $json = json_decode( $response, true );

        if ( empty( $json['success'] ) || ! $json['success'] ) {
            return new WP_Error(
                'keyauth_login_failed',
                $json['message'] ?? 'Invalid username or password'
            );
        }

        // 🔁 IMPORTANT: refresh session id after login
        if ( isset( $json['sessionid'] ) ) {
            $this->sessionid = $json['sessionid'];
        }

        return $json['info'] ?? true;
    }

    /**
     * Save user-scoped variable (Domain HWID)
     */
    public function set_user_var( $key, $value ) {

        $this->request([
            'type'      => 'setvar',
            'var'       => $key,
            'data'      => $value,
            'sessionid' => $this->sessionid,
            'name'      => $this->name,
            'ownerid'   => $this->ownerid,
        ]);
    }

    /**
     * Get user-scoped variable
     */
    public function get_user_var( $key ) {

        $response = $this->request([
            'type'      => 'getvar',
            'var'       => $key,
            'sessionid' => $this->sessionid,
            'name'      => $this->name,
            'ownerid'   => $this->ownerid,
        ]);

        if ( is_wp_error( $response ) ) {
            return null;
        }

        $json = json_decode( $response, true );

        if ( empty( $json['success'] ) || ! $json['success'] ) {
            return null;
        }

        // KeyAuth API inconsistency safe handling
        return $json['response'] ?? $json['message'] ?? null;
    }

    /**
     * CURL request handler
     */
    private function request( $data ) {

        $ch = curl_init( 'https://keyauth.win/api/1.2/' );

        curl_setopt_array( $ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $data,
            CURLOPT_USERAGENT      => 'WordPress-KeyAuth',
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_TIMEOUT        => 15,
        ]);

        $response = curl_exec( $ch );

        if ( curl_errno( $ch ) ) {
            curl_close( $ch );
            return new WP_Error(
                'keyauth_curl_error',
                'Connection error with KeyAuth server'
            );
        }

        curl_close( $ch );

        return $response;
    }
}
