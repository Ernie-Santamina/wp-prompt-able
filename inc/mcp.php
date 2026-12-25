<?php
namespace CouchCoder\Mcp;

// Boots the bundled MCP Adapter (or the plugin copy, if a site has it active) only on sites with
// AI Access on, so AI-off sites expose no MCP route. Plugin::instance() defines WP_MCP_VERSION,
// so the adapter doesn't log its "bundled dependency" notice; it creates the default server at
// /wp-json/mcp/mcp-adapter-default-server. Runs on after_setup_theme: options are readable and the
// adapter's own hooks (wp_abilities_api_init, rest_api_init) have not fired yet.
\add_action( 'after_setup_theme', function () {
	if ( ! \CouchCoder\Settings\ai()['enabled'] ) {
		return;
	}
	// If another copy (e.g. the MCP Adapter plugin) is loaded, use it; without a Plugin class it booted itself.
	if ( ! \class_exists( \WP\MCP\Core\McpAdapter::class ) ) {
		$autoload = \dirname( __DIR__ ) . '/vendor/autoload.php';
		if ( \file_exists( $autoload ) ) {
			include_once $autoload; // include, not require: a missing or broken vendor/ must never fatal the site
		}
	}
	if ( \class_exists( \WP\MCP\Plugin::class ) ) {
		\WP\MCP\Plugin::instance();
	}
} );

// Our abilities need adapter 0.7+; warn when an older foreign copy is the one loaded.
\add_action( 'admin_notices', function () {
	if ( 'couchcoder-ai' !== ( $GLOBALS['plugin_page'] ?? '' ) || ! \current_user_can( 'manage_options' ) ) {
		return;
	}
	$const = \WP\MCP\Core\McpAdapter::class . '::VERSION';
	if ( \class_exists( \WP\MCP\Core\McpAdapter::class, false ) && \defined( $const ) && version_compare( \constant( $const ), '0.7', '<' ) ) {
		echo '<div class="notice notice-warning"><p>' . \esc_html__( 'An older MCP Adapter plugin (before 0.7) is active and replaces the one bundled with CouchCoder. Update or deactivate it so AI Access works.', 'couchcoder' ) . '</p></div>';
	}
} );
