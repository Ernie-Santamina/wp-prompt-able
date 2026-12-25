<?php
namespace CouchCoder\Abilities;

use function CouchCoder\Log\record;

// Every ability is registered even when AI access is off; gate() decides who may run it.
function gate( string $group, string $cap ) {
	$ai = \CouchCoder\Settings\ai();
	if ( $ai['enabled'] && ! empty( $ai[ $group ] ) && \current_user_can( $cap ) ) {
		return true;
	}
	return new \WP_Error( 'couchcoder_forbidden', \__( 'AI access is not enabled for this action or your account.', 'couchcoder' ), array( 'status' => 403 ) );
}

function valid_block_markup( string $content ): bool {
	if ( '' === trim( $content ) ) {
		return false;
	}
	foreach ( \parse_blocks( $content ) as $block ) {
		if ( null !== $block['blockName'] ) {
			return true;
		}
	}
	return false;
}

function bad_request( string $message ): \WP_Error {
	return new \WP_Error( 'couchcoder_invalid', $message, array( 'status' => 400 ) );
}

function register( string $name, string $label, string $description, bool $readonly, ?array $input_schema, callable $execute, string $group, string $cap ): void {
	$args = array(
		'label'               => $label,
		'description'         => $description,
		'category'            => 'couchcoder',
		'execute_callback'    => $execute,
		'permission_callback' => fn() => gate( $group, $cap ),
		'meta'                => array(
			'show_in_rest' => true,
			'mcp'          => array( 'public' => true ),
			'annotations'  => $readonly ? array( 'readonly' => true ) : array( 'readonly' => false, 'destructive' => true ),
		),
	);
	if ( $input_schema ) {
		$args['input_schema'] = $input_schema;
	}
	\wp_register_ability( 'couchcoder/' . $name, $args );
}

function merge_by_slug( array $base, array $items ): array {
	$out = array_column( $base, null, 'slug' );
	foreach ( $items as $item ) {
		$out[ $item['slug'] ] = array_merge( $out[ $item['slug'] ] ?? array(), $item );
	}
	return array_values( $out );
}

function get_template( string $slug, string $type ) {
	$template = \get_block_template( \get_stylesheet() . '//' . $slug, $type );
	return $template ?: new \WP_Error( 'couchcoder_not_found', \__( 'Template not found.', 'couchcoder' ), array( 'status' => 404 ) );
}

// Saves through the core templates REST controller, which creates the DB copy (with its wp_theme term) on first edit, like the Site Editor.
function save_template( string $slug, string $type, string $content, string $ability ) {
	$base    = 'wp_template' === $type ? 'templates' : 'template-parts';
	$request = new \WP_REST_Request( 'POST', "/wp/v2/$base/" . \get_stylesheet() . '//' . $slug );
	$request->set_body_params( array( 'content' => $content ) );
	$response = \rest_do_request( $request );
	if ( $response->is_error() ) {
		return $response->as_error();
	}
	record( $ability, "$type:$slug" );
	return array( 'ok' => true );
}

const SLUG = array( 'type' => 'string', 'pattern' => '^[a-z0-9_-]+$' );
const TYPE = array( 'type' => 'string', 'enum' => array( 'wp_template', 'wp_template_part' ) );

function token_schema( array $item ): array {
	return array(
		'type'  => 'array',
		'items' => array(
			'type'                 => 'object',
			'required'             => array( 'slug' ),
			'additionalProperties' => false,
			'properties'           => array_merge( array( 'slug' => array( 'type' => 'string', 'pattern' => '^[a-z0-9-]+$' ), 'name' => array( 'type' => 'string', 'maxLength' => 100 ) ), $item ),
		),
	);
}

function forbidden(): \WP_Error {
	return new \WP_Error( 'couchcoder_forbidden', \__( 'You are not allowed to do that.', 'couchcoder' ), array( 'status' => 403 ) );
}

// Only posts and pages are reachable through the content abilities.
function content_post( int $id ) {
	$post = \get_post( $id );
	return $post && in_array( $post->post_type, array( 'post', 'page' ), true ) ? $post : new \WP_Error( 'couchcoder_not_found', \__( 'Content not found.', 'couchcoder' ), array( 'status' => 404 ) );
}

function can_publish( string $type ): bool {
	return \current_user_can( \get_post_type_object( $type )->cap->publish_posts );
}

const CONTENT_TYPE = array( 'type' => 'string', 'enum' => array( 'post', 'page' ) );
const POST_STATUS  = array( 'type' => 'string', 'enum' => array( 'draft', 'publish' ) );

\add_action( 'wp_abilities_api_categories_init', function () {
	\wp_register_ability_category( 'couchcoder', array(
		'label'       => \__( 'CouchCoder', 'couchcoder' ),
		'description' => \__( 'Design and content tools for the CouchCoder theme.', 'couchcoder' ),
	) );
} );

\add_action( 'wp_abilities_api_init', function () {
	register( 'get-design', \__( 'Get design', 'couchcoder' ), \__( 'Returns the site palette, fonts, font sizes, spacing scale and the list of templates and template parts.', 'couchcoder' ), true, null, function () {
		$list = fn( array $templates ) => array_map( fn( $t ) => array( 'slug' => $t->slug, 'type' => $t->type ), $templates );
		return array(
			'palette'      => \wp_get_global_settings( array( 'color', 'palette', 'theme' ) ) ?? array(),
			'fontFamilies' => \wp_get_global_settings( array( 'typography', 'fontFamilies', 'theme' ) ) ?? array(),
			'fontSizes'    => \wp_get_global_settings( array( 'typography', 'fontSizes', 'theme' ) ) ?? array(),
			'spacing'      => \wp_get_global_settings( array( 'spacing', 'spacingSizes', 'theme' ) ) ?? array(),
			'templates'    => array_values( array_merge( $list( \get_block_templates() ), $list( \get_block_templates( array(), 'wp_template_part' ) ) ) ), // some templates are keyed by id; keep a JSON list
			// Classes the AI can add to a block's className (see assets/effects.css).
			'effects'      => array(
				'cc-sticky-header'  => 'Header group: sticks to the top; on scroll gets a background and shows the logo without the site title.',
				'cc-hero'           => 'First section of a page: the sticky header floats transparently over it until the visitor scrolls. Use on dark sections.',
				'cc-intro'          => 'Fades up on page load. Add cc-intro-2, cc-intro-3 or cc-intro-4 for a delay.',
				'cc-reveal'         => 'Fades up when scrolled into view.',
				'cc-reveal-stagger' => 'Fades its children up one after another when scrolled into view.',
				'cc-scroll-zoom'    => 'Tilts and scales into place as the page scrolls.',
			),
		);
	}, 'design', 'edit_theme_options' );

	register( 'set-design-tokens', \__( 'Set design tokens', 'couchcoder' ), \__( 'Adds or changes palette colors, font families or font sizes, matched by slug. Saved as a Global Styles revision.', 'couchcoder' ), false, array(
		'type'                 => 'object',
		'additionalProperties' => false,
		'properties'           => array(
			'palette'      => token_schema( array( 'color' => array( 'type' => 'string', 'pattern' => '^#[0-9a-fA-F]{3,8}$' ) ) ),
			'fontFamilies' => token_schema( array( 'fontFamily' => array( 'type' => 'string', 'pattern' => '^[^<>{};/*\\\\]+$' ) ) ),
			'fontSizes'    => token_schema( array( 'size' => array( 'type' => 'string', 'pattern' => '^[0-9.]+(px|rem|em|%|vw|vh)$' ) ) ),
		),
	), function ( $input ) {
		$post = \WP_Theme_JSON_Resolver::get_user_data_from_wp_global_styles( \wp_get_theme(), true );
		if ( empty( $post['ID'] ) ) {
			return new \WP_Error( 'couchcoder_no_global_styles', \__( 'Could not load Global Styles.', 'couchcoder' ), array( 'status' => 500 ) );
		}
		$data = json_decode( $post['post_content'] ?? '', true );
		$data = array_merge( array( 'version' => \WP_Theme_JSON::LATEST_SCHEMA, 'isGlobalStylesUserThemeJSON' => true ), \is_array( $data ) ? $data : array() );
		$paths = array( 'palette' => array( 'color', 'palette' ), 'fontFamilies' => array( 'typography', 'fontFamilies' ), 'fontSizes' => array( 'typography', 'fontSizes' ) );
		foreach ( $paths as $key => list( $section, $setting ) ) {
			if ( ! empty( $input[ $key ] ) ) {
				$current = \wp_get_global_settings( array( $section, $setting, 'theme' ) ) ?? array();
				$data['settings'][ $section ][ $setting ]['theme'] = merge_by_slug( $current, $input[ $key ] );
			}
		}
		$saved = \wp_update_post( array( 'ID' => $post['ID'], 'post_content' => \wp_slash( \wp_json_encode( $data ) ) ), true );
		if ( \is_wp_error( $saved ) ) {
			return $saved;
		}
		\wp_clean_theme_json_cache();
		record( 'couchcoder/set-design-tokens', 'global-styles' );
		return array( 'ok' => true );
	}, 'design', 'edit_theme_options' );

	$ref = array( 'type' => 'object', 'required' => array( 'slug', 'type' ), 'properties' => array( 'slug' => SLUG, 'type' => TYPE ) );

	register( 'get-template', \__( 'Get template', 'couchcoder' ), \__( 'Returns the block markup of a template or template part.', 'couchcoder' ), true, $ref, function ( $input ) {
		$template = get_template( $input['slug'], $input['type'] );
		return \is_wp_error( $template ) ? $template : array( 'slug' => $template->slug, 'content' => $template->content );
	}, 'design', 'edit_theme_options' );

	register( 'update-template', \__( 'Update template', 'couchcoder' ), \__( 'Replaces the block markup of a template or template part. Content must be valid block markup.', 'couchcoder' ), false, array(
		'type'       => 'object',
		'required'   => array( 'slug', 'type', 'content' ),
		'properties' => array( 'slug' => SLUG, 'type' => TYPE, 'content' => array( 'type' => 'string' ) ),
	), function ( $input ) {
		if ( ! valid_block_markup( $input['content'] ) ) {
			return bad_request( \__( 'Content must be block markup containing at least one block.', 'couchcoder' ) );
		}
		$template = get_template( $input['slug'], $input['type'] );
		return \is_wp_error( $template ) ? $template : save_template( $input['slug'], $input['type'], $input['content'], 'couchcoder/update-template' );
	}, 'design', 'edit_theme_options' );

	register( 'list-patterns', \__( 'List patterns', 'couchcoder' ), \__( 'Lists registered block patterns.', 'couchcoder' ), true, null, function () {
		return array_map( fn( $p ) => array( 'name' => $p['name'], 'title' => $p['title'] ), \WP_Block_Patterns_Registry::get_instance()->get_all_registered() );
	}, 'design', 'edit_theme_options' );

	register( 'insert-pattern', \__( 'Insert pattern', 'couchcoder' ), \__( 'Inserts a registered block pattern at the start or end of a template or template part.', 'couchcoder' ), false, array(
		'type'       => 'object',
		'required'   => array( 'pattern', 'slug', 'type', 'position' ),
		'properties' => array(
			'pattern'  => array( 'type' => 'string' ),
			'slug'     => SLUG,
			'type'     => TYPE,
			'position' => array( 'type' => 'string', 'enum' => array( 'start', 'end' ) ),
		),
	), function ( $input ) {
		if ( ! \WP_Block_Patterns_Registry::get_instance()->is_registered( $input['pattern'] ) ) {
			return bad_request( \__( 'Unknown pattern.', 'couchcoder' ) );
		}
		$template = get_template( $input['slug'], $input['type'] );
		if ( \is_wp_error( $template ) ) {
			return $template;
		}
		$block   = '<!-- wp:pattern ' . \wp_json_encode( array( 'slug' => $input['pattern'] ), JSON_UNESCAPED_SLASHES ) . ' /-->';
		$content = 'start' === $input['position'] ? $block . "\n\n" . $template->content : $template->content . "\n\n" . $block;
		return save_template( $input['slug'], $input['type'], $content, 'couchcoder/insert-pattern' );
	}, 'design', 'edit_theme_options' );

	register( 'list-content', \__( 'List content', 'couchcoder' ), \__( 'Lists posts or pages you can edit.', 'couchcoder' ), true, array(
		'type'       => 'object',
		'required'   => array( 'type' ),
		'properties' => array(
			'type'     => CONTENT_TYPE,
			'search'   => array( 'type' => 'string' ),
			'per_page' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 50 ),
		),
	), function ( $input ) {
		$posts = \get_posts( array(
			'post_type'      => $input['type'],
			'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
			's'              => $input['search'] ?? '',
			'posts_per_page' => $input['per_page'] ?? 20,
			// Without edit_others_posts, page only through the user's own posts so paging can't hide them.
			'author'         => \current_user_can( \get_post_type_object( $input['type'] )->cap->edit_others_posts ) ? '' : \get_current_user_id(),
		) );
		$posts = array_filter( $posts, fn( $p ) => \current_user_can( 'edit_post', $p->ID ) );
		return array_values( array_map( fn( $p ) => array( 'id' => $p->ID, 'title' => $p->post_title, 'status' => $p->post_status, 'link' => \get_permalink( $p ) ), $posts ) );
	}, 'content', 'edit_posts' );

	register( 'get-content', \__( 'Get content', 'couchcoder' ), \__( 'Returns the title, block markup and status of a post or page.', 'couchcoder' ), true, array(
		'type'       => 'object',
		'required'   => array( 'id' ),
		'properties' => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ) ),
	), function ( $input ) {
		$post = content_post( $input['id'] );
		if ( \is_wp_error( $post ) ) {
			return $post;
		}
		if ( ! \current_user_can( 'edit_post', $post->ID ) ) {
			return forbidden();
		}
		return array( 'id' => $post->ID, 'type' => $post->post_type, 'title' => $post->post_title, 'content' => $post->post_content, 'status' => $post->post_status );
	}, 'content', 'edit_posts' );

	register( 'create-content', \__( 'Create content', 'couchcoder' ), \__( 'Creates a post or page, as a draft unless status is publish and you may publish.', 'couchcoder' ), false, array(
		'type'       => 'object',
		'required'   => array( 'type', 'title', 'content' ),
		'properties' => array( 'type' => CONTENT_TYPE, 'title' => array( 'type' => 'string' ), 'content' => array( 'type' => 'string' ), 'status' => POST_STATUS ),
	), function ( $input ) {
		$type = $input['type'];
		if ( ! \current_user_can( \get_post_type_object( $type )->cap->create_posts ) ) {
			return forbidden();
		}
		$status = 'publish' === ( $input['status'] ?? 'draft' ) && can_publish( $type ) ? 'publish' : 'draft';
		$id     = \wp_insert_post( \wp_slash( array( 'post_type' => $type, 'post_title' => $input['title'], 'post_content' => $input['content'], 'post_status' => $status ) ), true );
		if ( \is_wp_error( $id ) ) {
			return $id;
		}
		record( 'couchcoder/create-content', "$type:$id" );
		return array( 'id' => $id );
	}, 'content', 'edit_posts' );

	register( 'update-content', \__( 'Update content', 'couchcoder' ), \__( 'Changes the title, content or status of a post or page. Saved as a revision.', 'couchcoder' ), false, array(
		'type'       => 'object',
		'required'   => array( 'id' ),
		'properties' => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ), 'title' => array( 'type' => 'string' ), 'content' => array( 'type' => 'string' ), 'status' => POST_STATUS ),
	), function ( $input ) {
		$post = content_post( $input['id'] );
		if ( \is_wp_error( $post ) ) {
			return $post;
		}
		if ( ! \current_user_can( 'edit_post', $post->ID ) || ( 'publish' === ( $input['status'] ?? '' ) && ! can_publish( $post->post_type ) ) ) {
			return forbidden();
		}
		$update = array( 'ID' => $post->ID );
		foreach ( array( 'title' => 'post_title', 'content' => 'post_content', 'status' => 'post_status' ) as $key => $field ) {
			if ( isset( $input[ $key ] ) ) {
				$update[ $field ] = $input[ $key ];
			}
		}
		$saved = \wp_update_post( \wp_slash( $update ), true );
		if ( \is_wp_error( $saved ) ) {
			return $saved;
		}
		record( 'couchcoder/update-content', $post->post_type . ':' . $post->ID );
		return array( 'ok' => true );
	}, 'content', 'edit_posts' );

	register( 'upload-media', \__( 'Upload media', 'couchcoder' ), \__( 'Downloads an image from an http(s) URL into the media library.', 'couchcoder' ), false, array(
		'type'       => 'object',
		'required'   => array( 'url' ),
		'properties' => array( 'url' => array( 'type' => 'string' ), 'alt' => array( 'type' => 'string' ) ),
	), function ( $input ) {
		if ( ! in_array( \wp_parse_url( $input['url'], PHP_URL_SCHEME ), array( 'http', 'https' ), true ) ) {
			return bad_request( \__( 'Only http and https URLs are allowed.', 'couchcoder' ) );
		}
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$id = \media_sideload_image( $input['url'], 0, null, 'id' );
		if ( \is_wp_error( $id ) ) {
			return $id;
		}
		if ( ! empty( $input['alt'] ) ) {
			\update_post_meta( $id, '_wp_attachment_image_alt', \sanitize_text_field( $input['alt'] ) );
		}
		record( 'couchcoder/upload-media', "attachment:$id" );
		return array( 'id' => $id, 'url' => \wp_get_attachment_url( $id ) );
	}, 'content', 'upload_files' );

	register( 'get-navigation', \__( 'Get navigation', 'couchcoder' ), \__( 'Lists navigation menus with their block markup.', 'couchcoder' ), true, null, function () {
		return array_map( fn( $p ) => array( 'id' => $p->ID, 'title' => $p->post_title, 'content' => $p->post_content ), \get_posts( array( 'post_type' => 'wp_navigation', 'post_status' => array( 'publish', 'draft' ), 'posts_per_page' => 50 ) ) );
	}, 'content', 'edit_theme_options' );

	register( 'update-navigation', \__( 'Update navigation', 'couchcoder' ), \__( 'Replaces the block markup of a navigation menu. Content must be valid block markup.', 'couchcoder' ), false, array(
		'type'       => 'object',
		'required'   => array( 'id', 'content' ),
		'properties' => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ), 'content' => array( 'type' => 'string' ) ),
	), function ( $input ) {
		if ( ! valid_block_markup( $input['content'] ) ) {
			return bad_request( \__( 'Content must be block markup containing at least one block.', 'couchcoder' ) );
		}
		$post = \get_post( $input['id'] );
		if ( ! $post || 'wp_navigation' !== $post->post_type ) {
			return new \WP_Error( 'couchcoder_not_found', \__( 'Navigation not found.', 'couchcoder' ), array( 'status' => 404 ) );
		}
		if ( ! \current_user_can( 'edit_post', $post->ID ) ) {
			return forbidden();
		}
		$saved = \wp_update_post( \wp_slash( array( 'ID' => $post->ID, 'post_content' => $input['content'] ) ), true );
		if ( \is_wp_error( $saved ) ) {
			return $saved;
		}
		record( 'couchcoder/update-navigation', 'navigation:' . $post->ID );
		return array( 'ok' => true );
	}, 'content', 'edit_theme_options' );
} );
