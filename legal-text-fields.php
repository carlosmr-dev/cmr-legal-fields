<?php
/**
 * Plugin Name: Legal Text Fields
 * Description: Reuse business details in reviewed legal pages with shortcodes.
 * Version: 1.0.1
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Carlos Martínez Romero
 * Author URI: https://carlosmr.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: legal-text-fields
 * Domain Path: /languages
 */

namespace CarlosMR\cmr_legal_fields;

defined( 'ABSPATH' ) || exit;

add_action( 'init', static function () {
    // WordPress 6.8+ discovers Domain Path. Older standalone ZIPs need an es_ES fallback.
    if ( version_compare( get_bloginfo( 'version' ), '6.8', '>=' ) || 'es_ES' !== determine_locale() ) return;
    if ( is_textdomain_loaded( 'legal-text-fields' ) || is_readable( WP_LANG_DIR . '/plugins/legal-text-fields-es_ES.mo' ) ) return;
    load_textdomain( 'legal-text-fields', __DIR__ . '/languages/legal-text-fields-es_ES.mo' );
}, 0 );

function fields() {
    return array( 'name' => __('Legal name', 'legal-text-fields'), 'tax' => __('Tax ID', 'legal-text-fields'), 'address' => __('Address', 'legal-text-fields'), 'email' => __('Email', 'legal-text-fields'), 'phone' => __('Phone', 'legal-text-fields'), 'domain' => __('Domain', 'legal-text-fields') );
}

function allowed() {
    return current_user_can( 'manage_options' ) && current_user_can( 'manage_options' ) ;
}

function options() {
    return (array) get_option( 'cmr_legal_fields', array() );
}

add_action( 'admin_menu', static function () {
    if ( ! allowed() ) return;
    add_options_page( 'Legal Text Fields', __('Legal details', 'legal-text-fields'), 'manage_options', 'cmr-legal-fields', static function () {
        if ( ! allowed() ) return;
        $o = options();
        echo '<div class="wrap"><h1>Legal Text Fields</h1>';
        $notice = 'cmr_legal_fields_saved_' . get_current_user_id();
        if ( get_transient( $notice ) ) {
            delete_transient( $notice );
            echo '<div class="notice notice-success"><p>' . esc_html( __('Saved.', 'legal-text-fields') ) . '</p></div>';
        }
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="cmr_legal_fields">';
        wp_nonce_field( 'cmr_legal_fields' );
        echo '<p>' . esc_html( __('Only enter public information.', 'legal-text-fields') ) . '</p>';
        foreach ( fields() as $key => $label ) {
            echo '<p><label>' . esc_html( $label ) . '<br><input class="regular-text" type="' . ( 'email' === $key ? 'email' : 'text' ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $o[$key] ?? '' ) . '"></label> <code>[cmr_legal field="' . esc_html( $key ) . '"]</code></p>';
        }
        submit_button();
        echo '</form></div>';
    } );
} );

add_action( 'admin_post_cmr_legal_fields', static function () {
    if ( ! allowed() ) wp_die( 403 );
    check_admin_referer( 'cmr_legal_fields' );
    $input = wp_unslash( $_POST );
    $next = array();
    foreach ( fields() as $key => $label ) {
        $next[$key] = 'email' === $key ? sanitize_email( $input[$key] ?? '' ) : sanitize_text_field( $input[$key] ?? '' );
    }
    if ( ! update_option( 'cmr_legal_fields', $next, false ) && get_option( 'cmr_legal_fields' ) !== $next ) {
        wp_die( esc_html( __('Could not save settings.', 'legal-text-fields') ) );
    }
    set_transient( 'cmr_legal_fields_saved_' . get_current_user_id(), 1, MINUTE_IN_SECONDS );
    wp_safe_redirect( admin_url( 'options-general.php?page=cmr-legal-fields' ) );
    exit;
} );

add_shortcode( 'cmr_legal', static function ( $atts ) {
    $key = $atts['field'] ?? 'name';
    if ( ! isset( fields()[$key] ) ) return '';
    $value = options()[$key] ?? '';
    if ( '' === $value && current_user_can( 'edit_pages' ) ) return esc_html( __('Missing field', 'legal-text-fields') . ': ' . fields()[$key] );
    return esc_html( $value );
} );
