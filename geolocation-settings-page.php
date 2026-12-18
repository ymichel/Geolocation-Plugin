<?php
/**
 * Settings Page
 *
 * This is the plugin specific settings page.
 *
 * @category Components
 * @package geolocation
 * @author Yann Michel <yann@michelpunkt.de>
 * @license GPLv2+
 */

/**
 * Add the help tabs to the settings page: the blocks, and the shortcode for existing content.
 *
 * @return void
 */
function geolocation_add_help_tab(): void {
	$screen = get_current_screen();
	if ( ! $screen ) {
		return;
	}

	// The examples use the shortcode as it is configured.
	$shortcode = trim( (string) get_option( 'geolocation_shortcode' ) );
	$tag       = preg_match( '/^\[([^\[\]\s]+)\]$/', $shortcode, $matches ) ? $matches[1] : 'geolocation';
	$rows      = array(
		'cat'    => array( __( 'Categories as slugs, names or ids, separated by commas.', 'geolocation' ), 'cat="travel,europe"' ),
		'tag'    => array( __( 'Tags as slugs, names or ids, separated by commas.', 'geolocation' ), 'tag="hiking"' ),
		'width'  => array( __( 'Width of the map in pixels or percent.', 'geolocation' ), 'width="100%"' ),
		'height' => array( __( 'Height of the map in pixels.', 'geolocation' ), 'height="400"' ),
		'zoom'   => array( __( 'Fixed zoom level from 1 to 19. Without it the map is fitted to the markers.', 'geolocation' ), 'zoom="6"' ),
		'route'  => array( __( 'Connects the locations with a line, in the order of the post dates.', 'geolocation' ), 'route="1"' ),
	);

	// The blocks are the way to place maps.
	$maps  = '<p>' . esc_html__( 'Insert the block "Geolocation Map" into a page or a post to show a map with the locations of your posts. In the settings of the block you choose categories, tags and a period, the size of the map, a fixed zoom level and the route between the locations.', 'geolocation' ) . ' ' . esc_html__( 'A page can contain several maps.', 'geolocation' ) . '</p>';
	$maps .= '<p>' . esc_html__( 'The route follows the publication dates of the posts, oldest first. Choose a category to show the route of a single trip.', 'geolocation' ) . '</p>';
	$maps .= '<p>' . esc_html__( 'A post can carry the track of a GPX file, chosen in the Geolocation box of the editor. A map with a route draws these tracks as recorded and the gaps between them as dashed lines.', 'geolocation' ) . '</p>';
	$maps .= '<p>' . esc_html__( 'In a post the block "Post Location" shows its location wherever you place it. The automatic output before or after the post is then omitted.', 'geolocation' ) . '</p>';

	// The shortcode is kept for pages which use it.
	$content  = '<p><strong>' . esc_html__( 'The shortcode keeps working for existing pages. For new maps use the block "Geolocation Map".', 'geolocation' ) . '</strong></p>';
	$content .= '<p>' . esc_html__( 'Put the shortcode on a page to show a map with the locations of your posts. The following attributes are optional and can be combined.', 'geolocation' ) . '</p>';
	$content .= '<table class="widefat striped" style="max-width:760px;"><thead><tr>';
	$content .= '<th>' . esc_html__( 'Attribute', 'geolocation' ) . '</th>';
	$content .= '<th>' . esc_html__( 'Meaning', 'geolocation' ) . '</th>';
	$content .= '<th>' . esc_html__( 'Example', 'geolocation' ) . '</th>';
	$content .= '</tr></thead><tbody>';
	foreach ( $rows as $attribute => $row ) {
		$content .= '<tr><td><code>' . esc_html( $attribute ) . '</code></td>';
		$content .= '<td>' . esc_html( $row[0] ) . '</td>';
		$content .= '<td style="white-space:nowrap;"><code>' . esc_html( '[' . $tag . ' ' . $row[1] . ']' ) . '</code></td></tr>';
	}
	$content .= '</tbody></table>';
	$content .= '<p>' . esc_html__( 'The route follows the publication dates of the posts, oldest first, and connects the locations with straight lines. Combine it with "cat" to show the route of a single trip.', 'geolocation' ) . ' <code>' . esc_html( '[' . $tag . ' cat="italy-2026" route="1"]' ) . '</code></p>';
	$content .= '<p>' . esc_html__( 'A page can contain several maps.', 'geolocation' ) . ' ' . esc_html__( 'Without the attribute "cat" the custom field "category" of the page is used.', 'geolocation' ) . '</p>';

	$screen->add_help_tab(
		array(
			'id'      => 'geolocation-maps',
			'title'   => __( 'Maps', 'geolocation' ),
			'content' => $maps,
		)
	);
	$screen->add_help_tab(
		array(
			'id'      => 'geolocation-shortcode',
			'title'   => __( 'Shortcode', 'geolocation' ),
			'content' => $content,
		)
	);
}

/**
 * Provide all needed items for the settings page.
 *
 * @return void
 */
function geolocation_settings_page(): void {
	require_once GEOLOCATION__PLUGIN_DIR . 'geolocation-map-provider-google.php';
	require_once GEOLOCATION__PLUGIN_DIR . 'geolocation-map-provider-osm.php';

	// Restore defaults for emptied settings and reset the one-time update flag.
	$update_addresses = (bool) get_option( 'geolocation_updateAddresses' );
	$derive_locations = (bool) get_option( 'geolocation_derive_locations' );
	$convert          = (bool) get_option( 'geolocation_convert_shortcodes' );
	geolocation_default_settings();

	// Cache option values.
	$map_width           = (string) get_option( 'geolocation_map_width' );
	$map_height          = (string) get_option( 'geolocation_map_height' );
	$map_width_page      = (string) get_option( 'geolocation_map_width_page' );
	$map_height_page     = (string) get_option( 'geolocation_map_height_page' );
	$shortcode           = (string) get_option( 'geolocation_shortcode' );
	$provider            = (string) get_option( 'geolocation_provider' );
	$default_zoom        = (int) get_option( 'geolocation_default_zoom' );
	$wp_pin              = (bool) get_option( 'geolocation_wp_pin' );
	$google_maps_api_key = (string) get_option( 'geolocation_google_maps_api_key' );
	$osm_use_proxy       = (bool) get_option( 'geolocation_osm_use_proxy' );
	$osm_strict_privacy  = (bool) get_option( 'geolocation_osm_strict_privacy' );
	$osm_tiles_url       = (string) get_option( 'geolocation_osm_tiles_url' );
	$osm_nominatim_url   = (string) get_option( 'geolocation_osm_nominatim_url' );
	$site_lang           = (string) geolocation_get_site_lang();

	if ( $update_addresses ) {
		geolocation_update_addresses();
	}
	if ( $derive_locations ) {
		geolocation_derive_locations_start();
	}
	if ( $convert ) {
		geolocation_convert_all();
	}

	// The address the proxy plugin offers, whether it is used at the moment or not.
	$proxy_offer_url = '';
	if ( is_plugin_active( 'osm-tiles-proxy/osm-tiles-proxy.php' ) ) {
		$proxy_offer_url = geolocation_osm_proxy_url( 'osm_tiles_proxy_get_proxy_url' );
		$proxy_offer_url = '' !== $proxy_offer_url ? $proxy_offer_url : geolocation_osm_proxy_url( 'osm_tiles_proxy_get_proxy_rest_url' );
	}

	wp_enqueue_style( 'osm_leaflet_css', geolocation_get_osm_leaflet_css_url(), array(), GEOLOCATION__VERSION, 'all' );
	wp_enqueue_script( 'osm_leaflet_js', geolocation_get_osm_leaflet_js_url(), array(), GEOLOCATION__VERSION, true );
	wp_enqueue_script( 'geolocation_settings', plugins_url( 'js/geolocation-settings.js', __FILE__ ), array( 'osm_leaflet_js' ), GEOLOCATION__VERSION, true );
	wp_add_inline_script(
		'geolocation_settings',
		'var geolocationSettings = ' . wp_json_encode(
			array_merge(
				geolocation_get_map_settings(),
				array(
					'provider'      => $provider,
					'tilesUrl'      => geolocation_get_osm_tiles_url(),
					// The address the proxy offers, so the preview can follow the checkbox "Use Proxy" before saving.
					'proxyTilesUrl' => $proxy_offer_url,
					'blockedText'   => geolocation_block_text( __( 'No preview: in strict privacy mode maps need the proxy.', 'geolocation' ) ),
				)
			)
		) . ';',
		'before'
	);
	// In strict privacy mode with OpenStreetMap the browser does not connect to Google either;
	// a preview with Google Maps is available after that provider has been saved.
	if ( geolocation_google_available() && ! geolocation_strict_privacy() ) {
		// phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- external API without a version.
		wp_enqueue_script( 'google_maps_api', geolocation_get_google_maps_api_url(), array( 'geolocation_settings' ), null, true );
	}
	?>
	<style type="text/css">
		#preload { display: none; }
		.dimensions strong { width: 50px; float: left; }
		.dimensions input { width: 70px; margin-right: 5px; }
		.zoom label { width: 50px; margin: 0 5px 0 2px; }
		.position label { margin: 0 5px 0 2px; }
	</style>
	<div class="wrap">
		<h1><?php esc_html_e( 'Geolocation Plugin Settings', 'geolocation' ); ?></h1>
		<?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only selects a message. ?>
		<?php $precache_result = isset( $_GET['geolocation-precache'] ) ? sanitize_key( $_GET['geolocation-precache'] ) : ''; ?>
		<?php if ( 'started' === $precache_result ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Pre-caching the tiles has been started in the background.', 'geolocation' ); ?></p></div>
		<?php elseif ( 'cancelled' === $precache_result ) : ?>
			<div class="notice notice-info is-dismissible"><p><?php esc_html_e( 'The run was cancelled.', 'geolocation' ); ?></p></div>
		<?php elseif ( 'failed' === $precache_result ) : ?>
			<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'Pre-caching the tiles could not be started.', 'geolocation' ); ?></p></div>
		<?php endif; ?>
	<form method="post" action="options.php" id="settings">
		<?php settings_fields( 'geolocation-settings-group' ); ?>
		<table class="form-table">
			<tr>
				<th scope="row"><?php esc_html_e( 'Dimensions', 'geolocation' ); ?></th>
				<td class="dimensions">
					<strong><?php esc_html_e( 'Width', 'geolocation' ); ?>:</strong>
					<input type="number" min="1" name="geolocation_map_width" value="<?php echo esc_attr( $map_width ); ?>" />px<br />
					<strong><?php esc_html_e( 'Height', 'geolocation' ); ?>:</strong>
					<input type="number" min="1" name="geolocation_map_height" value="<?php echo esc_attr( $map_height ); ?>" />px
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Position', 'geolocation' ); ?></th>
				<td class="position">
					<input type="radio" id="geolocation_map_position_before" name="geolocation_map_position" value="before" <?php checked( get_option( 'geolocation_map_position' ), 'before' ); ?>>
					<label for="geolocation_map_position_before"><?php esc_html_e( 'Before the post.', 'geolocation' ); ?></label><br />
					<input type="radio" id="geolocation_map_position_after" name="geolocation_map_position" value="after" <?php checked( get_option( 'geolocation_map_position' ), 'after' ); ?>>
					<label for="geolocation_map_position_after"><?php esc_html_e( 'After the post.', 'geolocation' ); ?></label><br />
					<input type="radio" id="geolocation_map_position_shortcode" name="geolocation_map_position" value="shortcode" <?php checked( get_option( 'geolocation_map_position' ), 'shortcode' ); ?>>
					<label for="geolocation_map_position_shortcode">
						<?php esc_html_e( 'Not automatically: only where I put the block "Post Location" or the shortcode: ', 'geolocation' ); ?>
						<?php echo esc_html( $shortcode ); ?>.
					</label>
					<p class="description"><?php esc_html_e( 'On pages the shortcode shows a map of all posts. Optional attributes: cat, tag, width, height, zoom and route, e.g. [geolocation cat="travel" height="400"].', 'geolocation' ); ?> <?php esc_html_e( 'All attributes are explained under "Help" at the top right of this page.', 'geolocation' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'How would you like your geolocation to be displayed?', 'geolocation' ); ?></th>
				<td class="display">
					<input type="radio" id="geolocation_map_display_plain" name="geolocation_map_display" value="plain" <?php checked( get_option( 'geolocation_map_display' ), 'plain' ); ?>>
					<label for="geolocation_map_display_plain"><?php esc_html_e( 'Plain text.', 'geolocation' ); ?></label><br />
					<input type="radio" id="geolocation_map_display_link" name="geolocation_map_display" value="link" <?php checked( get_option( 'geolocation_map_display' ), 'link' ); ?>>
					<label for="geolocation_map_display_link"><?php esc_html_e( 'Simple link w/hover.', 'geolocation' ); ?></label><br />
					<input type="radio" id="geolocation_map_display_map" name="geolocation_map_display" value="map" <?php checked( get_option( 'geolocation_map_display' ), 'map' ); ?>>
					<label for="geolocation_map_display_map"><?php esc_html_e( 'Simple map (static).', 'geolocation' ); ?></label><br />
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Line with the location', 'geolocation' ); ?></th>
				<td class="location-line">
					<?php $geolocation_line = geolocation_sanitize_location_line( get_option( 'geolocation_location_line' ) ); ?>
					<input type="radio" id="geolocation_location_line_default" name="geolocation_location_line" value="default" <?php checked( $geolocation_line, 'default' ); ?>>
					<label for="geolocation_location_line_default"><?php esc_html_e( 'Default: "Posted from" and the address', 'geolocation' ); ?></label><br />
					<input type="radio" id="geolocation_location_line_custom" name="geolocation_location_line" value="custom" <?php checked( $geolocation_line, 'custom' ); ?>>
					<label for="geolocation_location_line_custom"><?php esc_html_e( 'Own text before the address:', 'geolocation' ); ?></label>
					<input type="text" id="geolocation_location_text" name="geolocation_location_text" class="regular-text" value="<?php echo esc_attr( (string) get_option( 'geolocation_location_text' ) ); ?>" aria-label="<?php esc_attr_e( 'Own text', 'geolocation' ); ?>" /><br />
					<input type="radio" id="geolocation_location_line_address" name="geolocation_location_line" value="address" <?php checked( $geolocation_line, 'address' ); ?>>
					<label for="geolocation_location_line_address"><?php esc_html_e( 'Only the address', 'geolocation' ); ?></label><br />
					<input type="radio" id="geolocation_location_line_none" name="geolocation_location_line" value="none" <?php checked( $geolocation_line, 'none' ); ?>>
					<label for="geolocation_location_line_none"><?php esc_html_e( 'No line', 'geolocation' ); ?></label>
					<p class="description"><?php esc_html_e( 'Without a line only the map is shown; a location shown as text or link keeps the address.', 'geolocation' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Featured image', 'geolocation' ); ?></th>
				<td>
					<input type="checkbox" id="geolocation_image_public" name="geolocation_image_public" value="1" <?php checked( (bool) get_option( 'geolocation_image_public' ) ); ?>>
					<label for="geolocation_image_public"><?php esc_html_e( 'Publish locations taken from the featured image of posts which are not created in the editor.', 'geolocation' ); ?></label>
					<p class="description"><?php esc_html_e( 'A post created by an app or through the API gets the location of its featured image. Unless this is switched on, only logged-in users see that location until you set it to public in the editor.', 'geolocation' ); ?></p>
					<br />
					<input type="checkbox" id="geolocation_derive_locations" name="geolocation_derive_locations" value="1">
					<label for="geolocation_derive_locations"><?php esc_html_e( 'Read the locations of existing posts without a location from their featured images (once, when the settings are saved).', 'geolocation' ); ?></label>
					<p class="description" id="geolocation-derive-status"><?php echo geolocation_derive_status_text(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in geolocation_derive_status_text(). ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'External map', 'geolocation' ); ?></th>
				<td>
					<input type="checkbox" id="geolocation_map_link" name="geolocation_map_link" value="1" <?php checked( (bool) get_option( 'geolocation_map_link' ) ); ?>>
					<label for="geolocation_map_link"><?php esc_html_e( 'Show a link which opens the location in OpenStreetMap or Google Maps.', 'geolocation' ); ?></label><br />
					<?php // In strict privacy mode the notice is always shown; the script of this page follows that checkbox at once. ?>
					<?php // While the checkbox is disabled it is not submitted: this field then keeps what has been chosen before. ?>
					<input type="hidden" id="geolocation_map_link_notice_kept" name="geolocation_map_link_notice" value="<?php echo get_option( 'geolocation_map_link_notice' ) ? '1' : ''; ?>" <?php disabled( ! geolocation_strict_privacy() ); ?> />
					<input type="checkbox" id="geolocation_map_link_notice" name="geolocation_map_link_notice" value="1" data-saved="<?php echo get_option( 'geolocation_map_link_notice' ) ? '1' : '0'; ?>" <?php checked( geolocation_map_link_notice() ); ?> <?php disabled( geolocation_strict_privacy() ); ?>>
					<label for="geolocation_map_link_notice"><?php esc_html_e( 'Show a notice before the visitor leaves your website.', 'geolocation' ); ?></label>
					<span id="geolocation-map-link-forced" class="description" style="<?php echo geolocation_strict_privacy() ? '' : 'display:none;'; ?>"><?php esc_html_e( 'Always on in strict privacy mode.', 'geolocation' ); ?></span>
					<p class="description"><?php esc_html_e( 'Nothing is requested from the map service until a visitor follows the link.', 'geolocation' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Default Zoom Level', 'geolocation' ); ?></th>
				<td class="zoom">
					<?php
					$zoom_levels = array(
						'1'  => __( 'Globe', 'geolocation' ),
						'3'  => __( 'Country', 'geolocation' ),
						'6'  => __( 'State', 'geolocation' ),
						'9'  => __( 'City', 'geolocation' ),
						'16' => __( 'Street', 'geolocation' ),
						'18' => __( 'Block', 'geolocation' ),
					);
					foreach ( $zoom_levels as $value => $label ) :
						?>
						<input type="radio" id="geolocation_default_zoom_<?php echo esc_attr( (string) $value ); ?>" name="geolocation_default_zoom" value="<?php echo esc_attr( (string) $value ); ?>" <?php checked( $default_zoom, $value ); ?>>
						<label for="geolocation_default_zoom_<?php echo esc_attr( (string) $value ); ?>"><?php echo esc_html( $label ); ?></label>
					<?php endforeach; ?>
					<br />
					<?php echo geolocation_get_geo_div(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in geolocation_get_geo_div(). ?>
				</td>
			</tr>
			<tr>
				<th scope="row"></th>
				<td class="position">
					<input type="checkbox" id="geolocation_wp_pin" name="geolocation_wp_pin" value="1" <?php checked( $wp_pin ); ?>>
					<label for="geolocation_wp_pin"><?php esc_html_e( 'Show your support for WordPress by using the WordPress map pin.', 'geolocation' ); ?></label>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Dimensions Page', 'geolocation' ); ?></th>
				<td class="dimensions">
					<strong><?php esc_html_e( 'Width', 'geolocation' ); ?>:</strong>
					<input type="number" min="1" name="geolocation_map_width_page" value="<?php echo esc_attr( $map_width_page ); ?>" />px<br />
					<strong><?php esc_html_e( 'Height', 'geolocation' ); ?>:</strong>
					<input type="number" min="1" name="geolocation_map_height_page" value="<?php echo esc_attr( $map_height_page ); ?>" />px
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Tracks', 'geolocation' ); ?></th>
				<td>
					<?php // An unchecked box submits nothing, so the hidden field stores "off". ?>
					<input type="hidden" name="geolocation_track_figures" value="0" />
					<input type="checkbox" id="geolocation_track_figures" name="geolocation_track_figures" value="1" <?php checked( geolocation_track_shows( 'figures' ) ); ?>>
					<label for="geolocation_track_figures"><?php esc_html_e( 'Show the key figures of a track: length, ascent, descent and highest point.', 'geolocation' ); ?></label><br />
					<input type="hidden" name="geolocation_track_profile" value="0" />
					<input type="checkbox" id="geolocation_track_profile" name="geolocation_track_profile" value="1" <?php checked( geolocation_track_shows( 'profile' ) ); ?>>
					<label for="geolocation_track_profile"><?php esc_html_e( 'Show the elevation profile below the map of a post.', 'geolocation' ); ?></label><br /><br />
					<label for="geolocation_track_trim"><strong><?php esc_html_e( 'Shorten tracks', 'geolocation' ); ?>:</strong></label>
					<input type="number" min="0" step="50" id="geolocation_track_trim" name="geolocation_track_trim" value="<?php echo esc_attr( (string) (int) get_option( 'geolocation_track_trim' ) ); ?>" />m
					<p class="description"><?php esc_html_e( 'Hides this distance at the start and at the end of every track, e.g. to keep your home address private. 0 shows the whole track.', 'geolocation' ); ?></p>
				</td>
			</tr>
			<?php if ( geolocation_google_available() ) : ?>
			<tr>
				<th scope="row"><?php esc_html_e( 'Maps Provider', 'geolocation' ); ?></th>
				<td>
					<select id="geolocation_provider" name="geolocation_provider">
						<option value="google" <?php selected( $provider, 'google' ); ?>>Google Maps</option>
						<option value="osm" <?php selected( $provider, 'osm' ); ?>>Open Street Maps</option>
					</select>
					<p class="description" id="geolocation-google-hint"><?php esc_html_e( 'Google Maps is no longer developed further and is only offered to websites which already use it. It disappears from this page once the API key is removed.', 'geolocation' ); ?></p>
				</td>
			</tr>
				<tr class="google-apikey" style="<?php echo 'google' === $provider ? '' : 'display:none;'; ?>">
				<th scope="row"><?php esc_html_e( 'Google Maps API key', 'geolocation' ); ?></th>
				<td>
					<input type="text" name="geolocation_google_maps_api_key" value="<?php echo esc_attr( $google_maps_api_key ); ?>" />
				</td>
			</tr>
			<?php else : ?>
				<?php // New websites only get OpenStreetMap. The script of this page reads the provider from this field. ?>
			<input type="hidden" id="geolocation_provider" name="geolocation_provider" value="osm" />
			<?php endif; ?>
			<tr class="osm-urls" style="<?php echo 'osm' === $provider ? '' : 'display:none;'; ?>">
				<th scope="row"><?php esc_html_e( 'OSM URLs', 'geolocation' ); ?></th>
				<td>
					<table>
						<?php if ( is_plugin_active( 'osm-tiles-proxy/osm-tiles-proxy.php' ) ) : ?>
							<tr>
								<th><?php esc_html_e( 'Use Proxy', 'geolocation' ); ?></th>
								<td>
									<input type="checkbox" id="geolocation_osm_use_proxy" name="geolocation_osm_use_proxy" value="1" <?php checked( $osm_use_proxy ); ?>>
									<label for="geolocation_osm_use_proxy"><?php esc_html_e( 'Make use of proxy plugin.', 'geolocation' ); ?></label>
								</td>
							</tr>
						<?php endif; ?>
						<tr>
							<th><?php esc_html_e( 'Strict privacy mode (GDPR)', 'geolocation' ); ?></th>
							<td>
								<input type="checkbox" id="geolocation_osm_strict_privacy" name="geolocation_osm_strict_privacy" value="1" <?php checked( $osm_strict_privacy ); ?>>
								<label for="geolocation_osm_strict_privacy"><?php esc_html_e( 'Only show maps if the tiles are delivered by the proxy plugin.', 'geolocation' ); ?></label>
								<p class="description"><?php esc_html_e( 'If the proxy is not available, only the location text is shown and the browsers of your visitors do not connect to external map servers.', 'geolocation' ); ?> <?php esc_html_e( 'This also applies to the editor and to this page: without the proxy they show no map, and addresses are looked up through your server.', 'geolocation' ); ?></p>
								<?php
								// Whether the proxy plugin delivers tiles once it is used. The hint follows both checkboxes at once.
								$osm_proxy_delivers = '' !== $proxy_offer_url;
								?>
								<p id="geolocation-strict-hint" data-proxy="<?php echo $osm_proxy_delivers ? '1' : '0'; ?>" style="<?php echo $osm_strict_privacy && ! ( $osm_use_proxy && $osm_proxy_delivers ) ? '' : 'display:none;'; ?>"><strong><?php esc_html_e( 'Without the proxy this mode shows only the location text, no maps.', 'geolocation' ); ?></strong></p>
							</td>
						</tr>
						<tr>
							<th><label for="geolocation_osm_tiles_url"><?php esc_html_e( 'Tiles url', 'geolocation' ); ?></label></th>
							<td>
								<?php
								$osm_proxy_offer_url = $proxy_offer_url;
								$osm_proxy_in_use    = $osm_use_proxy && '' !== $osm_proxy_offer_url;
								?>
								<?php // Both texts follow the checkbox "Use Proxy" at once, through the script of this page. ?>
								<?php if ( '' !== $osm_proxy_offer_url ) : ?>
									<p id="geolocation-proxy-tiles" style="<?php echo $osm_proxy_in_use ? '' : 'display:none;'; ?>"><strong><?php esc_html_e( 'Currently used (from the proxy plugin):', 'geolocation' ); ?></strong><br /><code><?php echo esc_html( $osm_proxy_offer_url ); ?></code></p>
								<?php endif; ?>
								<?php // Read-only while the proxy is used: the value is kept and still submitted, which a disabled field would not be. ?>
								<input type="text" class="regular-text" id="geolocation_osm_tiles_url" name="geolocation_osm_tiles_url" value="<?php echo esc_attr( $osm_tiles_url ); ?>" <?php echo $osm_proxy_in_use ? 'readonly="readonly"' : ''; ?> />
								<p class="description">
									<span id="geolocation-tiles-fallback" style="<?php echo $osm_proxy_in_use ? '' : 'display:none;'; ?>"><?php esc_html_e( 'Fallback: only used when the proxy is switched off or not available.', 'geolocation' ); ?></span>
									<span id="geolocation-tiles-direct" style="<?php echo $osm_proxy_in_use ? 'display:none;' : ''; ?>"><?php esc_html_e( 'The address the map tiles are loaded from.', 'geolocation' ); ?></span>
								</p>
							</td>
						</tr>
						<?php if ( '' !== geolocation_precache_proxy_url() ) : ?>
							<?php // Shown and hidden with the checkbox "Use Proxy" by the script of this page. ?>
							<tr id="geolocation-precache-row" style="<?php echo $osm_use_proxy ? '' : 'display:none;'; ?>">
								<th><?php esc_html_e( 'Pre-cache tiles', 'geolocation' ); ?></th>
								<td>
									<?php if ( '' !== geolocation_precache_tiles_url() ) : ?>
										<?php // The status is refreshed by the script of this page while a run is in progress. ?>
										<div id="geolocation-precache-status" data-url="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-ajax.php?action=geolocation_precache_status' ), 'geolocation_precache' ) ); ?>" data-running="<?php echo geolocation_precache_is_running() ? '1' : '0'; ?>">
											<?php echo geolocation_precache_status_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the function. ?>
										</div>
									<?php else : ?>
										<p id="geolocation-precache-hint"><?php esc_html_e( 'Save the settings to pre-cache tiles.', 'geolocation' ); ?></p>
									<?php endif; ?>
									<input type="hidden" name="geolocation_osm_precache_on_save" value="0" />
									<input type="checkbox" id="geolocation_osm_precache_on_save" name="geolocation_osm_precache_on_save" value="1" <?php checked( geolocation_precache_on_save() ); ?>>
									<label for="geolocation_osm_precache_on_save"><?php esc_html_e( 'Pre-cache the tiles when a page or post is saved.', 'geolocation' ); ?></label>
									<p class="description"><?php esc_html_e( 'Requests the tiles of the first view of every map through the proxy: the maps of your posts and the overview maps. The first visitor then does not have to wait. Tiles reached by moving or zooming a map are still fetched on demand.', 'geolocation' ); ?></p>
								</td>
							</tr>
						<?php else : ?>
							<?php // Pre-caching is not possible at the moment: keep its switch as it is. ?>
							<input type="hidden" name="geolocation_osm_precache_on_save" value="<?php echo geolocation_precache_on_save() ? '1' : '0'; ?>" />
						<?php endif; ?>
						<tr>
							<th><?php esc_html_e( 'Leaflet JS', 'geolocation' ); ?></th>
							<td><?php echo esc_html( geolocation_get_osm_leaflet_js_url() ); ?></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Leaflet CSS', 'geolocation' ); ?></th>
							<td><?php echo esc_html( geolocation_get_osm_leaflet_css_url() ); ?></td>
						</tr>
						<tr>
							<th><label for="geolocation_osm_nominatim_url"><?php esc_html_e( 'Nominatim ([Reverse-]Geocoding)', 'geolocation' ); ?></label></th>
							<td>
								<input type="text" class="regular-text" id="geolocation_osm_nominatim_url" name="geolocation_osm_nominatim_url" value="<?php echo esc_attr( $osm_nominatim_url ); ?>" />
							</td>
						</tr>
					</table>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Used Language for Addresses', 'geolocation' ); ?></th>
				<td><?php echo esc_html( $site_lang ); ?></td>
			</tr>
			<tr>
				<th scope="row"></th>
				<td class="position">
					<input type="checkbox" id="geolocation_updateAddresses" name="geolocation_updateAddresses" value="1">
					<label for="geolocation_updateAddresses"><?php esc_html_e( 'Update all addresses from posts that have location information (only once this setup is saved).', 'geolocation' ); ?></label>
				</td>
			</tr>
			<tr id="geolocation-convert-row">
				<th scope="row"><?php esc_html_e( 'Shortcode', 'geolocation' ); ?></th>
				<td>
					<input type="checkbox" id="geolocation_convert_shortcodes" name="geolocation_convert_shortcodes" value="1">
					<label for="geolocation_convert_shortcodes"><?php esc_html_e( 'Convert the shortcodes of pages and posts into blocks (once, when the settings are saved). The previous content stays available as a revision.', 'geolocation' ); ?></label>
					<p class="description"><?php esc_html_e( 'A shortcode stays where it is not a paragraph of its own, where none of the categories or tags it names exists, and in posts unless the location is set to appear where the shortcode is.', 'geolocation' ); ?></p>
					<?php echo geolocation_convert_status_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in geolocation_convert_status_html(). ?>
				</td>
			</tr>
		</table>
		<p class="submit">
			<input type="submit" class="button-primary" value="<?php esc_html_e( 'Save Changes', 'geolocation' ); ?>" />
		</p>
	</form>
	</div>
	<?php
}
?>
