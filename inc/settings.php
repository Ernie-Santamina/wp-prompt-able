<?php
namespace CouchCoder\Settings;

const AI_KEYS = array( 'enabled', 'design', 'content', 'backup_ack' );

function ai(): array {
	return wp_parse_args( get_option( 'couchcoder_ai', array() ), array_fill_keys( AI_KEYS, false ) );
}

function sanitize_ai( $value ): array {
	$value = is_array( $value ) ? $value : array();
	$out   = array();
	foreach ( AI_KEYS as $k ) {
		$out[ $k ] = ! empty( $value[ $k ] ) && 'false' !== $value[ $k ];
	}
	if ( $out['enabled'] && ! $out['backup_ack'] ) {
		$out['enabled'] = false;
		// Admin-only API (not loaded for REST saves); core may sanitize twice on a first save, so add it once.
		if ( \function_exists( 'add_settings_error' ) && ! \get_settings_errors( 'couchcoder_ai' ) ) {
			\add_settings_error( 'couchcoder_ai', 'ack', \__( 'Tick the backup checkbox to turn on AI access.', 'couchcoder' ) );
		}
	}
	return $out;
}

add_action( 'init', function () {
	register_setting( 'couchcoder_ai', 'couchcoder_ai', array(
		'type'              => 'object',
		'default'           => array_fill_keys( AI_KEYS, false ),
		'sanitize_callback' => __NAMESPACE__ . '\sanitize_ai',
		'show_in_rest'      => array(
			'schema' => array(
				'type'                 => 'object',
				'properties'           => array_fill_keys( AI_KEYS, array( 'type' => 'boolean' ) ),
				'additionalProperties' => false,
			),
		),
	) );
} );

// Top-level theme item in the admin sidebar, right after Appearance.
add_action( 'admin_menu', function () {
	$icon = 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyMCAyMCI+PHBhdGggZmlsbD0iYmxhY2siIGQ9Ik0xMCAxLjVsMS45IDUuMiA1LjIgMS45LTUuMiAxLjlMMTAgMTUuN2wtMS45LTUuMi01LjItMS45IDUuMi0xLjlMMTAgMS41em02IDEwLjVsLjggMi4yIDIuMi44LTIuMi44LS44IDIuMi0uOC0yLjItMi4yLS44IDIuMi0uOC44LTIuMnoiLz48L3N2Zz4='; // sparkle; WordPress recolors it to match the admin scheme
	$name = wp_get_theme( 'couchcoder' )->get( 'Name' ); // Promptable, or WP-Prompt-Able in the free edition
	add_menu_page( $name, $name, 'manage_options', 'couchcoder-ai', __NAMESPACE__ . '\render_page', $icon, 61 );
} );

// The page used to live under Appearance; keep old links and bookmarks working.
add_action( 'admin_init', function () {
	if ( 'themes.php' === ( $GLOBALS['pagenow'] ?? '' ) && 'couchcoder-ai' === ( $_GET['page'] ?? '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		wp_safe_redirect( add_query_arg( array_map( 'sanitize_text_field', wp_unslash( $_GET ) ), admin_url( 'admin.php' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		exit;
	}
} );

function render_page(): void {
	$ai     = ai();
	$url    = rest_url( 'mcp/mcp-adapter-default-server' );
	$config = wp_json_encode( array(
		'mcpServers' => array(
			wp_parse_url( home_url(), PHP_URL_HOST ) => array(
				'command' => 'npx',
				'args'    => array( '-y', '@automattic/mcp-wordpress-remote@latest' ),
				'env'     => array(
					'WP_API_URL'      => $url,
					'WP_API_USERNAME' => wp_get_current_user()->user_login,
					'WP_API_PASSWORD' => '<your application password>',
				),
			),
		),
	), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
	$log    = get_option( 'couchcoder_ai_log', array() );
	?>
	<div class="wrap">
		<h1><?php echo esc_html( wp_get_theme( 'couchcoder' )->get( 'Name' ) ); ?></h1>
		<?php settings_errors(); ?>
		<?php do_action( 'couchcoder_settings_before' ); ?>

		<h2><?php esc_html_e( 'AI Access', 'couchcoder' ); ?></h2>
		<form method="post" action="options.php">
			<?php settings_fields( 'couchcoder_ai' ); ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'AI can change your site design and content. Back up your site before enabling AI Access.', 'couchcoder' ); ?></p></div>
			<?php
			foreach ( array(
				'backup_ack' => __( 'I have backed up my site and understand AI can change it.', 'couchcoder' ),
				'enabled'    => __( 'Enable AI Access (master switch)', 'couchcoder' ),
				'design'     => __( 'Allow AI to edit design', 'couchcoder' ),
				'content'    => __( 'Allow AI to edit content', 'couchcoder' ),
			) as $k => $label ) :
				?>
				<p><label><input type="checkbox" name="couchcoder_ai[<?php echo esc_attr( $k ); ?>]" value="1" <?php checked( $ai[ $k ] ); ?>> <?php echo esc_html( $label ); ?></label></p>
			<?php endforeach; ?>
			<?php submit_button( __( 'Save AI settings', 'couchcoder' ), 'primary', 'submit', false ); ?>
		</form>

		<h3><?php esc_html_e( 'Connect Claude', 'couchcoder' ); ?></h3>
		<p><?php esc_html_e( 'MCP endpoint:', 'couchcoder' ); ?> <code id="couchcoder-mcp-url"><?php echo esc_html( $url ); ?></code>
			<button type="button" class="button" onclick="navigator.clipboard.writeText(document.getElementById('couchcoder-mcp-url').textContent)"><?php esc_html_e( 'Copy', 'couchcoder' ); ?></button></p>
		<ol>
			<li><?php echo esc_html__( 'Go to Users → Profile → Application Passwords and create one named "Claude".', 'couchcoder' ); ?></li>
			<li><?php esc_html_e( 'Add this site to your Claude Desktop config:', 'couchcoder' ); ?><pre><?php echo esc_html( $config ); ?></pre></li>
			<li><?php esc_html_e( 'Restart Claude.', 'couchcoder' ); ?></li>
		</ol>

		<h3><?php esc_html_e( 'Activity log', 'couchcoder' ); ?></h3>
		<?php if ( ! is_array( $log ) || ! $log ) : ?>
			<p><?php esc_html_e( 'No AI changes yet.', 'couchcoder' ); ?></p>
		<?php else : ?>
			<table class="widefat striped">
				<thead><tr><th><?php esc_html_e( 'Time', 'couchcoder' ); ?></th><th><?php esc_html_e( 'User', 'couchcoder' ); ?></th><th><?php esc_html_e( 'Ability', 'couchcoder' ); ?></th><th><?php esc_html_e( 'Target', 'couchcoder' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $log as $e ) : // newest first: push() prepends ?>
					<?php $user = get_userdata( (int) ( $e['user_id'] ?? 0 ) ); ?>
					<tr>
						<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) ( $e['time'] ?? 0 ) ) ); ?></td>
						<td><?php echo esc_html( $user ? $user->display_name : '—' ); ?></td>
						<td><?php echo esc_html( (string) ( $e['ability'] ?? '' ) ); ?></td>
						<td><?php echo esc_html( (string) ( $e['target'] ?? '' ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>

		<?php do_action( 'couchcoder_settings_after' ); ?>
	</div>
	<?php
}
