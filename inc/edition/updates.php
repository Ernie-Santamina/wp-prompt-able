<?php
namespace CouchCoder\Edition;

const REPO = 'Ernie-Santamina/wp-prompt-able';

// Theme updates from the public GitHub releases (WordPress calls this because of the Update URI in style.css).
add_filter( 'update_themes_github.com', function ( $update, $theme, $stylesheet ) {
	if ( 'couchcoder' !== $stylesheet ) {
		return $update;
	}
	// Own user agent: the WordPress default would send this site's address to GitHub.
	$res = wp_remote_get( 'https://api.github.com/repos/' . REPO . '/releases/latest', array( 'timeout' => 10, 'user-agent' => 'WP-Prompt-Able' ) );
	$tag = 200 === wp_remote_retrieve_response_code( $res ) ? ( json_decode( wp_remote_retrieve_body( $res ), true )['tag_name'] ?? '' ) : '';
	if ( ! is_string( $tag ) || ! preg_match( '/^v\d+(\.\d+){1,3}\z/', $tag ) ) {
		return $update;
	}
	return array(
		'theme'   => $stylesheet,
		'version' => substr( $tag, 1 ),
		'url'     => 'https://github.com/' . REPO,
		'package' => 'https://github.com/' . REPO . "/releases/download/$tag/wp-prompt-able.zip",
	);
}, 10, 3 );
