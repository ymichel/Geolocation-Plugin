<?php
/**
 * Settings
 *
 * This is the plugin specific settings functionality.
 *
 * @category Components
 * @package geolocation
 * @author Yann Michel <yann@michelpunkt.de>
 * @license GPLv2+
 */

/**
 * Initialize the available languages for this plugin.
 *
 * @return void
 */
function geolocation_languages_init(): void {
	$plugin_rel_path = basename( __DIR__ ) . '/languages/'; /* Relative to WP_PLUGIN_DIR */
	load_plugin_textdomain( 'geolocation', false, $plugin_rel_path );
}

/**
 * Get the active language for the site this plugin is running at.
 *
 * @return string
 */
function geolocation_get_site_lang(): string {
	$language = substr( get_locale(), 0, 2 );
	return $language;
}

/**
 * Get all settings of this plugin including their type, sanitizing and default value.
 *
 * @return array<string, array{string, string, string|null}>
 */
function geolocation_get_settings_definition(): array {
	return array(
		'geolocation_map_width'            => array( 'integer', 'absint', '450' ),
		'geolocation_map_height'           => array( 'integer', 'absint', '200' ),
		'geolocation_default_zoom'         => array( 'integer', 'absint', '16' ),
		'geolocation_map_position'         => array( 'string', 'geolocation_sanitize_position', 'after' ),
		'geolocation_map_display'          => array( 'string', 'geolocation_sanitize_display', 'map' ),
		'geolocation_location_line'        => array( 'string', 'geolocation_sanitize_location_line', 'default' ),
		'geolocation_location_text'        => array( 'string', 'sanitize_text_field', null ),
		'geolocation_wp_pin'               => array( 'string', 'sanitize_text_field', null ),
		'geolocation_map_link'             => array( 'string', 'sanitize_text_field', null ),
		'geolocation_map_link_notice'      => array( 'string', 'sanitize_text_field', null ),
		'geolocation_image_public'         => array( 'string', 'sanitize_text_field', null ),
		'geolocation_derive_locations'     => array( 'string', 'sanitize_text_field', null ),
		'geolocation_convert_shortcodes'   => array( 'string', 'sanitize_text_field', null ),
		'geolocation_google_maps_api_key'  => array( 'string', 'sanitize_text_field', null ),
		'geolocation_updateAddresses'      => array( 'string', 'sanitize_text_field', null ),
		'geolocation_map_width_page'       => array( 'integer', 'absint', '600' ),
		'geolocation_map_height_page'      => array( 'integer', 'absint', '300' ),
		'geolocation_provider'             => array( 'string', 'geolocation_sanitize_provider', 'osm' ),
		'geolocation_shortcode'            => array( 'string', 'sanitize_text_field', '[geolocation]' ),
		'geolocation_track_trim'           => array( 'integer', 'absint', null ),
		'geolocation_track_figures'        => array( 'string', 'geolocation_sanitize_switch', null ),
		'geolocation_track_profile'        => array( 'string', 'geolocation_sanitize_switch', null ),
		'geolocation_osm_use_proxy'        => array( 'string', 'sanitize_text_field', null ),
		'geolocation_osm_strict_privacy'   => array( 'string', 'sanitize_text_field', null ),
		'geolocation_osm_precache_on_save' => array( 'string', 'geolocation_sanitize_precache_switch', null ),
		'geolocation_osm_tiles_url'        => array( 'string', 'sanitize_text_field', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png' ),
		'geolocation_osm_nominatim_url'    => array( 'string', 'geolocation_sanitize_url', 'https://nominatim.openstreetmap.org/' ),
	);
}

/**
 * Register all needed settings for this plugin.
 *
 * @return void
 */
function geolocation_register_settings(): void {
	foreach ( geolocation_get_settings_definition() as $name => $definition ) {
		register_setting(
			'geolocation-settings-group',
			$name,
			array(
				'type'              => $definition[0],
				'sanitize_callback' => $definition[1],
			)
		);
	}
}

/**
 * Only allow the supported map providers to be stored.
 *
 * @param mixed $value The submitted provider.
 * @return string
 */
function geolocation_sanitize_provider( mixed $value ): string {
	// Google Maps needs a stored API key. The key is saved before the provider, so removing the key
	// on the settings page switches to OpenStreetMap with the same click.
	return 'google' === $value && '' !== (string) get_option( 'geolocation_google_maps_api_key' ) ? 'google' : 'osm';
}

/**
 * Check whether Google Maps is offered on this website.
 *
 * Google Maps is no longer developed further. It stays available for websites which use it:
 * as long as an API key is stored.
 *
 * @return bool
 */
function geolocation_google_available(): bool {
	return '' !== (string) get_option( 'geolocation_google_maps_api_key' );
}

/**
 * Only allow the supported positions to be stored.
 *
 * @param mixed $value The submitted position.
 * @return string
 */
function geolocation_sanitize_position( mixed $value ): string {
	return in_array( $value, array( 'before', 'after', 'shortcode' ), true ) ? $value : 'after';
}

/**
 * Only allow the supported display modes to be stored.
 *
 * @param mixed $value The submitted display mode.
 * @return string
 */
function geolocation_sanitize_display( mixed $value ): string {
	return in_array( $value, array( 'plain', 'link', 'map', 'debug' ), true ) ? $value : 'map';
}

/**
 * Only allow the supported lines with the location to be stored.
 *
 * @param mixed $value The submitted line: "default", "custom", "address" or "none".
 * @return string
 */
function geolocation_sanitize_location_line( mixed $value ): string {
	return in_array( $value, array( 'default', 'custom', 'address', 'none' ), true ) ? $value : 'default';
}

/**
 * Store a switch which is on by default as "1" or "0", so "off" differs from "never saved".
 *
 * @param mixed $value The submitted value.
 * @return string
 */
function geolocation_sanitize_switch( mixed $value ): string {
	return '0' === (string) $value || '' === (string) $value ? '0' : '1';
}

/**
 * Store the switch for pre-caching on save, which is not part of the settings form while pre-caching is not possible.
 *
 * A missing field then must not switch it off.
 *
 * @param mixed $value The submitted value, null if the field has not been submitted.
 * @return string
 */
function geolocation_sanitize_precache_switch( mixed $value ): string {
	if ( null === $value ) {
		return '0' === (string) get_option( 'geolocation_osm_precache_on_save' ) ? '0' : '1';
	}
	return geolocation_sanitize_switch( $value );
}

/**
 * Sanitize a URL setting.
 *
 * @param mixed $value The submitted URL.
 * @return string
 */
function geolocation_sanitize_url( mixed $value ): string {
	return esc_url_raw( (string) $value );
}

/**
 * Unregister all settings for this plugin.
 *
 * @return void
 */
function geolocation_unregister_settings(): void {
	foreach ( array_keys( geolocation_get_settings_definition() ) as $name ) {
		unregister_setting( 'geolocation-settings-group', $name );
	}
}

/**
 * Apply all default settings for this plugin.
 *
 * @return void
 */
function geolocation_default_settings(): void {
	foreach ( geolocation_get_settings_definition() as $name => $definition ) {
		if ( null !== $definition[2] && ! get_option( $name ) ) {
			update_option( $name, $definition[2] );
		}
		// Every option has to exist: reading a missing one costs a database query on each page view.
		// Switches are on by default; an empty value would be stored as switched off.
		add_option( $name, in_array( $definition[1], array( 'geolocation_sanitize_switch', 'geolocation_sanitize_precache_switch' ), true ) ? '1' : '' );
	}
	add_option( 'geolocation_markers_version', '' );
	update_option( 'geolocation_updateAddresses', false );
	update_option( 'geolocation_derive_locations', false );
	update_option( 'geolocation_convert_shortcodes', false );
}

/**
 * Delete all settings stored for this plugin.
 *
 * @return void
 */
function geolocation_delete_settings(): void {
	foreach ( array_keys( geolocation_get_settings_definition() ) as $name ) {
		delete_option( $name );
	}
	delete_option( 'geolocation_version' );
	delete_option( 'geolocation_markers_version' );
	delete_option( 'geolocation_precache_status' );
	delete_option( 'geolocation_derive_queue' );
	delete_option( 'geolocation_derive_status' );
	delete_option( 'geolocation_convert_status' );
	geolocation_delete_legacy_settings();
}

/**
 * Delete settings of former versions which are not used anymore.
 *
 * @return void
 */
function geolocation_delete_legacy_settings(): void {
	delete_option( 'geolocation_osm_leaflet_js_url' );
	delete_option( 'geolocation_osm_leaflet_css_url' );
}

/**
 * Apply defaults and clean up once after the plugin has been updated.
 *
 * @return void
 */
function geolocation_maybe_upgrade(): void {
	if ( GEOLOCATION__VERSION === get_option( 'geolocation_version' ) ) {
		return;
	}
	// Google Maps without an API key is not offered any more: such a website uses OpenStreetMap from now on.
	if ( '' === (string) get_option( 'geolocation_google_maps_api_key' ) ) {
		update_option( 'geolocation_provider', 'osm' );
	}
	geolocation_default_settings();
	geolocation_delete_legacy_settings();
	update_option( 'geolocation_version', GEOLOCATION__VERSION );
}

/**
 * Delete the addresses derived by this plugin, the tracks of the posts and the cached lookups.
 *
 * The coordinates of the posts are kept as they are standard geo data.
 *
 * @return void
 */
function geolocation_delete_addresses(): void {
	global $wpdb;
	delete_post_meta_by_key( 'geo_address' );
	delete_post_meta_by_key( 'geo_address_reverse' );
	delete_post_meta_by_key( 'geo_removed' );
	delete_metadata( 'user', 0, 'geolocation_google_notice_hidden', '', true );
	delete_post_meta_by_key( 'geo_track' );
	delete_post_meta_by_key( 'geo_track_km' );
	delete_post_meta_by_key( 'geo_track_ele' );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- there is no API to delete transients by prefix.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_geolocation_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_geolocation_' ) . '%'
		)
	);
}

/**
 * Activate the plugin and set defaults.
 *
 * @return void
 */
function geolocation_activate(): void {
	geolocation_default_settings();
}

/**
 * Unregister this plugin and clean up.
 *
 * @return void
 */
function geolocation_uninstall(): void {
	wp_unschedule_hook( 'geolocation_update_addresses_batch' );
	wp_unschedule_hook( 'geolocation_derive_locations_batch' );
	wp_unschedule_hook( 'geolocation_precache_batch' );
	wp_unschedule_hook( 'geolocation_precache_post' );
	geolocation_unregister_settings();
	geolocation_delete_settings();
	geolocation_delete_addresses();
}

/**
 * Add the settings page to the options menu.
 *
 * @return void
 */
function geolocation_add_settings(): void {
	require_once GEOLOCATION__PLUGIN_DIR . 'geolocation-settings-page.php';
	$hook_suffix = add_options_page( __( 'Geolocation Plugin Settings', 'geolocation' ), 'Geolocation', 'manage_options', 'geolocation.php', 'geolocation_settings_page' );
	if ( $hook_suffix ) {
		add_action( 'load-' . $hook_suffix, 'geolocation_add_help_tab' );
	}
}
