<?php
namespace CouchCoder\Banners;

const FREE_DISMISS_DAYS = 14;
const UPGRADE_URL       = 'https://wordpress.couchcoder.shop/promptable/#pricing';

function ai_access_url(): string {
	return admin_url( 'admin.php?page=couchcoder-ai' );
}

// 'free', or what the paid edition reports: 'invalid' (key but not premium) or '' (premium).
function mode(): string {
	return (string) apply_filters( 'couchcoder_mode', 'free' );
}

add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( 'free' === mode() ) {
		$at = (int) get_user_meta( get_current_user_id(), 'couchcoder_free_banner_dismissed', true );
		if ( $at && time() - $at < FREE_DISMISS_DAYS * DAY_IN_SECONDS ) {
			return;
		}
		$dismiss = wp_nonce_url( admin_url( 'admin-post.php?action=couchcoder_dismiss_free_banner' ), 'couchcoder_dismiss_free_banner' );
		printf(
			'<div class="notice notice-info"><p>%s <a href="%s">%s</a> &middot; <a href="%s">%s</a></p></div>',
			esc_html__( 'AI editing is free. Upgrade to Promptable to add design backup and restore.', 'couchcoder' ),
			esc_url( UPGRADE_URL ),
			esc_html__( 'Upgrade', 'couchcoder' ),
			esc_url( $dismiss ),
			esc_html__( 'Dismiss', 'couchcoder' )
		);
	}
} );

add_action( 'admin_post_couchcoder_dismiss_free_banner', function () {
	check_admin_referer( 'couchcoder_dismiss_free_banner' );
	if ( current_user_can( 'manage_options' ) ) {
		update_user_meta( get_current_user_id(), 'couchcoder_free_banner_dismissed', time() );
	}
	wp_safe_redirect( wp_get_referer() ?: admin_url() );
	exit;
} );

add_action( 'wp_footer', function () {
	if ( '' === mode() ) {
		return;
	}
	echo '<p class="couchcoder-credit" style="text-align:center;font-size:.8em"><a href="https://wordpress.couchcoder.shop">' . esc_html__( 'Theme by CouchCoder', 'couchcoder' ) . '</a></p>';
} );
