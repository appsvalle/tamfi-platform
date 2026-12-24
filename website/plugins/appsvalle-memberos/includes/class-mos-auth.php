<?php
// SPDX-License-Identifier: GPL-2.0-or-later
/**
 * Auth — login and member-side register forms.
 *
 * Shortcodes:
 *   [memberos_login]      — login form
 *   [memberos_lostpass]   — lost password form
 *
 * @package AppsValleMemberOS
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class MOS_Auth {

    public function __construct() {
        add_shortcode( 'memberos_login',    array( $this, 'login_form' ) );
        add_shortcode( 'memberos_lostpass', array( $this, 'lostpass_form' ) );
    }

    public function register_hooks() {
        add_action( 'wp_login',     array( $this, 'on_login' ), 10, 2 );
        add_filter( 'login_redirect', array( $this, 'login_redirect' ), 10, 3 );
    }

    public function login_form( $atts = array() ) {
        if ( is_user_logged_in() ) {
            $url = MOS_Pages::url( 'dashboard' );
            return '<div class="mos-card mos-card-padded"><p>' .
                sprintf( esc_html__( 'You are signed in. Go to %s.', MEMBEROS_TEXTDOMAIN ),
                    '<a href="' . esc_url( $url ) . '">' . esc_html__( 'your dashboard', MEMBEROS_TEXTDOMAIN ) . '</a>'
                ) .
                '</p></div>';
        }
        ob_start();
        ?>
        <div class="mos-auth">
          <h2 class="mos-auth__title"><?php esc_html_e( 'Member sign in', MEMBEROS_TEXTDOMAIN ); ?></h2>
          <p class="mos-auth__lede"><?php
            printf(
                esc_html__( 'Sign in to access your %s account.', MEMBEROS_TEXTDOMAIN ),
                esc_html( MOS_Helpers::setting( 'org_name', get_bloginfo( 'name' ) ) )
            );
          ?></p>
          <?php
          wp_login_form( array(
              'redirect'       => MOS_Pages::url( 'dashboard' ),
              'label_username' => __( 'Email or username', MEMBEROS_TEXTDOMAIN ),
              'label_password' => __( 'Password', MEMBEROS_TEXTDOMAIN ),
              'label_log_in'   => __( 'Sign in →', MEMBEROS_TEXTDOMAIN ),
              'remember'       => true,
              'value_remember' => true,
          ) );
          ?>
          <div class="mos-auth__links">
            <a href="<?php echo esc_url( wp_lostpassword_url( MOS_Pages::url( 'dashboard' ) ) ); ?>"><?php esc_html_e( 'Forgot password?', MEMBEROS_TEXTDOMAIN ); ?></a>
            <span>·</span>
            <a href="<?php echo esc_url( MOS_Pages::url( 'apply' ) ); ?>"><?php esc_html_e( 'Apply for membership →', MEMBEROS_TEXTDOMAIN ); ?></a>
          </div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function lostpass_form() {
        return wp_lostpassword_url();
    }

    public function login_redirect( $redirect_to, $requested_redirect_to, $user ) {
        if ( $user && ! is_wp_error( $user ) ) {
            if ( in_array( 'mos_institution_lead', (array) $user->roles, true ) || in_array( 'mos_institution_staff', (array) $user->roles, true ) ) {
                return MOS_Pages::url( 'dashboard' );
            }
        }
        return $redirect_to;
    }

    public function on_login( $login, $user ) {
        $inst = MOS_Helpers::user_institution( $user->ID );
        MOS_Audit::log( 'login', $inst ? $inst->ID : null, '', $user->ID );
    }
}
