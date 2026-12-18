<?php
/**
 * Plugin Name: Geolocation
 * Plugin URI: https://wordpress.org/extend/plugins/geolocation/
 * Description: Displays post geotag information on an embedded map.
 * Version: 1.21.0
 * Author: Yann Michel
 * Author URI: https://github.com/ymichel/Geolocation-Plugin/
 * Requires at least: 6.4
 * Requires PHP: 8.3
 * Text Domain: geolocation
 * License: GPLv2+
 *
 * @package geolocation
 */

/*
	Copyright 2010 Chris Boyd  (email : chris@chrisboyd.net)
	2018-2026 Yann Michel (email : yann@michelpunkt.de)

	This program is free software; you can redistribute it and/or modify
	it under the terms of the GNU General Public License, version 2, as
	published by the Free Software Foundation.

	This program is distributed in the hope that it will be useful,
	but WITHOUT ANY WARRANTY; without even the implied warranty of
	MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
	GNU General Public License for more details.

	You should have received a copy of the GNU General Public License
	along with this program; if not, write to the Free Software
	Foundation, Inc., 51 Franklin St, Fifth Floor, Boston, MA  02110-1301  USA
*/

define( 'GEOLOCATION__PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'GEOLOCATION__VERSION', '1.21.0' );
define( 'GEOLOCATION__UPDATE_BATCH_SIZE', 10 );
// The number of days an overview map with the period "The last days" starts with.
define( 'GEOLOCATION__PERIOD_DAYS', 30 );

add_action( 'init', 'geolocation_languages_init' );
add_action( 'init', 'geolocation_register_block' );
add_action( 'wp_ajax_geolocation_preview', 'geolocation_block_preview' );
add_action( 'wp_ajax_geolocation_geocode', 'geolocation_geocode_request' );
add_action( 'admin_init', 'geolocation_maybe_upgrade' );
add_action( 'admin_init', 'geolocation_register_settings' );
add_action( 'admin_menu', 'geolocation_add_settings' );
add_action( 'admin_notices', 'geolocation_custom_admin_notice' );
add_action( 'admin_init', 'geolocation_hide_notice' );
add_filter( 'option_geolocation_provider', 'geolocation_filter_provider' );
add_action( 'admin_enqueue_scripts', 'geolocation_admin_enqueue' );
add_action( 'add_meta_boxes_post', 'geolocation_add_custom_box' );
add_action( 'save_post_post', 'geolocation_save_postdata' );
add_action( 'save_post_post', 'geolocation_flush_page_markers' );
add_action( 'wp_after_insert_post', 'geolocation_post_saved' );
add_action( 'added_post_meta', 'geolocation_featured_image_changed', 10, 3 );
add_action( 'updated_post_meta', 'geolocation_featured_image_changed', 10, 3 );
add_action( 'deleted_post', 'geolocation_flush_page_markers' );
add_action( 'geolocation_update_addresses_batch', 'geolocation_update_addresses_batch' );
add_action( 'geolocation_derive_locations_batch', 'geolocation_derive_locations_batch' );
add_action( 'geolocation_precache_batch', 'geolocation_precache_batch' );
add_action( 'geolocation_precache_post', 'geolocation_precache_post' );
add_action( 'save_post_post', 'geolocation_precache_saved_post', 20 );
add_action( 'save_post_page', 'geolocation_precache_saved_post', 20 );
add_action( 'admin_post_geolocation_precache', 'geolocation_precache_request' );
add_action( 'wp_ajax_geolocation_precache_status', 'geolocation_precache_status_request' );
add_filter( 'the_content', 'geolocation_display_location', 5 );
add_filter( 'manage_post_posts_columns', 'geolocation_list_columns' );
add_action( 'manage_post_posts_custom_column', 'geolocation_list_column', 10, 2 );
add_action( 'bulk_edit_custom_box', 'geolocation_bulk_edit_field', 10, 2 );
add_action( 'save_post_post', 'geolocation_bulk_edit_save' );
add_filter( 'plugin_row_meta', 'geolocation_append_support_and_faq_links', 10, 2 );
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'geolocation_customizer_action_links' );
register_activation_hook( __FILE__, 'geolocation_activate' );
register_uninstall_hook( __FILE__, 'geolocation_uninstall' );

require_once GEOLOCATION__PLUGIN_DIR . 'geolocation-settings.php';
require_once GEOLOCATION__PLUGIN_DIR . 'geolocation-block.php';
require_once GEOLOCATION__PLUGIN_DIR . 'geolocation-track.php';
require_once GEOLOCATION__PLUGIN_DIR . 'geolocation-precache.php';
require_once GEOLOCATION__PLUGIN_DIR . 'geolocation-map-link.php';
require_once GEOLOCATION__PLUGIN_DIR . 'geolocation-list.php';
require_once GEOLOCATION__PLUGIN_DIR . 'geolocation-convert.php';
// Only the code of the selected map provider is loaded.
switch ( get_option( 'geolocation_provider' ) ) {
	case 'google':
		require_once GEOLOCATION__PLUGIN_DIR . 'geolocation-map-provider-google.php';
		break;
	case 'osm':
		require_once GEOLOCATION__PLUGIN_DIR . 'geolocation-map-provider-osm.php';
		break;
}

/**
 * Append provided links for support and faq.
 *
 * @param array<int|string, string> $links_array The array to be extended.
 * @param string                    $plugin_file_name The plugin the links are shown for.
 * @return array<int|string, string>
 */
function geolocation_append_support_and_faq_links( array $links_array, string $plugin_file_name ): array {
	if ( plugin_basename( __FILE__ ) === $plugin_file_name ) {
		$links_array[] = '<a href="https://wordpress.org/support/plugin/geolocation/reviews/#new-post" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Review', 'geolocation' ) . '</a>';
		$links_array[] = '<a href="https://github.com/ymichel/Geolocation-Plugin/issues" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Support', 'geolocation' ) . '</a>';
	}
	return $links_array;
}

/**
 * Append the link to the settings page of this plugin.
 *
 * @param array<int|string, string> $links_array The array to be extended.
 * @return array<int|string, string>
 */
function geolocation_customizer_action_links( array $links_array ): array {
	$config_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=geolocation.php' ) ) . '">' . esc_html__( 'Settings', 'geolocation' ) . '</a>';
	array_unshift( $links_array, $config_link );
	return $links_array;
}

/**
 * Check whether the strict privacy mode is switched on (OpenStreetMap only).
 *
 * @return boolean
 */
function geolocation_strict_privacy(): bool {
	return 'osm' === get_option( 'geolocation_provider' ) && (bool) get_option( 'geolocation_osm_strict_privacy' );
}

/**
 * Look up an address or a position for the post editor in strict privacy mode.
 *
 * The browser of the author then asks this site instead of the geocoding service.
 *
 * @return void
 */
function geolocation_geocode_request(): void {
	check_ajax_referer( 'geolocation_geocode' );
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked against the two allowed requests below.
	$path = isset( $_GET['path'] ) ? (string) wp_unslash( $_GET['path'] ) : '';
	if ( ! current_user_can( 'edit_posts' ) || ! function_exists( 'geolocation_get_osm_nominatim_url' ) || 1 !== preg_match( '#^/(search|reverse)\\?[A-Za-z0-9=&%._~+,!\'()*-]*$#', $path ) ) {
		wp_send_json( array(), 403 );
	}
	$response = wp_remote_get(
		geolocation_get_osm_nominatim_url() . $path,
		array(
			'timeout' => 15,
			'headers' => array(
				'User-Agent' => 'WordPress-Geolocation-Plugin/' . GEOLOCATION__VERSION . '; ' . home_url(),
			),
		)
	);
	$decoded  = is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );
	wp_send_json( is_array( $decoded ) ? $decoded : array() );
}

/**
 * Check whether maps must not be shown.
 *
 * In the strict privacy mode maps are only shown if the tiles are delivered by
 * the OSM tiles proxy, so browsers never connect to an external map server.
 * Without a working proxy only the location text is shown. This holds for
 * visitors and, in the editor and on the settings page, for authors as well.
 *
 * @return boolean
 */
function geolocation_maps_blocked(): bool {
	if ( 'osm' !== get_option( 'geolocation_provider' ) || ! (bool) get_option( 'geolocation_osm_strict_privacy' ) ) {
		return false;
	}
	return ! function_exists( 'geolocation_osm_proxy_tiles_url' ) || '' === geolocation_osm_proxy_tiles_url();
}

/**
 * Google Maps is only used while an API key is stored: without a key the provider is OpenStreetMap.
 *
 * @param mixed $provider The stored provider.
 * @return mixed
 */
function geolocation_filter_provider( mixed $provider ): mixed {
	return 'google' === $provider && '' === (string) get_option( 'geolocation_google_maps_api_key' ) ? 'osm' : $provider;
}

/**
 * Hide the notice about Google Maps for the administrator who asked for it.
 *
 * @return void
 */
function geolocation_hide_notice(): void {
	if ( ! isset( $_GET['geolocation_hide_notice'], $_GET['_wpnonce'] ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'geolocation_hide_notice' ) ) {
		return;
	}
	update_user_meta( get_current_user_id(), 'geolocation_google_notice_hidden', 1 );
	wp_safe_redirect( remove_query_arg( array( 'geolocation_hide_notice', '_wpnonce' ) ) );
	exit;
}

/**
 * Display the admin notices of this plugin.
 *
 * @return void
 */
function geolocation_custom_admin_notice(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$settings_url = admin_url( 'options-general.php?page=geolocation.php' );
	$screen       = get_current_screen();
	// Websites which use Google Maps learn that it is no longer developed further. Every administrator can hide that.
	if ( 'google' === get_option( 'geolocation_provider' ) && $screen && in_array( $screen->id, array( 'dashboard', 'plugins', 'settings_page_geolocation' ), true ) && ! get_user_meta( get_current_user_id(), 'geolocation_google_notice_hidden', true ) ) {
		$hide_url = wp_nonce_url( add_query_arg( 'geolocation_hide_notice', 'google' ), 'geolocation_hide_notice' );
		?>
		<div class="notice notice-warning" id="geolocation-google-notice">
			<p>
				<?php esc_html_e( 'Geolocation: Google Maps is no longer developed further. Your maps keep working, but new functions are made for OpenStreetMap only. You can switch to OpenStreetMap in the settings at any time.', 'geolocation' ); ?>
				<a href="<?php echo esc_url( $settings_url ); ?>"><?php esc_html_e( 'Settings', 'geolocation' ); ?></a>
				| <a href="<?php echo esc_url( $hide_url ); ?>" id="geolocation-google-notice-hide"><?php esc_html_e( 'Hide this notice', 'geolocation' ); ?></a>
			</p>
		</div>
		<?php
	}
	if ( geolocation_maps_blocked() ) {
		?>
		<div class="notice notice-warning">
			<p><?php esc_html_e( 'Geolocation: strict privacy mode is active, but the tiles proxy is not available. Only the location text is shown.', 'geolocation' ); ?> <a href="<?php echo esc_url( $settings_url ); ?>"><?php esc_html_e( 'Settings', 'geolocation' ); ?></a></p>
		</div>
		<?php
	}
}

/**
 * Add the custom box to the post editor.
 *
 * @return void
 */
function geolocation_add_custom_box(): void {
	add_meta_box( 'geolocation_sectionid', __( 'Geolocation', 'geolocation' ), 'geolocation_inner_custom_box', 'post', 'advanced' );
}

/**
 * Provide the inner elements of the added custom box (for the editor).
 *
 * @return void
 */
function geolocation_inner_custom_box(): void {
	?>
	<?php wp_nonce_field( plugin_basename( __FILE__ ), 'geolocation_nonce', false ); ?>
	<label class="screen-reader-text" for="geolocation-address"><?php esc_html_e( 'Geolocation', 'geolocation' ); ?></label>
	<div class="taghint"><?php esc_html_e( 'Enter your address', 'geolocation' ); ?></div>
	<input type="hidden" id="geolocation-address-reverse" name="geolocation-address-reverse" class="newtag form-input-tip" size="25" autocomplete="off" value="" />
	<input type="text" id="geolocation-address" name="geolocation-address" class="newtag form-input-tip" size="25" autocomplete="off" value="" />
	<input id="geolocation-load" type="button" class="button geolocationadd" value="<?php esc_attr_e( 'Load', 'geolocation' ); ?>" />
	<input id="geolocation-locate" type="button" class="button" value="<?php esc_attr_e( 'My location', 'geolocation' ); ?>" />
	<input id="geolocation-remove" type="button" class="button" value="<?php esc_attr_e( 'Remove location', 'geolocation' ); ?>" />
	<span id="geolocation-status" role="status" style="margin-left:5px;"></span>
	<input type="hidden" id="geolocation-remove-flag" name="geolocation-remove" value="" />
	<input type="hidden" id="geolocation-latitude" name="geolocation-latitude" />
	<input type="hidden" id="geolocation-longitude" name="geolocation-longitude" />
	<?php if ( geolocation_maps_blocked() ) : ?>
		<p id="geolocation-map-blocked" class="description"><?php esc_html_e( 'Strict privacy mode: no map is shown, because the proxy does not deliver tiles. Set the location by its address.', 'geolocation' ); ?></p>
	<?php endif; ?>
	<div id="geolocation-map" style="border:solid 1px #c6c6c6;width:<?php echo esc_attr( (string) get_option( 'geolocation_map_width' ) ); ?>px;height:<?php echo esc_attr( (string) get_option( 'geolocation_map_height' ) ); ?>px;margin-top:5px;<?php echo geolocation_maps_blocked() ? 'display:none;' : ''; ?>"></div>
	<div style="margin:5px 0 0 0;">
		<input id="geolocation-public" name="geolocation-public" type="checkbox" value="1" />
		<label for="geolocation-public"><?php esc_html_e( 'Public', 'geolocation' ); ?></label>
		<div style="float:right">
			<input id="geolocation-enabled" name="geolocation-on" type="radio" value="1" />
			<label for="geolocation-enabled"><?php esc_html_e( 'On', 'geolocation' ); ?></label>
			<input id="geolocation-disabled" name="geolocation-on" type="radio" value="0" />
			<label for="geolocation-disabled"><?php esc_html_e( 'Off', 'geolocation' ); ?></label>
		</div>
	</div>
	<div style="margin:12px 0 0 0;clear:both;">
		<label for="geolocation-track-file"><strong><?php esc_html_e( 'Track (GPX)', 'geolocation' ); ?></strong></label>
		<input type="file" id="geolocation-track-file" accept=".gpx,application/gpx+xml" />
		<input id="geolocation-track-remove" type="button" class="button" value="<?php esc_attr_e( 'Remove track', 'geolocation' ); ?>" />
		<span id="geolocation-track-status" role="status" style="margin-left:5px;"></span>
		<input type="hidden" id="geolocation-track" name="geolocation-track" value="" />
		<input type="hidden" id="geolocation-track-km" name="geolocation-track-km" value="" />
		<input type="hidden" id="geolocation-track-ele" name="geolocation-track-ele" value="" />
		<input type="hidden" id="geolocation-track-remove-flag" name="geolocation-track-remove" value="" />
		<p class="description"><?php esc_html_e( 'The file is read in your browser. Only the simplified line of the track is stored, not the file.', 'geolocation' ); ?></p>
	</div>
	<?php
}

/**
 * Convert an EXIF GPS coordinate (degrees, minutes, seconds as rationals) to a decimal value.
 *
 * @param mixed $parts The EXIF coordinate parts.
 * @param mixed $ref The EXIF hemisphere reference (N, S, E or W).
 * @return string
 */
function geolocation_exif_to_decimal( mixed $parts, mixed $ref ): string {
	if ( ! is_array( $parts ) || count( $parts ) < 3 ) {
		return '';
	}
	$values = array();
	foreach ( array_slice( array_values( $parts ), 0, 3 ) as $part ) {
		$fraction = explode( '/', (string) $part );
		$divisor  = isset( $fraction[1] ) ? (float) $fraction[1] : 1.0;
		if ( ! is_numeric( $fraction[0] ) || 0.0 === $divisor ) {
			return '';
		}
		$values[] = (float) $fraction[0] / $divisor;
	}
	$decimal = $values[0] + ( $values[1] + ( $values[2] / 60 ) ) / 60;
	if ( in_array( strtoupper( trim( (string) $ref ) ), array( 'S', 'W' ), true ) ) {
		$decimal = -$decimal;
	}
	return (string) $decimal;
}

/**
 * Read the geo position from the EXIF data of the post's featured image.
 *
 * @param int $post_id The posts id.
 * @return array<int, string> Latitude and longitude, or an empty array if not available.
 */
function geolocation_get_featured_image_position( int $post_id ): array {
	if ( ! function_exists( 'exif_read_data' ) ) {
		return array();
	}
	$post_img_id = get_post_thumbnail_id( $post_id );
	if ( empty( $post_img_id ) || ! in_array( get_post_mime_type( $post_img_id ), array( 'image/jpeg', 'image/tiff' ), true ) ) {
		return array();
	}
	$orig_img_path = wp_get_original_image_path( $post_img_id, false );
	if ( empty( $orig_img_path ) || ! is_readable( $orig_img_path ) ) {
		return array();
	}
	// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- exif_read_data() raises warnings for images without or with broken EXIF data.
	$exif = @exif_read_data( $orig_img_path, 'GPS', true );
	if ( ! isset( $exif['GPS']['GPSLatitude'], $exif['GPS']['GPSLongitude'] ) ) {
		return array();
	}
	$latitude  = geolocation_exif_to_decimal( $exif['GPS']['GPSLatitude'], $exif['GPS']['GPSLatitudeRef'] ?? 'N' );
	$longitude = geolocation_exif_to_decimal( $exif['GPS']['GPSLongitude'], $exif['GPS']['GPSLongitudeRef'] ?? 'E' );
	if ( '' === $latitude || '' === $longitude ) {
		return array();
	}
	return array( $latitude, $longitude );
}

/**
 * Get a sanitized text value from the submitted post data.
 *
 * The nonce is verified by the caller, geolocation_save_postdata().
 *
 * @param string $key The name of the submitted field.
 * @return string
 */
function geolocation_get_posted_value( string $key ): string {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing
	return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
}

/**
 * Save the post and derive geo metadata.
 *
 * @param int $post_id The id of the post.
 * @return void
 */
function geolocation_save_postdata( int $post_id ): void {
	// Check authorization, permissions, autosave, etc.
	if ( ( ! isset( $_POST['geolocation_nonce'] ) ) ||
		( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['geolocation_nonce'] ) ), plugin_basename( __FILE__ ) ) ) ||
		( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ||
		( ( 'page' === geolocation_get_posted_value( 'post_type' ) ) && ( ! current_user_can( 'edit_page', $post_id ) ) ) ||
		( ! current_user_can( 'edit_post', $post_id ) )
	) {
		return;
	}

	geolocation_save_track( $post_id );

	$latitude        = geolocation_clean_coordinate( geolocation_get_posted_value( 'geolocation-latitude' ) );
	$longitude       = geolocation_clean_coordinate( geolocation_get_posted_value( 'geolocation-longitude' ) );
	$address         = geolocation_get_posted_value( 'geolocation-address' );
	$address_reverse = geolocation_get_posted_value( 'geolocation-address-reverse' );

	if ( '1' === geolocation_get_posted_value( 'geolocation-remove' ) && empty( $latitude ) && empty( $longitude ) ) {
		// The location has been removed in the editor.
		foreach ( array( 'geo_latitude', 'geo_longitude', 'geo_address', 'geo_address_reverse', 'geo_enabled', 'geo_public' ) as $meta_key ) {
			delete_post_meta( $post_id, $meta_key );
		}
		// Remembered, so the location of the featured image does not come back by itself,
		// and switched off, so the editor does not offer a location again on its own.
		update_post_meta( $post_id, 'geo_removed', 1 );
		update_post_meta( $post_id, 'geo_enabled', 0 );
		return;
	}

	if ( ( ( empty( $latitude ) ) || ( empty( $longitude ) ) ) && ! get_post_meta( $post_id, 'geo_removed', true ) ) {
		// check the featured image for geodata if no data was available in the post already.
		$position = geolocation_get_featured_image_position( $post_id );
		if ( ! empty( $position ) ) {
			list( $latitude, $longitude ) = $position;
		}
	}

	if ( ( ! empty( $latitude ) ) && ( ! empty( $longitude ) ) ) {
		update_post_meta( $post_id, 'geo_latitude', $latitude );
		update_post_meta( $post_id, 'geo_longitude', $longitude );
		delete_post_meta( $post_id, 'geo_removed' );

		$address_geocoded = geolocation_reverse_geocode( $latitude, $longitude );
		if ( ( '' === $address ) || ( $address === $address_reverse ) ) {
			$address = $address_geocoded;
		}
		if ( '' !== $address ) {
			update_post_meta( $post_id, 'geo_address', wp_slash( $address ) );
		}
		update_post_meta( $post_id, 'geo_address_reverse', wp_slash( $address_geocoded ) );

		update_post_meta( $post_id, 'geo_enabled', empty( geolocation_get_posted_value( 'geolocation-on' ) ) ? 0 : 1 );
		update_post_meta( $post_id, 'geo_public', empty( geolocation_get_posted_value( 'geolocation-public' ) ) ? 0 : 1 );
	} elseif ( get_post_meta( $post_id, 'geo_removed', true ) ) {
		// No location since it has been removed: keep what the author chose for "On" and "Off".
		update_post_meta( $post_id, 'geo_enabled', empty( geolocation_get_posted_value( 'geolocation-on' ) ) ? 0 : 1 );
	}
}

/**
 * Store a location which has been taken from the featured image of a post.
 *
 * Nobody has released such a location in the editor, so it is only public if the settings say so.
 *
 * @param int    $post_id The id of the post.
 * @param string $latitude The latitude.
 * @param string $longitude The longitude.
 * @return void
 */
function geolocation_store_derived_location( int $post_id, string $latitude, string $longitude ): void {
	update_post_meta( $post_id, 'geo_latitude', $latitude );
	update_post_meta( $post_id, 'geo_longitude', $longitude );
	$address = geolocation_reverse_geocode( $latitude, $longitude );
	if ( '' !== $address ) {
		update_post_meta( $post_id, 'geo_address', wp_slash( $address ) );
	}
	update_post_meta( $post_id, 'geo_address_reverse', wp_slash( $address ) );
	update_post_meta( $post_id, 'geo_enabled', 1 );
	update_post_meta( $post_id, 'geo_public', get_option( 'geolocation_image_public' ) ? 1 : 0 );
}

/**
 * Give a post without a location the one of its featured image.
 *
 * The box of the editor does this for posts saved there. This function covers every other way a post is
 * created or changed: the REST API, XML-RPC, the mobile apps, WP-CLI or other plugins.
 *
 * @param int $post_id The id of the post.
 * @return bool Whether a location has been stored.
 */
function geolocation_derive_location( int $post_id ): bool {
	$post = get_post( $post_id );
	if ( ! $post || 'post' !== $post->post_type || in_array( $post->post_status, array( 'auto-draft', 'trash' ), true ) ) {
		return false;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- only checks whether the box of the editor is being saved, which verifies its nonce itself.
	if ( isset( $_POST['geolocation_nonce'] ) ) {
		// Saved in the editor: its box decides, also when the author has just removed the location.
		return false;
	}
	if ( '' !== geolocation_clean_coordinate( get_post_meta( $post_id, 'geo_latitude', true ) ) && '' !== geolocation_clean_coordinate( get_post_meta( $post_id, 'geo_longitude', true ) ) ) {
		// A location is never overwritten.
		return false;
	}
	if ( get_post_meta( $post_id, 'geo_removed', true ) ) {
		// The author has removed the location in the editor.
		return false;
	}
	$position = geolocation_get_featured_image_position( $post_id );
	if ( empty( $position ) ) {
		return false;
	}
	geolocation_store_derived_location( $post_id, $position[0], $position[1] );
	geolocation_flush_page_markers();
	// The tiles of the new map, as pre-caching ran before the location was known.
	geolocation_precache_saved_post( $post_id );
	return true;
}

/**
 * Derive the location of a post which has been saved on any way.
 *
 * @param int $post_id The id of the post.
 * @return void
 */
function geolocation_post_saved( int $post_id ): void {
	geolocation_derive_location( $post_id );
}

/**
 * Start reading the locations of existing posts from their featured images, in the background.
 *
 * Covers the posts which have a featured image but no location, except those whose location has been removed
 * in the editor. Posts saved before version 1.18.0 outside the editor are the typical case.
 *
 * @return void
 */
function geolocation_derive_locations_start(): void {
	$post_ids = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'no_found_rows'  => true,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- runs once, in the background, when an administrator asks for it.
			'meta_query'     => array(
				'relation' => 'AND',
				array(
					'key'     => '_thumbnail_id',
					'compare' => 'EXISTS',
				),
				array(
					'key'     => 'geo_removed',
					'compare' => 'NOT EXISTS',
				),
				array(
					'relation' => 'OR',
					array(
						'key'     => 'geo_latitude',
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => 'geo_latitude',
						'value'   => '',
						'compare' => '=',
					),
				),
			),
		)
	);
	$post_ids = array_map( 'intval', $post_ids );
	wp_unschedule_hook( 'geolocation_derive_locations_batch' );
	update_option( 'geolocation_derive_queue', $post_ids, false );
	update_option(
		'geolocation_derive_status',
		array(
			'total'    => count( $post_ids ),
			'done'     => 0,
			'found'    => 0,
			'finished' => empty( $post_ids ) ? time() : 0,
		),
		false
	);
	if ( ! empty( $post_ids ) ) {
		wp_schedule_single_event( time(), 'geolocation_derive_locations_batch' );
	}
}

/**
 * Read the locations of the next posts in the queue from their featured images.
 *
 * @return void
 */
function geolocation_derive_locations_batch(): void {
	$queue  = get_option( 'geolocation_derive_queue' );
	$status = get_option( 'geolocation_derive_status' );
	if ( ! is_array( $queue ) || ! is_array( $status ) ) {
		return;
	}
	$batch     = array_splice( $queue, 0, GEOLOCATION__UPDATE_BATCH_SIZE );
	$requested = false;
	foreach ( $batch as $post_id ) {
		if ( $requested ) {
			// Respect the usage policy of the geocoding service (max. 1 request per second).
			sleep( 1 );
		}
		$requested = geolocation_derive_location( (int) $post_id );
		++$status['done'];
		$status['found'] += $requested ? 1 : 0;
	}
	if ( empty( $queue ) ) {
		$status['finished'] = time();
		delete_option( 'geolocation_derive_queue' );
	} else {
		update_option( 'geolocation_derive_queue', $queue, false );
		wp_schedule_single_event( time() + 5, 'geolocation_derive_locations_batch' );
	}
	update_option( 'geolocation_derive_status', $status, false );
}

/**
 * Describe the last run which read locations from featured images, for the settings page.
 *
 * @return string The escaped text, or an empty string if there has been no run.
 */
function geolocation_derive_status_text(): string {
	$status = get_option( 'geolocation_derive_status' );
	if ( ! is_array( $status ) || ! isset( $status['total'], $status['done'], $status['found'] ) ) {
		return '';
	}
	if ( empty( $status['finished'] ) ) {
		/* translators: 1: number of posts checked so far, 2: number of posts to check, 3: number of locations found. */
		return esc_html( sprintf( __( 'Reading the featured images in the background. Posts checked: %1$d of %2$d, locations found: %3$d.', 'geolocation' ), $status['done'], $status['total'], $status['found'] ) );
	}
	/* translators: 1: number of posts checked, 2: number of locations found. */
	return esc_html( sprintf( __( 'Last run. Posts without a location checked: %1$d, locations found: %2$d.', 'geolocation' ), $status['done'], $status['found'] ) );
}

/**
 * Derive the location when a post gets its featured image after it has been created.
 *
 * @param mixed  $meta_id The id of the meta entry; not used.
 * @param int    $post_id The id of the post.
 * @param string $meta_key The key of the meta entry.
 * @return void
 */
function geolocation_featured_image_changed( mixed $meta_id, int $post_id, string $meta_key ): void {
	if ( '_thumbnail_id' === $meta_key ) {
		geolocation_derive_location( $post_id );
	}
}

/**
 * Enqueue the scripts for the post edit tools.
 *
 * @param string $hook_suffix The current admin page.
 * @return void
 */
function geolocation_admin_enqueue( string $hook_suffix ): void {
	$post = get_post();
	if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) || ! $post || 'post' !== $post->post_type ) {
		return;
	}
	switch ( get_option( 'geolocation_provider' ) ) {
		case 'google':
			geolocation_admin_enqueue_google( $post->ID );
			break;
		case 'osm':
			geolocation_admin_enqueue_osm( $post->ID );
			break;
	}
}

/**
 * Add the version to the address of a script or style which is loaded by a script instead of WordPress.
 *
 * @param string $url The address of the file.
 * @param string $version The version of the file.
 * @return string
 */
function geolocation_versioned_url( string $url, string $version ): string {
	return add_query_arg( 'ver', rawurlencode( (string) $version ), (string) $url );
}

/**
 * Get the map settings shared by all scripts.
 *
 * @return array<string, mixed>
 */
function geolocation_get_map_settings(): array {
	return array(
		'zoom'         => (int) get_option( 'geolocation_default_zoom' ),
		'usePin'       => (bool) get_option( 'geolocation_wp_pin' ),
		'pinUrl'       => plugins_url( 'img/wp_pin.png', __FILE__ ),
		'pinShadowUrl' => plugins_url( 'img/wp_pin_shadow.png', __FILE__ ),
	);
}

/**
 * Get the map settings and the geo data of a post for the post editor's script.
 *
 * @param int $post_id The posts id.
 * @return array<string, mixed>
 */
function geolocation_get_admin_post_data( int $post_id ): array {
	return array_merge(
		geolocation_get_map_settings(),
		array(
			'latitude'       => (string) get_post_meta( $post_id, 'geo_latitude', true ),
			'longitude'      => (string) get_post_meta( $post_id, 'geo_longitude', true ),
			'address'        => (string) get_post_meta( $post_id, 'geo_address', true ),
			'addressReverse' => (string) get_post_meta( $post_id, 'geo_address_reverse', true ),
			'isPublic'       => (string) get_post_meta( $post_id, 'geo_public', true ),
			'isEnabled'      => (string) get_post_meta( $post_id, 'geo_enabled', true ),
			'trackKm'        => geolocation_format_track_length( get_post_meta( $post_id, 'geo_track_km', true ) ),
			// The author sees the whole track, visitors may see a shortened one.
			'track'          => geolocation_sanitize_track( get_post_meta( $post_id, 'geo_track', true ) ),
			'i18n'           => array(
				'locateFailed' => __( 'Your location could not be determined.', 'geolocation' ),
				'trackInvalid' => geolocation_block_text( __( 'No track was found in this file.', 'geolocation' ) ),
				/* translators: %s: the length of the track, e.g. "42 km". */
				'trackLength'  => geolocation_block_text( __( 'Track: %s', 'geolocation' ) ),
			),
		)
	);
}

/**
 * Enqueue the frontend scripts and styles of the selected provider.
 *
 * @return void
 */
function geolocation_enqueue_front(): void {
	switch ( get_option( 'geolocation_provider' ) ) {
		case 'google':
			geolocation_enqueue_front_google();
			break;
		case 'osm':
			geolocation_enqueue_front_osm();
			break;
	}
}

/**
 * Build the DIV tag of a map.
 *
 * @param mixed                           $id The suffix of the DIV's id, usually the post id.
 * @param string                          $position The location to be shown as "latitude,longitude", empty for the popup map.
 * @param array<int, array{float, float}> $track The track to be drawn on the map, as [ latitude, longitude ] pairs.
 * @param int                             $width The width of the map in pixels, 0 for the width of the settings.
 * @param int                             $height The height of the map in pixels, 0 for the height of the settings.
 * @return string The escaped HTML of the DIV.
 */
function geolocation_get_geo_div( mixed $id = null, string $position = '', array $track = array(), int $width = 0, int $height = 0 ): string {
	$width  = esc_attr( (string) ( $width >= 50 ? (int) $width : get_option( 'geolocation_map_width' ) ) );
	$height = esc_attr( (string) ( $height >= 50 ? (int) $height : get_option( 'geolocation_map_height' ) ) );
	$data   = '' === $position ? '' : ' data-geolocation="' . esc_attr( (string) $position ) . '"';
	$data  .= empty( $track ) ? '' : ' data-track="' . esc_attr( wp_json_encode( $track ) ) . '"';
	// The limit is set here, because block themes overrule the one of the stylesheet.
	return '<div id="map' . esc_attr( (string) $id ) . '" class="geolocation-map"' . $data . ' style="width:' . $width . 'px;max-width:100%;height:' . $height . 'px;"></div>';
}

/**
 * Print the DIV tag.
 *
 * @return void
 */
function geolocation_add_geo_div(): void {
	echo geolocation_get_geo_div(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in geolocation_get_geo_div().
}

/**
 * Check if the geo data of a post may be shown to the current visitor.
 *
 * The stored flags are interpreted as booleans and not compared as strings.
 *
 * @param int $post_id The id of the post to check.
 * @return boolean
 */
function geolocation_post_is_visible( int $post_id ): bool {
	$latitude  = geolocation_clean_coordinate( get_post_meta( $post_id, 'geo_latitude', true ) );
	$longitude = geolocation_clean_coordinate( get_post_meta( $post_id, 'geo_longitude', true ) );
	$on        = (bool) get_post_meta( $post_id, 'geo_enabled', true );
	$public    = (bool) get_post_meta( $post_id, 'geo_public', true );

	if ( empty( $latitude ) || empty( $longitude ) || ! $on ) {
		return false;
	}
	return $public || is_user_logged_in();
}

/**
 * Find the plugin's shortcode inside a text.
 *
 * A shortcode in square brackets may carry attributes, e.g. [geolocation cat="travel" height="400"].
 * Any other marker text is matched literally, as in former versions.
 *
 * @return string A regular expression, or an empty string if no shortcode is set.
 */
function geolocation_shortcode_regex(): string {
	$shortcode = trim( (string) get_option( 'geolocation_shortcode' ) );
	if ( '' === $shortcode ) {
		return '';
	}
	if ( preg_match( '/^\[([^\[\]\s]+)\]$/', $shortcode, $matches ) ) {
		return '/\[' . preg_quote( $matches[1], '/' ) . '(?:\s+([^\]]*))?\]/';
	}
	return '/' . preg_quote( $shortcode, '/' ) . '/';
}

/**
 * Clean the attributes of an overview map's shortcode.
 *
 * @param mixed $atts The attributes as parsed from the shortcode.
 * @return array<string, string> The supported attributes: cat, tag, width, height, zoom and route. Unused ones are empty.
 */
function geolocation_sanitize_map_atts( mixed $atts ): array {
	$atts  = is_array( $atts ) ? array_change_key_case( $atts, CASE_LOWER ) : array();
	$clean = array(
		'cat'    => '',
		'tag'    => '',
		'width'  => '',
		'height' => '',
		'zoom'   => '',
		'route'  => '',
	);
	if ( isset( $atts['category'] ) && ! isset( $atts['cat'] ) ) {
		$atts['cat'] = $atts['category'];
	}
	foreach ( array( 'cat', 'tag' ) as $key ) {
		if ( isset( $atts[ $key ] ) ) {
			$terms         = array_filter( array_map( 'trim', explode( ',', (string) $atts[ $key ] ) ), static fn ( string $term ): bool => '' !== $term );
			$clean[ $key ] = implode( ',', $terms );
		}
	}
	if ( isset( $atts['width'] ) ) {
		$width = trim( (string) $atts['width'] );
		if ( preg_match( '/^(\d{1,3})%$/', $width, $matches ) && $matches[1] >= 10 && $matches[1] <= 100 ) {
			$clean['width'] = $matches[1] . '%';
		} elseif ( preg_match( '/^(\d{2,4})(px)?$/', $width, $matches ) && $matches[1] >= 50 ) {
			$clean['width'] = (int) $matches[1] . 'px';
		}
	}
	if ( isset( $atts['height'] ) && preg_match( '/^(\d{2,4})(px)?$/', trim( (string) $atts['height'] ), $matches ) && $matches[1] >= 50 ) {
		$clean['height'] = (int) $matches[1] . 'px';
	}
	if ( isset( $atts['zoom'] ) && is_numeric( $atts['zoom'] ) ) {
		$clean['zoom'] = (string) max( 1, min( 19, (int) $atts['zoom'] ) );
	}
	if ( isset( $atts['route'] ) && in_array( strtolower( trim( (string) $atts['route'] ) ), array( '1', 'true', 'yes', 'on' ), true ) ) {
		$clean['route'] = '1';
	}
	return $clean;
}

/**
 * Resolve a comma separated list of term names, slugs or ids.
 *
 * @param string $terms The list as given in the shortcode.
 * @param string $taxonomy The taxonomy: category or post_tag.
 * @return array<int, int> The ids of the existing terms.
 */
function geolocation_get_term_ids( string $terms, string $taxonomy ): array {
	$ids = array();
	foreach ( array_filter( array_map( 'trim', explode( ',', $terms ) ), static fn ( string $term ): bool => '' !== $term ) as $term ) {
		$found = false;
		if ( ctype_digit( $term ) ) {
			$found = get_term( (int) $term, $taxonomy );
		}
		if ( ! $found || is_wp_error( $found ) ) {
			$found = get_term_by( 'slug', sanitize_title( $term ), $taxonomy );
		}
		if ( ! $found ) {
			$found = get_term_by( 'name', $term, $taxonomy );
		}
		if ( $found instanceof WP_Term ) {
			$ids[] = (int) $found->term_id;
		}
	}
	return array_values( array_unique( $ids ) );
}

/**
 * Build the query arguments for the overview map of a page.
 *
 * Only posts having coordinates are selected here. Whether a post is shown
 * is decided afterwards by geolocation_post_is_visible().
 *
 * @param array<int, int> $category_ids The ids of the categories to filter for (empty = all).
 * @param array<int, int> $tag_ids The ids of the tags to filter for (empty = all).
 * @param string          $from The first day of publication as Y-m-d (empty = no limit).
 * @param string          $to The last day of publication as Y-m-d (empty = no limit).
 * @return array<string, mixed>
 */
function geolocation_page_query_args( array $category_ids, array $tag_ids = array(), string $from = '', string $to = '' ): array {
	$args = array(
		'post_type'      => 'post',
		'posts_per_page' => -1,
		'post_status'    => 'publish',
		'no_found_rows'  => true,
		'meta_query'     => array(
			'relation' => 'AND',
			array(
				'key'     => 'geo_latitude',
				'compare' => 'EXISTS',
			),
			array(
				'key'     => 'geo_longitude',
				'compare' => 'EXISTS',
			),
		),
	);
	if ( ! empty( $category_ids ) ) {
		$args['category__in'] = array_map( 'intval', (array) $category_ids );
	}
	if ( ! empty( $tag_ids ) ) {
		$args['tag__in'] = array_map( 'intval', (array) $tag_ids );
	}
	$period = array_filter(
		array(
			'after'  => $from,
			'before' => $to,
		)
	);
	if ( ! empty( $period ) ) {
		// Both days are included, from their first to their last second.
		$args['date_query'] = array( array_merge( $period, array( 'inclusive' => true ) ) );
	}
	return $args;
}

/**
 * Diagnostic output for overview pages, only shown with ?geodebug=1 in the URL.
 *
 * @param string $category The category name taken from the custom field.
 * @param int    $category_id The resolved category id.
 * @param int    $candidates Number of posts having coordinates.
 * @param int    $shown Number of posts finally put on the map.
 * @param bool   $shortcode_found Whether the shortcode was found in the page content.
 * @return string
 */
function geolocation_page_debug( string $category, int $category_id, int $candidates, int $shown, bool $shortcode_found ): string {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only diagnostic switch.
	if ( ! isset( $_GET['geodebug'] ) ) {
		return '';
	}
	$info = array(
		'logged_in'       => is_user_logged_in(),
		'category'        => $category,
		'category_id'     => (int) $category_id,
		'shortcode_found' => (bool) $shortcode_found,
		'candidates'      => (int) $candidates,
		'shown'           => (int) $shown,
	);
	return '<pre class="geolocation-debug">GEODEBUG ' . esc_html( wp_json_encode( $info ) ) . '</pre>';
}

/**
 * Add the location to the content of a post, or the overview maps to the content of a page.
 *
 * @param mixed $content The content the location shall be displayed for. Other plugins on this filter
 *                       do not always pass text.
 * @return string
 */
function geolocation_display_location( mixed $content ): string {
	$content = is_string( $content ) ? $content : '';
	if ( is_page() ) {
		return geolocation_display_location_page( $content );
	} else {
		return geolocation_display_location_post( $content );
	}
}

/**
 * Collect the locations of all visible posts to be shown on a page's map.
 *
 * The posts can be limited by the shortcode attributes "cat" and "tag". Without a "cat"
 * attribute the page's custom field "category" (a category name) is used, as in former versions.
 * The block can also limit them to a period, see geolocation_get_period().
 * The result is cached until a post is saved or deleted, at most for one hour.
 *
 * @param array<string, string> $atts The cleaned attributes of the shortcode or the block.
 * @param bool                  $use_custom_field Whether the page's custom field "category" is used without a "cat" attribute.
 * @return array<string, mixed> The category, its id, the number of posts having coordinates and the markers.
 */
function geolocation_get_page_markers( array $atts = array(), bool $use_custom_field = true ): array {
	$categories = isset( $atts['cat'] ) ? (string) $atts['cat'] : '';
	$tags       = isset( $atts['tag'] ) ? (string) $atts['tag'] : '';
	$from       = $atts['from'] ?? '';
	$to         = $atts['to'] ?? '';
	$legacy     = false;
	if ( '' === $categories && $use_custom_field ) {
		$categories = (string) get_post_meta( (int) get_the_ID(), 'category', true );
		$legacy     = true;
	}
	// Tracks are only needed for a map showing the route.
	$tracks    = ! empty( $atts['route'] );
	$cache_key = 'geolocation_pm6_' . md5( get_option( 'geolocation_markers_version' ) . '|' . $categories . '|' . $tags . '|' . ( is_user_logged_in() ? '1' : '0' ) . ( $legacy ? '|legacy' : '' ) . ( $tracks ? '|tracks' . (int) get_option( 'geolocation_track_trim' ) : '' ) . ( geolocation_track_shows( 'figures' ) ? '' : '|nofigures' ) . ( '' !== $from . $to ? '|period' . $from . '/' . $to : '' ) );
	$result    = get_transient( $cache_key );
	if ( is_array( $result ) && isset( $result['markers'] ) ) {
		return $result;
	}

	$category_ids = geolocation_get_term_ids( $categories, 'category' );
	$tag_ids      = geolocation_get_term_ids( $tags, 'post_tag' );
	// A shortcode filter that matches no existing term must not fall back to showing all posts.
	// An unknown category in the page's custom field shows all posts, as in former versions.
	$no_match = ( ! $legacy && '' !== $categories && empty( $category_ids ) ) || ( '' !== $tags && empty( $tag_ids ) );
	$posts    = array();
	if ( ! $no_match ) {
		// The same query as get_posts() runs: without sticky posts and without filters of other plugins.
		$query = new WP_Query(
			array_merge(
				geolocation_page_query_args( $category_ids, $tag_ids, $from, $to ),
				array(
					'ignore_sticky_posts' => true,
					'suppress_filters'    => true,
				)
			)
		);
		// The featured images of all posts in two queries, instead of two queries for every post.
		update_post_thumbnail_cache( $query );
		$posts = $query->posts;
	}
	$markers = array();
	// The posts having a track, by the index of their marker.
	$with_track = array();
	foreach ( $posts as $geo_post ) {
		if ( ! geolocation_post_is_visible( $geo_post->ID ) ) {
			continue;
		}
		$marker = array(
			'lat'     => (float) geolocation_clean_coordinate( get_post_meta( $geo_post->ID, 'geo_latitude', true ) ),
			'lng'     => (float) geolocation_clean_coordinate( get_post_meta( $geo_post->ID, 'geo_longitude', true ) ),
			'url'     => (string) get_permalink( $geo_post ),
			'title'   => html_entity_decode( get_the_title( $geo_post ), ENT_QUOTES, 'UTF-8' ),
			'date'    => (string) get_the_date( '', $geo_post ),
			// Used to connect the locations in the order of the posts.
			'time'    => (int) get_post_time( 'U', true, $geo_post ),
			'image'   => (string) get_the_post_thumbnail_url( $geo_post, 'medium' ),
			// Only a manually written excerpt is used; generating one would run the content filters for every post.
			'excerpt' => has_excerpt( $geo_post ) ? wp_trim_words( wp_strip_all_tags( $geo_post->post_excerpt ), 25 ) : '',
			'length'  => geolocation_track_shows( 'figures' ) ? geolocation_format_track_length( get_post_meta( $geo_post->ID, 'geo_track_km', true ) ) : '',
		);
		if ( $tracks && '' !== (string) get_post_meta( $geo_post->ID, 'geo_track_km', true ) ) {
			$with_track[ count( $markers ) ] = $geo_post->ID;
		}
		$markers[] = $marker;
	}
	// The more tracks a map shows, the fewer positions each of them gets.
	$positions = empty( $with_track ) ? 0 : max( 50, min( GEOLOCATION__TRACK_POINTS, intdiv( GEOLOCATION__TRACK_POINTS_PAGE, count( $with_track ) ) ) );
	foreach ( $with_track as $index => $track_post_id ) {
		$track = geolocation_get_track( $track_post_id, $positions );
		if ( ! empty( $track ) ) {
			$markers[ $index ]['track'] = $track;
		}
	}
	$result = array(
		'category'    => $categories,
		'category_id' => empty( $category_ids ) ? 0 : $category_ids[0],
		'tag'         => $tags,
		'candidates'  => count( $posts ),
		'markers'     => $markers,
	);
	set_transient( $cache_key, $result, HOUR_IN_SECONDS );
	return $result;
}

/**
 * Invalidate the cached locations of the pages' maps.
 *
 * @return void
 */
function geolocation_flush_page_markers(): void {
	update_option( 'geolocation_markers_version', (string) microtime( true ) );
}

/**
 * Build the overview map for one shortcode of a page.
 *
 * @param array<string, string> $atts The cleaned shortcode attributes.
 * @param array<string, mixed>  $result The markers as returned by geolocation_get_page_markers().
 * @param int                   $number The number of the map on the page, starting with 1.
 * @param string                $map_id The id of the map's element; by default derived from the number.
 * @return string The HTML of the map, or an empty string if there is nothing to show.
 */
function geolocation_get_page_map( array $atts, array $result, int $number, string $map_id = '' ): string {
	if ( empty( $result['markers'] ) || geolocation_maps_blocked() ) {
		return '';
	}
	geolocation_enqueue_front();

	if ( '' === $map_id ) {
		$map_id = 'google' === get_option( 'geolocation_provider' ) ? 'mymap' : 'mapid';
		if ( $number > 1 ) {
			$map_id .= '-' . $number;
		}
	}
	$width  = '' !== $atts['width'] ? $atts['width'] : (int) get_option( 'geolocation_map_width_page' ) . 'px';
	$height = '' !== $atts['height'] ? $atts['height'] : (int) get_option( 'geolocation_map_height_page' ) . 'px';
	$zoom   = '' !== $atts['zoom'] ? ' data-zoom="' . esc_attr( $atts['zoom'] ) . '"' : '';
	$zoom  .= '' !== $atts['route'] ? ' data-route="1"' : '';
	return '<div id="' . esc_attr( $map_id ) . '" class="geolocation-map geolocation-page-map"' . $zoom . ' data-markers="' . esc_attr( wp_json_encode( $result['markers'] ) ) . '" style="width:' . esc_attr( $width ) . ';height:' . esc_attr( $height ) . ';"></div>';
}

/**
 * Replace every shortcode inside a page by a map showing the locations of posts.
 *
 * @param string $content The content the functionality shall be provided for.
 * @return string
 */
function geolocation_display_location_page( string $content ): string {
	$regex           = geolocation_shortcode_regex();
	$shortcode_found = '' !== $regex && 1 === preg_match( $regex, $content );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only diagnostic switch.
	$debug = isset( $_GET['geodebug'] );
	if ( ! $shortcode_found && ! $debug ) {
		return $content;
	}

	$number = 0;
	$last   = null;
	if ( $shortcode_found ) {
		$original = $content;
		$content  = preg_replace_callback(
			$regex,
			function ( $matches ) use ( &$number, &$last ) {
				// Editors may turn straight quotes into typographic ones.
				$raw  = isset( $matches[1] ) ? str_replace( array( '&#8220;', '&#8221;', '&#8243;', '&quot;', "\u{201C}", "\u{201D}", "\u{2033}" ), '"', $matches[1] ) : '';
				$atts = geolocation_sanitize_map_atts( '' === $raw ? array() : shortcode_parse_atts( $raw ) );
				$last = geolocation_get_page_markers( $atts );
				++$number;
				return geolocation_get_page_map( $atts, $last, $number );
			},
			$content
		) ?? $original;
	}
	if ( ! $debug ) {
		return $content;
	}
	if ( null === $last ) {
		$last = geolocation_get_page_markers();
	}
	return $content . geolocation_page_debug( $last['category'], $last['category_id'], $last['candidates'], count( $last['markers'] ), $shortcode_found );
}

/**
 * Replace the plugin's shortcode inside the content.
 *
 * @param string $content The content to be changed.
 * @param string $replacement The HTML to be shown instead of the shortcode.
 * @return string
 */
function geolocation_replace_shortcode( string $content, string $replacement ): string {
	$regex = geolocation_shortcode_regex();
	if ( '' === $regex ) {
		return $content;
	}
	$replaced = preg_replace_callback(
		$regex,
		function () use ( $replacement ) {
			return $replacement;
		},
		$content
	);
	// The content stays as it is if the pattern could not be applied.
	return $replaced ?? $content;
}

/**
 * Build the line shown with the location of a post, e.g. "Posted from Cologne, Germany".
 *
 * @param string $address The address of the location.
 * @param string $display How the location is shown: "plain", "link" or "map".
 * @param string $line "default", "custom" (own text before the address), "address" or "none"; anything else for the setting.
 * @param string $text The own text for "custom"; empty for the text of the setting.
 * @return string The escaped line, or an empty string if no line is shown.
 */
function geolocation_location_line( string $address, string $display, string $line = '', string $text = '' ): string {
	if ( ! in_array( $line, array( 'default', 'custom', 'address', 'none' ), true ) ) {
		$line = (string) get_option( 'geolocation_location_line' );
	}
	$text = trim( '' !== trim( $text ) ? $text : (string) get_option( 'geolocation_location_text' ) );
	// Plain text and a link need words: without a line they show the address.
	if ( 'none' === $line && 'map' !== $display ) {
		$line = 'address';
	}
	return match ( $line ) {
		'none'    => '',
		'address' => esc_html( $address ),
		'custom'  => esc_html( trim( $text . ' ' . $address ) ),
		default   => esc_html__( 'Posted from ', 'geolocation' ) . esc_html( $address ) . ( 'map' === $display ? ':' : '.' ),
	};
}

/**
 * Build the output of the location of a post.
 *
 * The scripts and styles for maps are only enqueued if a location is actually shown.
 *
 * @param WP_Post               $post The post.
 * @param string                $display How the location is shown: "plain", "link" or "map"; empty for the setting.
 * @param int                   $width The width of the map in pixels, 0 for the width of the settings.
 * @param int                   $height The height of the map in pixels, 0 for the height of the settings.
 * @param array<string, string> $track "figures", "profile" and "link": "show" or "hide" to overrule the settings for the track details
 *                      and the link to the external map; "line" and "lineText" to overrule the line with the location,
 *                      see geolocation_location_line().
 * @return string The HTML, or an empty string if the location may not be shown.
 */
function geolocation_get_location_html( WP_Post $post, string $display = '', int $width = 0, int $height = 0, array $track = array() ): string {
	if ( ! geolocation_post_is_visible( $post->ID ) ) {
		return '';
	}
	$latitude  = geolocation_clean_coordinate( get_post_meta( $post->ID, 'geo_latitude', true ) );
	$longitude = geolocation_clean_coordinate( get_post_meta( $post->ID, 'geo_longitude', true ) );
	$on        = (bool) get_post_meta( $post->ID, 'geo_enabled', true );
	$public    = (bool) get_post_meta( $post->ID, 'geo_public', true );

	$address = (string) get_post_meta( $post->ID, 'geo_address', true );
	if ( '' === $address ) {
		$address = geolocation_reverse_geocode( $latitude, $longitude );
		// Store the address at the post, so it is not looked up again.
		if ( '' !== $address ) {
			update_post_meta( $post->ID, 'geo_address', wp_slash( $address ) );
		}
	}

	$html      = '';
	$figures   = geolocation_track_shows( 'figures', isset( $track['figures'] ) ? (string) $track['figures'] : '' );
	$profile   = geolocation_track_shows( 'profile', isset( $track['profile'] ) ? (string) $track['profile'] : '' );
	$map_width = $width >= 50 ? (int) $width : (int) get_option( 'geolocation_map_width' );
	// The link which opens the location in the map service of the provider, if it is switched on.
	$show_link = geolocation_map_link_shows( isset( $track['link'] ) ? (string) $track['link'] : '' );
	if ( ! in_array( $display, array( 'plain', 'link', 'map' ), true ) ) {
		$display = (string) get_option( 'geolocation_map_display' );
	}
	if ( in_array( $display, array( 'link', 'map' ), true ) && geolocation_maps_blocked() ) {
		// Strict privacy mode without a working proxy: show the text only.
		$display = 'plain';
	}
	$posted_at = geolocation_location_line( $address, $display, (string) ( $track['line'] ?? '' ), (string) ( $track['lineText'] ?? '' ) );
	switch ( $display ) {
		case 'plain':
			$html = '<div class="geolocation-plain" id="geolocation' . $post->ID . '">' . $posted_at . '</div>' . ( $show_link ? geolocation_get_map_link( $latitude, $longitude ) : '' ) . geolocation_get_track_details( $post->ID, $figures );
			wp_enqueue_style( 'geolocation_css', plugins_url( 'style.css', __FILE__ ), array(), GEOLOCATION__VERSION, 'all' );
			break;
		case 'link':
			$html = '<div><a class="geolocation-link" href="#" id="geolocation' . $post->ID . '" data-geolocation="' . esc_attr( $latitude . ',' . $longitude ) . '" onclick="return false;">' . $posted_at . '</a></div>' . ( $show_link ? geolocation_get_map_link( $latitude, $longitude ) : '' ) . geolocation_get_track_details( $post->ID, $figures );
			// The popup map shown while hovering a location link.
			add_action( 'wp_footer', 'geolocation_add_geo_div' );
			geolocation_enqueue_front();
			break;
		case 'map':
			$html = ( '' === $posted_at ? '' : '<div class="geolocation-link" id="geolocation' . $post->ID . '">' . $posted_at . '</div>' ) . geolocation_get_geo_div( $post->ID, $latitude . ',' . $longitude, geolocation_get_track( $post->ID ), $width, $height ) . ( $show_link ? geolocation_get_map_link( $latitude, $longitude, $map_width ) : '' ) . geolocation_get_track_details( $post->ID, $figures, $profile, $map_width );
			geolocation_enqueue_front();
			break;
		case 'debug':
			$html = '<pre> $latitude: ' . esc_html( $latitude ) . '<br> $longitude: ' . esc_html( $longitude ) . '<br> $address: ' . esc_html( $address ) . '<br> $on: ' . esc_html( (string) $on ) . '<br> $public: ' . esc_html( (string) $public ) . '</pre>';
			break;
	}
	return $html;
}

/**
 * Show the location of a post according to the settings.
 *
 * @param string $content The content the functionality shall be provided for.
 * @return string
 */
function geolocation_display_location_post( string $content ): string {
	$post = get_post();
	if ( ! $post ) {
		return $content;
	}
	// The block "Post Location" shows the location wherever the author placed it.
	if ( function_exists( 'has_block' ) && has_block( 'geolocation/location', $post ) ) {
		return geolocation_replace_shortcode( $content, '' );
	}
	$html = geolocation_get_location_html( $post );
	if ( '' === $html ) {
		return geolocation_replace_shortcode( $content, '' );
	}

	switch ( (string) get_option( 'geolocation_map_position' ) ) {
		case 'before':
			$content = $html . '<br/><br/>' . geolocation_replace_shortcode( $content, '' );
			break;
		case 'after':
			$content = geolocation_replace_shortcode( $content, '' ) . '<br/><br/>' . $html;
			break;
		case 'shortcode':
			$content = geolocation_replace_shortcode( $content, $html );
			break;
	}
	return $content;
}

/**
 * Schedule the update of all posts' addresses in the background.
 *
 * @return void
 */
function geolocation_update_addresses(): void {
	wp_unschedule_hook( 'geolocation_update_addresses_batch' );
	wp_schedule_single_event( time(), 'geolocation_update_addresses_batch', array( 0 ) );
	echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Addresses are being updated in the background.', 'geolocation' ) . '</p></div>';
}

/**
 * Update the addresses of one batch of posts having geo data and schedule the next batch.
 *
 * @param int $offset The number of posts already processed.
 * @return void
 */
function geolocation_update_addresses_batch( int $offset = 0 ): void {
	$offset   = (int) $offset;
	$post_ids = get_posts(
		array(
			'post_type'      => 'post',
			'posts_per_page' => GEOLOCATION__UPDATE_BATCH_SIZE,
			'offset'         => $offset,
			'post_status'    => 'publish',
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array(
				'relation' => 'AND',
				array(
					'key'     => 'geo_latitude',
					'value'   => '0',
					'compare' => '!=',
				),
				array(
					'key'     => 'geo_longitude',
					'value'   => '0',
					'compare' => '!=',
				),
			),
		)
	);

	foreach ( $post_ids as $index => $post_id ) {
		if ( $index > 0 ) {
			// Respect the usage policy of the geocoding service (max. 1 request per second).
			sleep( 1 );
		}
		$post_latitude  = geolocation_clean_coordinate( get_post_meta( $post_id, 'geo_latitude', true ) );
		$post_longitude = geolocation_clean_coordinate( get_post_meta( $post_id, 'geo_longitude', true ) );
		if ( '' === $post_latitude || '' === $post_longitude ) {
			continue;
		}
		$post_address_new = (string) geolocation_reverse_geocode( $post_latitude, $post_longitude, true );
		if ( '' !== $post_address_new ) {
			update_post_meta( $post_id, 'geo_address', wp_slash( $post_address_new ) );
		}
	}

	if ( count( $post_ids ) === GEOLOCATION__UPDATE_BATCH_SIZE ) {
		wp_schedule_single_event( time() + 5, 'geolocation_update_addresses_batch', array( $offset + GEOLOCATION__UPDATE_BATCH_SIZE ) );
	}
}

/**
 * Build the address shown for a location from city, state and country, as far as they are known.
 *
 * @param mixed $city The name of the city of the location, as the geocoder delivered it.
 * @param mixed $state The name of the state of the location.
 * @param mixed $country The name of the country of the location.
 * @return string
 */
function geolocation_build_addresses( mixed $city, mixed $state, mixed $country ): string {
	$city    = (string) $city;
	$state   = (string) $state;
	$country = (string) $country;
	$address = '';
	if ( ( '' !== $city ) && ( '' !== $state ) && ( '' !== $country ) ) {
		$address = $city . ', ' . $state . ', ' . $country;
	} elseif ( ( '' !== $city ) && ( '' !== $state ) ) {
		$address = $city . ', ' . $state;
	} elseif ( ( '' !== $state ) && ( '' !== $country ) ) {
		$address = $state . ', ' . $country;
	} elseif ( '' !== $country ) {
		$address = $country;
	}
	return esc_html( $address );
}

/**
 * Look up the address of a position (reverse geocoding) with the selected map provider.
 *
 * @param string $latitude The latitude of the location.
 * @param string $longitude The longitude of the location.
 * @param bool   $force Whether to bypass the cached result.
 * @return string The address, or an empty string if the lookup failed.
 */
function geolocation_reverse_geocode( string $latitude, string $longitude, bool $force = false ): string {
	$cache_key = 'geolocation_rg_' . md5( get_option( 'geolocation_provider' ) . '|' . geolocation_get_site_lang() . '|' . $latitude . ',' . $longitude );
	if ( ! $force ) {
		$cached = get_transient( $cache_key );
		if ( false !== $cached ) {
			return (string) $cached;
		}
	}

	$city    = '';
	$state   = '';
	$country = '';
	switch ( get_option( 'geolocation_provider' ) ) {
		case 'google':
			$json = geolocation_pull_json_google( $latitude, $longitude );
			if ( empty( $json['results'] ) ) {
				break;
			}
			// The results are ordered from the most specific to the broadest one: the first match wins.
			foreach ( $json['results'] as $result ) {
				foreach ( $result['address_components'] as $address_part ) {
					if ( ! in_array( 'political', $address_part['types'], true ) ) {
						continue;
					}
					if ( '' === $city && in_array( 'locality', $address_part['types'], true ) ) {
						$city = $address_part['long_name'];
					} elseif ( '' === $state && in_array( 'administrative_area_level_1', $address_part['types'], true ) ) {
						$state = $address_part['long_name'];
					} elseif ( '' === $country && in_array( 'country', $address_part['types'], true ) ) {
						$country = $address_part['long_name'];
					}
				}
			}
			break;
		case 'osm':
			$json = geolocation_pull_json_osm( $latitude, $longitude );
			if ( isset( $json['address']['city'] ) ) {
				$city = $json['address']['city'];
			} elseif ( isset( $json['address']['town'] ) ) {
							$city = $json['address']['town'];
			}
			if ( isset( $json['address']['suburb'] ) ) {
				$state = $json['address']['suburb'];
			} elseif ( isset( $json['address']['municipality'] ) ) {
				$state = $json['address']['municipality'];
			}
			if ( isset( $json['address']['country'] ) ) {
				$country = $json['address']['country'];
			}
			break;
	}
	$address = geolocation_build_addresses( $city, $state, $country );
	// Keep failed lookups only for a short time, so they are retried, but not on every page view.
	set_transient( $cache_key, $address, '' === $address ? 10 * MINUTE_IN_SECONDS : MONTH_IN_SECONDS );
	return $address;
}

/**
 * Clean the given coordinates.
 *
 * @param mixed $coordinate The coordinates to be cleaned.
 * @return string
 */
function geolocation_clean_coordinate( mixed $coordinate ): string {
	$coordinate = trim( (string) $coordinate );
	if ( ! is_numeric( $coordinate ) ) {
		return '';
	}
	return (string) floatval( $coordinate );
}
