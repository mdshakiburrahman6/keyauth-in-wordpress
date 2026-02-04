<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Admin Menu
 */
add_action( 'admin_menu', function () {
    add_menu_page(
        'Test KeyAuth',
        'Test KeyAuth',
        'manage_options',
        'test-keyauth',
        'tk_keyauth_dashboard',
        'dashicons-shield-alt'
    );
});

function tk_keyauth_dashboard() {

    /* ===============================
     * UI STYLES (Admin only)
     * =============================== */
    echo '
    <style>
        .tk-card {
            background:#fff;
            border:1px solid #e1e5ea;
            border-radius:10px;
            padding:24px;
            max-width:820px;
        }
        .tk-row {
            display:flex;
            justify-content:space-between;
            align-items:center;
            margin-bottom:16px;
        }
        .tk-badge {
            padding:6px 14px;
            border-radius:20px;
            font-size:13px;
            font-weight:600;
        }
        .tk-active {
            background:#e7f7ef;
            color:#0a7a3d;
        }
        .tk-inactive {
            background:#fdecec;
            color:#a60000;
        }
        .tk-user-box {
            background:#f6f7f9;
            padding:14px 18px;
            border-radius:8px;
            margin-bottom:18px;
            font-size:14px;
        }
        .tk-actions form {
            display:inline-block;
            margin-right:10px;
        }
        .tk-actions .button {
            min-width:140px;
        }
    </style>
    ';

    /* ===============================
     * HANDLE LOGOUT
     * =============================== */
    if ( isset( $_POST['tk_logout'] ) ) {
        delete_transient( 'tk_keyauth_logged_user' );
        echo '<div class="notice notice-success"><p>✅ Logged out successfully.</p></div>';
    }

    /* ===============================
     * HANDLE DOMAIN RESET
     * =============================== */
    if ( isset( $_POST['tk_domain_reset'] ) ) {
        $keyauth = new TK_KeyAuth_API();
        $init = $keyauth->init();

        if ( ! is_wp_error( $init ) ) {
            $keyauth->set_user_var( 'domain_hwid', '' );
            delete_transient( 'tk_keyauth_logged_user' );
            echo '<div class="notice notice-success"><p>🔁 Domain binding reset successfully.</p></div>';
        }
    }

    /* ===============================
     * HANDLE LOGIN
     * =============================== */
    $message = '';

    if ( isset( $_POST['tk_admin_login'] ) ) {

        $username = sanitize_text_field( $_POST['tk_username'] );
        $password = sanitize_text_field( $_POST['tk_password'] );

        $keyauth = new TK_KeyAuth_API();
        $init    = $keyauth->init();

        if ( is_wp_error( $init ) ) {

            $message = '<div class="notice notice-error"><p>' . esc_html( $init->get_error_message() ) . '</p></div>';

        } else {

            $login = $keyauth->user_login( $username, $password );

            if ( is_wp_error( $login ) ) {

                $message = '<div class="notice notice-error"><p>' . esc_html( $login->get_error_message() ) . '</p></div>';

            } else {

                set_transient(
                    'tk_keyauth_logged_user',
                    [
                        'username' => $username,
                        'time'     => current_time( 'mysql' ),
                    ],
                    12 * HOUR_IN_SECONDS
                );

                $current_hwid = tk_get_domain_hwid();
                $stored_hwid  = $keyauth->get_user_var( 'domain_hwid' );

                if ( empty( $stored_hwid ) ) {

                    $keyauth->set_user_var( 'domain_hwid', $current_hwid );
                    $message = '<div class="notice notice-success"><p>✅ Login successful. Domain registered!</p></div>';

                } elseif ( $stored_hwid === $current_hwid ) {

                    $message = '<div class="notice notice-success"><p>✅ Login successful. Domain verified.</p></div>';

                } else {

                    delete_transient( 'tk_keyauth_logged_user' );
                    $message = '<div class="notice notice-error"><p>❌ This account is already bound to another domain.</p></div>';
                }
            }
        }
    }

    /* ===============================
     * STATE
     * =============================== */
    $logged_user  = get_transient( 'tk_keyauth_logged_user' );
    $is_logged_in = (bool) $logged_user;
    $domain       = parse_url( home_url(), PHP_URL_HOST );
    ?>

    <div class="wrap">
        <h1>KeyAuth – Dashboard</h1>

        <?php echo $message; ?>

        <div class="tk-card">

            <!-- HEADER -->
            <div class="tk-row">
                <h2 style="margin:0;">🔐 License Overview</h2>
                <span class="tk-badge <?php echo $is_logged_in ? 'tk-active' : 'tk-inactive'; ?>">
                    <?php echo $is_logged_in ? 'Active' : 'Inactive'; ?>
                </span>
            </div>

            <!-- USER INFO -->
            <?php if ( $logged_user ) : ?>
                <div class="tk-user-box">
                    <strong>User:</strong> <?php echo esc_html( $logged_user['username'] ); ?><br>
                    <strong>Login Time:</strong> <?php echo esc_html( $logged_user['time'] ); ?><br>
                    <strong>Domain:</strong> <?php echo esc_html( $domain ); ?>
                </div>
            <?php endif; ?>

            <!-- LOGIN / ACTIONS -->
            <?php if ( ! $is_logged_in ) : ?>

                <form method="post">
                    <table class="form-table">
                        <tr>
                            <th>Username</th>
                            <td><input type="text" name="tk_username" class="regular-text" required></td>
                        </tr>
                        <tr>
                            <th>Password</th>
                            <td><input type="password" name="tk_password" class="regular-text" required></td>
                        </tr>
                    </table>
                    <p>
                        <button type="submit" name="tk_admin_login" class="button button-primary">
                            Login & Verify
                        </button>
                    </p>
                </form>

            <?php else : ?>

                <div class="tk-actions">
                    <form method="post">
                        <button type="submit" name="tk_logout" class="button">
                            🔓 Logout
                        </button>
                    </form>

                    <form method="post">
                        <button type="submit" name="tk_domain_reset" class="button button-secondary">
                            🔁 Reset Domain
                        </button>
                    </form>
                </div>

            <?php endif; ?>

        </div>
    </div>

    <?php
}
