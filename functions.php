<?php
// CouchCoder theme bootstrap. Features are added by later tasks.

add_action( 'after_setup_theme', function () {
	register_nav_menus( array( 'primary' => __( 'Primary Menu', 'couchcoder' ) ) );
} );

add_action( 'init', function () {
	register_block_pattern_category( 'couchcoder', array( 'label' => __( 'CouchCoder', 'couchcoder' ) ) );
} );

// Opt-in motion and header effects (classes documented in assets/effects.css).
add_action( 'wp_enqueue_scripts', function () {
	$v = wp_get_theme( 'couchcoder' )->get( 'Version' );
	wp_enqueue_style( 'couchcoder-effects', get_theme_file_uri( 'assets/effects.css' ), array(), $v );
	wp_enqueue_script( 'couchcoder-effects', get_theme_file_uri( 'assets/effects.js' ), array(), $v, array( 'in_footer' => true, 'strategy' => 'defer' ) );
} );

/*
 * Bundled Inter. theme.json lists it for the font pickers, but a site whose Global Styles saved its own
 * font list (the Site Editor or the AI changing a font) no longer sees fonts added by theme updates,
 * so the files are always declared here as well. Same files, so a duplicate rule is harmless.
 */
function couchcoder_inter_css(): string {
	$faces = array(
		'Inter-Latin-Variable.woff2'    => 'U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD',
		'Inter-LatinExt-Variable.woff2' => 'U+0100-02BA, U+02BD-02C5, U+02C7-02CC, U+02CE-02D7, U+02DD-02FF, U+0304, U+0308, U+0329, U+1D00-1DBF, U+1E00-1E9F, U+1EF2-1EFF, U+2020, U+20A0-20AB, U+20AD-20C0, U+2113, U+2C60-2C7F, U+A720-A7FF',
	);
	$css = '';
	foreach ( $faces as $file => $range ) {
		$url  = esc_url_raw( get_theme_file_uri( 'assets/fonts/inter/' . $file ) );
		$css .= "@font-face{font-family:Inter;font-style:normal;font-weight:100 900;font-display:swap;src:url('{$url}') format('woff2');unicode-range:{$range};}";
	}
	return $css;
}
add_action( 'wp_enqueue_scripts', fn() => wp_add_inline_style( 'couchcoder-effects', couchcoder_inter_css() ), 20 );
add_action( 'enqueue_block_assets', function () { // editor canvas
	if ( is_admin() ) {
		wp_register_style( 'couchcoder-inter', false, array(), wp_get_theme( 'couchcoder' )->get( 'Version' ) );
		wp_enqueue_style( 'couchcoder-inter' );
		wp_add_inline_style( 'couchcoder-inter', couchcoder_inter_css() );
	}
} );

require_once __DIR__ . '/inc/banners.php';
require_once __DIR__ . '/inc/settings.php';
require_once __DIR__ . '/inc/activity-log.php';
require_once __DIR__ . '/inc/abilities.php';
require_once __DIR__ . '/inc/mcp.php';

// What differs per edition: Promptable adds the license and design backup, WP-Prompt-Able its GitHub updates.
foreach ( glob( __DIR__ . '/inc/edition/*.php' ) as $file ) {
	require_once $file;
}
