<?php
/**
 * PHPUnit bootstrap: loads the plugin with minimal stubs of the WordPress API.
 *
 * Only the functions needed to load the plugin files and to run its pure
 * helper functions are stubbed, no WordPress installation is required.
 *
 * @package geolocation
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals, Squiz.Commenting.FunctionComment.Missing, Generic.CodeAnalysis.UnusedFunctionParameter.Found

$GLOBALS['geolocation_test_options']   = array();
$GLOBALS['geolocation_test_logged_in'] = false;
$GLOBALS['geolocation_test_post_meta'] = array();
$GLOBALS['geolocation_test_filters']   = array();
$GLOBALS['geolocation_test_plugins']   = array();

function plugin_dir_path( $file ) {
	return dirname( $file ) . '/';
}

function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	return true;
}

function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	return true;
}

function plugin_basename( $file ) {
	return basename( dirname( $file ) ) . '/' . basename( $file );
}

function register_activation_hook( $file, $callback ) {
}

function register_uninstall_hook( $file, $callback ) {
}

function get_option( $name, $default_value = false ) {
	return isset( $GLOBALS['geolocation_test_options'][ $name ] ) ? $GLOBALS['geolocation_test_options'][ $name ] : $default_value;
}

function is_user_logged_in() {
	return $GLOBALS['geolocation_test_logged_in'];
}

function get_post_meta( $post_id, $key = '', $single = false ) {
	return isset( $GLOBALS['geolocation_test_post_meta'][ $post_id ][ $key ] ) ? $GLOBALS['geolocation_test_post_meta'][ $post_id ][ $key ] : '';
}

function update_post_meta( $post_id, $key, $value ) {
	$GLOBALS['geolocation_test_post_meta'][ $post_id ][ $key ] = $value;
	return true;
}

function delete_post_meta( $post_id, $key ) {
	unset( $GLOBALS['geolocation_test_post_meta'][ $post_id ][ $key ] );
	return true;
}

function get_post( $post_id = null ) {
	return isset( $GLOBALS['geolocation_test_posts'][ $post_id ] ) ? (object) $GLOBALS['geolocation_test_posts'][ $post_id ] : null;
}

function get_post_thumbnail_id( $post_id = null ) {
	return 0;
}

function wp_slash( $value ) {
	return $value;
}

function get_locale() {
	return 'en_US';
}

function get_transient( $name ) {
	return isset( $GLOBALS['geolocation_test_transients'][ $name ] ) ? $GLOBALS['geolocation_test_transients'][ $name ] : false;
}

function set_transient( $name, $value, $expiration = 0 ) {
	$GLOBALS['geolocation_test_transients'][ $name ] = $value;
	return true;
}

function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_attr( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function sanitize_title( $title ) {
	return strtolower( trim( preg_replace( '/[^A-Za-z0-9]+/', '-', (string) $title ), '-' ) );
}

function current_user_can( $capability, $object_id = 0 ) {
	return ! in_array( $object_id, isset( $GLOBALS['geolocation_test_read_only'] ) ? $GLOBALS['geolocation_test_read_only'] : array(), true );
}

function apply_filters( $hook, $value ) {
	return array_key_exists( $hook, $GLOBALS['geolocation_test_filters'] ) ? $GLOBALS['geolocation_test_filters'][ $hook ] : $value;
}

function is_plugin_active( $plugin ) {
	return in_array( $plugin, $GLOBALS['geolocation_test_plugins'], true );
}

function plugins_url( $path = '', $plugin = '' ) {
	return 'https://example.org/wp-content/plugins/geolocation/' . ltrim( $path, '/' );
}

function wp_verify_nonce( $nonce, $action = -1 ) {
	return 'valid' === $nonce && 'bulk-posts' === $action;
}

function wp_unslash( $value ) {
	return $value;
}

function sanitize_text_field( $text ) {
	return trim( (string) $text );
}

function __( $text, $domain = 'default' ) {
	return $text;
}

function update_option( $name, $value ) {
	$GLOBALS['geolocation_test_options'][ $name ] = $value;
	return true;
}

function esc_html__( $text, $domain = 'default' ) {
	return esc_html( $text );
}

function wp_date( $format, $timestamp = null ) {
	return gmdate( $format, $timestamp ?? time() );
}

require_once dirname( __DIR__ ) . '/geolocation.php';
require_once dirname( __DIR__ ) . '/geolocation-map-provider-osm.php';
