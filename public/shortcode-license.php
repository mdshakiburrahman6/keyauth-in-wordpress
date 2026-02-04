<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Username / Password login shortcode
 * Usage: [test_keyauth_login]
 */
add_shortcode( 'test_keyauth_login', function () {

    $output = '';

    // Handle form submit
    if ( isset( $_POST['tk_login_submit'] ) ) {

        $username = sanitize_text_field( $_POST['tk_username'] );
        $password = sanitize_text_field( $_POST['tk_password'] );

        if ( empty( $username ) || empty( $password ) ) {
            $output .= '<div style="color:red;">❌ Username and password required.</div>';
        } else {

            $keyauth = new TK_KeyAuth_API();

            // INIT
            $init = $keyauth->init();
            if ( is_wp_error( $init ) ) {
                $output .= '<div style="color:red;">❌ ' . esc_html( $init->get_error_message() ) . '</div>';
            } else {

                // LOGIN
                $login = $keyauth->user_login( $username, $password );

                if ( is_wp_error( $login ) ) {

                    $output .= '<div style="color:red;">❌ ' . esc_html( $login->get_error_message() ) . '</div>';

                } else {

                    // 🔐 DOMAIN HWID LOGIC
                    $current_hwid = tk_get_domain_hwid();
                    $stored_hwid  = $keyauth->get_user_var( 'domain_hwid' );

                    if ( empty( $stored_hwid ) ) {

                        // First login → bind domain
                        $keyauth->set_user_var( 'domain_hwid', $current_hwid );
                        $output .= '<div style="color:green;">✅ Login successful. Domain registered!</div>';

                    } elseif ( $stored_hwid === $current_hwid ) {

                        $output .= '<div style="color:green;">✅ Login successful!</div>';

                    } else {

                        $output .= '<div style="color:red;">❌ This account is already bound to another domain.</div>';
                    }
                }
            }
        }
    }

    // LOGIN FORM (always show)
    $output .= '
        <form method="post" style="max-width:400px;padding:20px;border:1px solid #ddd;">
            <label>Username</label><br>
            <input type="text" name="tk_username" required style="width:100%;padding:8px;margin:8px 0;">

            <label>Password</label><br>
            <input type="password" name="tk_password" required style="width:100%;padding:8px;margin:8px 0;">

            <button type="submit" name="tk_login_submit">Login</button>
        </form>
    ';

    return $output;
});
