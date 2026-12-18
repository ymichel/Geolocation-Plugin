<?php
/**
 * Block
 *
 * The block "Geolocation Map" shows the overview map without typing a shortcode,
 * the block "Post Location" shows the location of a post wherever it is placed.
 *
 * @category Components
 * @package geolocation
 * @author Yann Michel <yann@michelpunkt.de>
 * @license GPLv2+
 */

/**
 * Register the blocks "Geolocation Map" and "Post Location" and their editor script.
 *
 * @return void
 */
function geolocation_register_block(): void {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}
	wp_register_script(
		'geolocation_block',
		plugins_url( 'js/geolocation-block.js', __FILE__ ),
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-data', 'wp-core-data', 'wp-html-entities' ),
		GEOLOCATION__VERSION,
		true
	);
	wp_add_inline_script( 'geolocation_block', 'var geolocationBlock = ' . wp_json_encode( geolocation_get_block_data() ) . ';', 'before' );
	register_block_type(
		'geolocation/map',
		array(
			'api_version'     => 3,
			'title'           => geolocation_block_text( __( 'Geolocation Map', 'geolocation' ) ),
			'description'     => geolocation_block_text( __( 'Shows the locations of your posts on a map.', 'geolocation' ) ),
			'category'        => 'widgets',
			'icon'            => 'location-alt',
			'keywords'        => array( 'map', 'location', 'route' ),
			'attributes'      => array(
				'categories' => array(
					'type'    => 'array',
					'items'   => array( 'type' => 'integer' ),
					'default' => array(),
				),
				'tags'       => array(
					'type'    => 'array',
					'items'   => array( 'type' => 'integer' ),
					'default' => array(),
				),
				// The posts by their publication date, see geolocation_get_period().
				'period'     => array(
					'type'    => 'string',
					'enum'    => array( '', 'fixed', 'this_year', 'last_year', 'last_days' ),
					'default' => '',
				),
				'dateFrom'   => array(
					'type'    => 'string',
					'default' => '',
				),
				'dateTo'     => array(
					'type'    => 'string',
					'default' => '',
				),
				'days'       => array(
					'type'    => 'integer',
					'default' => GEOLOCATION__PERIOD_DAYS,
				),
				'width'      => array(
					'type'    => 'string',
					'default' => '',
				),
				'height'     => array(
					'type'    => 'integer',
					'default' => 0,
				),
				'zoom'       => array(
					'type'    => 'integer',
					'default' => 0,
				),
				'route'      => array(
					'type'    => 'boolean',
					'default' => false,
				),
			),
			'supports'        => array(
				'html'  => false,
				'align' => array( 'wide', 'full' ),
			),
			'editor_script'   => 'geolocation_block',
			'render_callback' => 'geolocation_render_block',
		)
	);
	register_block_type(
		'geolocation/location',
		array(
			'api_version'     => 3,
			'title'           => geolocation_block_text( __( 'Post Location', 'geolocation' ) ),
			'description'     => geolocation_block_text( __( 'Shows the location of the post.', 'geolocation' ) ),
			'category'        => 'widgets',
			'icon'            => 'location',
			'keywords'        => array( 'geolocation', 'map', 'track' ),
			'attributes'      => array(
				'display'  => array(
					'type'    => 'string',
					'enum'    => array( '', 'plain', 'link', 'map' ),
					'default' => '',
				),
				'width'    => array(
					'type'    => 'integer',
					'default' => 0,
				),
				'height'   => array(
					'type'    => 'integer',
					'default' => 0,
				),
				// The details of the track: empty for the plugin settings, or "show" / "hide".
				'figures'  => array(
					'type'    => 'string',
					'enum'    => array( '', 'show', 'hide' ),
					'default' => '',
				),
				'profile'  => array(
					'type'    => 'string',
					'enum'    => array( '', 'show', 'hide' ),
					'default' => '',
				),
				// The link to the external map: empty for the plugin setting, or "show" / "hide".
				'link'     => array(
					'type'    => 'string',
					'enum'    => array( '', 'show', 'hide' ),
					'default' => '',
				),
				// The line with the location: empty for the plugin setting, see geolocation_location_line().
				'line'     => array(
					'type'    => 'string',
					'enum'    => array( '', 'default', 'custom', 'address', 'none' ),
					'default' => '',
				),
				'lineText' => array(
					'type'    => 'string',
					'default' => '',
				),
			),
			'supports'        => array(
				'html' => false,
			),
			// Inside a query loop the block shows the location of each post.
			'uses_context'    => array( 'postId' ),
			'editor_script'   => 'geolocation_block',
			'render_callback' => 'geolocation_render_location_block',
		)
	);
}

/**
 * Prepare a translated text for the block editor, which shows texts as they are.
 *
 * Some translations of this plugin use HTML entities for special characters.
 *
 * @param string $text The translated text.
 * @return string
 */
function geolocation_block_text( string $text ): string {
	return html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' );
}

/**
 * Get the data the editor script of the block needs.
 *
 * @return array<string, mixed>
 */
function geolocation_get_block_data(): array {
	return array(
		'width'   => (int) get_option( 'geolocation_map_width_page' ),
		'height'  => (int) get_option( 'geolocation_map_height_page' ),
		'display' => (string) get_option( 'geolocation_map_display' ),
		'days'    => GEOLOCATION__PERIOD_DAYS,
		// The blocks are previewed by a small page of their own, which runs the scripts of the website.
		'preview' => add_query_arg(
			array(
				'action'   => 'geolocation_preview',
				'_wpnonce' => wp_create_nonce( 'geolocation_preview' ),
			),
			admin_url( 'admin-ajax.php' )
		),
		'i18n'    => array_map(
			'geolocation_block_text',
			array(
				'locationTitle' => __( 'Post Location', 'geolocation' ),
				'previewTitle'  => __( 'Preview', 'geolocation' ),
				'tracks'        => __( 'Tracks', 'geolocation' ),
				'figures'       => __( 'Key figures of the track', 'geolocation' ),
				'profile'       => __( 'Elevation profile', 'geolocation' ),
				'mapLink'       => __( 'Link to the external map', 'geolocation' ),
				'line'          => __( 'Line with the location', 'geolocation' ),
				'lineDefault'   => __( 'Default text', 'geolocation' ),
				'lineCustom'    => __( 'Own text', 'geolocation' ),
				'lineAddress'   => __( 'Only the address', 'geolocation' ),
				'lineNone'      => __( 'No line', 'geolocation' ),
				'lineTextHelp'  => __( 'Shown before the address, e.g. "Event in". Empty: the text of the plugin settings.', 'geolocation' ),
				'show'          => __( 'Show', 'geolocation' ),
				'hide'          => __( 'Hide', 'geolocation' ),
				'locationHelp'  => __( 'The location of this post is shown here, as set in the Geolocation box below the editor.', 'geolocation' ),
				'display'       => __( 'Display', 'geolocation' ),
				'asSettings'    => __( 'As in the plugin settings', 'geolocation' ),
				'plain'         => __( 'Plain text.', 'geolocation' ),
				'link'          => __( 'Simple link w/hover.', 'geolocation' ),
				'simpleMap'     => __( 'Simple map (static).', 'geolocation' ),
				'heightOnly'    => __( 'Height', 'geolocation' ),
				'title'         => __( 'Geolocation Map', 'geolocation' ),
				'posts'         => __( 'Posts', 'geolocation' ),
				'categories'    => __( 'Categories', 'geolocation' ),
				'tags'          => __( 'Tags', 'geolocation' ),
				'postsHelp'     => __( 'Leave both empty to show all posts with a location.', 'geolocation' ),
				'period'        => __( 'Period', 'geolocation' ),
				'periodHelp'    => __( 'Chooses the posts by their publication date.', 'geolocation' ),
				'periodAll'     => __( 'All posts', 'geolocation' ),
				'periodFixed'   => __( 'From a date to a date', 'geolocation' ),
				'thisYear'      => __( 'This year', 'geolocation' ),
				'lastYear'      => __( 'Last year', 'geolocation' ),
				'lastDays'      => __( 'The last days', 'geolocation' ),
				'dateFrom'      => __( 'From', 'geolocation' ),
				'dateTo'        => __( 'To', 'geolocation' ),
				'dateHelp'      => __( 'Both days are included. Leave a field empty to set no limit on that side.', 'geolocation' ),
				'days'          => __( 'Number of days', 'geolocation' ),
				'daysHelp'      => __( 'Today is included.', 'geolocation' ),
				'map'           => __( 'Map', 'geolocation' ),
				'width'         => __( 'Width', 'geolocation' ),
				'widthHelp'     => __( 'In pixels or percent, e.g. 600 or 100%. Empty: the value from the plugin settings.', 'geolocation' ),
				'height'        => __( 'Height in pixels', 'geolocation' ),
				'heightHelp'    => __( 'Empty: the value from the plugin settings.', 'geolocation' ),
				'fit'           => __( 'Fit the map to the markers', 'geolocation' ),
				'zoom'          => __( 'Zoom level', 'geolocation' ),
				'route'         => __( 'Route', 'geolocation' ),
				'routeHelp'     => __( 'Connects the locations with a line, in the order of the post dates.', 'geolocation' ),
				'placeholder'   => __( 'The map is shown on the website. Choose the posts and the size in the block settings.', 'geolocation' ),
			)
		),
	);
}

/**
 * Turn the attributes of the block into the attributes of the shortcode.
 *
 * @param mixed $attributes The attributes of the block; anything but an array counts as no attributes.
 * @return array<string, string> The attributes as accepted by geolocation_sanitize_map_atts().
 */
function geolocation_block_to_map_atts( mixed $attributes ): array {
	$attributes = is_array( $attributes ) ? $attributes : array();
	$atts       = array();
	foreach ( array(
		'categories' => 'cat',
		'tags'       => 'tag',
	) as $attribute => $key ) {
		if ( ! empty( $attributes[ $attribute ] ) && is_array( $attributes[ $attribute ] ) ) {
			$atts[ $key ] = implode( ',', array_filter( array_map( 'intval', $attributes[ $attribute ] ) ) );
		}
	}
	if ( isset( $attributes['width'] ) && '' !== trim( (string) $attributes['width'] ) ) {
		$atts['width'] = (string) $attributes['width'];
	} elseif ( isset( $attributes['align'] ) && in_array( $attributes['align'], array( 'wide', 'full' ), true ) ) {
		// A wide or full aligned block fills its container.
		$atts['width'] = '100%';
	}
	foreach ( array( 'height', 'zoom' ) as $key ) {
		if ( ! empty( $attributes[ $key ] ) ) {
			$atts[ $key ] = (string) (int) $attributes[ $key ];
		}
	}
	if ( ! empty( $attributes['route'] ) ) {
		$atts['route'] = '1';
	}
	return $atts;
}

/**
 * Clean a day chosen in the block.
 *
 * @param mixed $day The day as set by the date field.
 * @return string The day as Y-m-d, or an empty string if it is not a valid one.
 */
function geolocation_sanitize_day( mixed $day ): string {
	if ( ! is_string( $day ) || 1 !== preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/D', $day, $matches ) ) {
		return '';
	}
	return checkdate( (int) $matches[2], (int) $matches[3], (int) $matches[1] ) ? $day : '';
}

/**
 * Turn the period chosen in the block into the first and the last day of publication.
 *
 * @param array<string, mixed> $attributes The attributes of the block.
 * @param string               $today The current day of the website as Y-m-d.
 * @return array{from: string, to: string} The days as Y-m-d, both included. Empty: no limit on that side.
 */
function geolocation_get_period( array $attributes, string $today ): array {
	$year = (int) substr( $today, 0, 4 );
	$days = isset( $attributes['days'] ) ? min( 36500, (int) $attributes['days'] ) : 0;
	$days = $days < 1 ? GEOLOCATION__PERIOD_DAYS : $days;

	list( $from, $to ) = match ( $attributes['period'] ?? '' ) {
		'fixed'     => array( geolocation_sanitize_day( $attributes['dateFrom'] ?? '' ), geolocation_sanitize_day( $attributes['dateTo'] ?? '' ) ),
		'this_year' => array( $year . '-01-01', $year . '-12-31' ),
		'last_year' => array( ( $year - 1 ) . '-01-01', ( $year - 1 ) . '-12-31' ),
		// Today is one of these days.
		'last_days' => array( ( new DateTimeImmutable( $today ) )->modify( '-' . ( $days - 1 ) . ' days' )->format( 'Y-m-d' ), $today ),
		default     => array( '', '' ),
	};
	return array(
		'from' => $from,
		'to'   => $to,
	);
}

/**
 * Clean the attributes of the block "Geolocation Map".
 *
 * Besides the attributes of the shortcode they contain the period, which only the block offers.
 *
 * @param mixed $attributes The attributes of the block; anything but an array counts as no attributes.
 * @return array<string, string> The attributes of geolocation_sanitize_map_atts() and the days "from" and "to".
 */
function geolocation_get_block_map_atts( mixed $attributes ): array {
	$attributes = is_array( $attributes ) ? $attributes : array();
	return array_merge(
		geolocation_sanitize_map_atts( geolocation_block_to_map_atts( $attributes ) ),
		geolocation_get_period( $attributes, (string) wp_date( 'Y-m-d' ) )
	);
}

/**
 * Render the block "Geolocation Map".
 *
 * @param array<string, mixed> $attributes The attributes of the block.
 * @return string The HTML of the map, or an empty string if there is nothing to show.
 */
function geolocation_render_block( array $attributes ): string {
	$atts = geolocation_get_block_map_atts( $attributes );
	// The custom field "category" of a page only belongs to the shortcode.
	$result = geolocation_get_page_markers( $atts, false );
	$map    = geolocation_get_page_map( $atts, $result, 0, wp_unique_id( 'geolocation-map-' ) );
	if ( '' === $map ) {
		return '';
	}
	return '<div ' . get_block_wrapper_attributes() . '>' . $map . '</div>';
}

/**
 * Render the block "Post Location".
 *
 * @param array<string, mixed> $attributes The attributes of the block.
 * @param string               $content The content of the block, which is empty.
 * @param WP_Block             $block The block, providing the post of a query loop.
 * @return string The HTML of the location, or an empty string if there is nothing to show.
 */
function geolocation_render_location_block( array $attributes, string $content = '', ?WP_Block $block = null ): string {
	$post = get_post( $block && ! empty( $block->context['postId'] ) ? (int) $block->context['postId'] : null );
	if ( ! $post ) {
		return '';
	}
	$display = isset( $attributes['display'] ) ? (string) $attributes['display'] : '';
	$width   = isset( $attributes['width'] ) ? (int) $attributes['width'] : 0;
	$height  = isset( $attributes['height'] ) ? (int) $attributes['height'] : 0;
	$html    = geolocation_get_location_html( $post, $display, $width, $height, $attributes );
	if ( '' === $html ) {
		return '';
	}
	return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
}

/**
 * Print the preview of a block for the block editor: a small page which runs the scripts of the website.
 *
 * The editor shows this page inside the block, so the maps of both providers work as on the website.
 *
 * @return void
 */
function geolocation_block_preview(): void {
	check_ajax_referer( 'geolocation_preview' );
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( '', '', array( 'response' => 403 ) );
	}
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON, the values are cleaned by the functions rendering the blocks.
	$attributes = isset( $_GET['atts'] ) ? json_decode( wp_unslash( $_GET['atts'] ), true ) : array();
	$attributes = is_array( $attributes ) ? $attributes : array();
	$min_height = 0;
	if ( isset( $_GET['block'] ) && 'location' === $_GET['block'] ) {
		$post    = isset( $_GET['post'] ) ? get_post( absint( $_GET['post'] ) ) : null;
		$display = isset( $attributes['display'] ) ? (string) $attributes['display'] : '';
		$html    = '';
		if ( $post && current_user_can( 'edit_post', $post->ID ) ) {
			$html = geolocation_get_location_html( $post, $display, isset( $attributes['width'] ) ? (int) $attributes['width'] : 0, isset( $attributes['height'] ) ? (int) $attributes['height'] : 0, $attributes );
		}
		$empty = __( 'This post has no location to show yet. Set it in the Geolocation box below the editor and save the post.', 'geolocation' );
		if ( 'link' === ( '' === $display ? get_option( 'geolocation_map_display' ) : $display ) ) {
			// Room for the map shown while hovering the link.
			$min_height = (int) get_option( 'geolocation_map_height' ) + 110;
		}
	} else {
		$atts  = geolocation_get_block_map_atts( $attributes );
		$html  = geolocation_get_page_map( $atts, geolocation_get_page_markers( $atts, false ), 0, 'geolocation-map-preview' );
		$empty = __( 'No post with a visible location matches these settings.', 'geolocation' );
	}
	if ( '' === $html ) {
		$html = '<p class="geolocation-preview-empty">' . esc_html( $empty ) . '</p>';
	}

	nocache_headers();
	header( 'Content-Type: text/html; charset=' . get_option( 'blog_charset' ) );
	echo '<!DOCTYPE html><html><head><meta charset="' . esc_attr( get_option( 'blog_charset' ) ) . '"><meta name="viewport" content="width=device-width, initial-scale=1">';
	echo '<style>html,body{margin:0;padding:0;background:transparent;}body{font:14px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;color:#1e1e1e;}.geolocation-preview-empty{margin:0;padding:16px;border:1px dashed #949494;}</style>';
	// Only the styles and scripts enqueued for the block; the hooks of the website's head and footer do not apply here.
	wp_styles()->do_items();
	echo '</head><body><div id="geolocation-preview" style="min-height:' . (int) $min_height . 'px;">';
	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the functions rendering the blocks.
	echo '</div>';
	print_late_styles();
	print_footer_scripts();
	// Tell the editor how high the preview is.
	echo '<script>( function () { function send() { parent.postMessage( { geolocationPreviewHeight: Math.ceil( document.getElementById( "geolocation-preview" ).getBoundingClientRect().height ) }, "*" ); } window.addEventListener( "load", send ); if ( "ResizeObserver" in window ) { new ResizeObserver( send ).observe( document.getElementById( "geolocation-preview" ) ); } send(); }() );</script>';
	echo '</body></html>';
	exit;
}
