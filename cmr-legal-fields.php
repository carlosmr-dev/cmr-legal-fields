<?php
/**
 * Plugin Name: CMR Legal Fields
 * Description: Reuse business details in reviewed legal pages with shortcodes.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Carlos Martínez Romero
 * Author URI: https://carlosmr.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: cmr-legal-fields
 * Domain Path: /languages
 */

namespace CarlosMR\cmr_legal_fields;

defined( 'ABSPATH' ) || exit;

add_action( 'init', static function () {
    // Bundled Spanish translations also work in standalone ZIP installs.
    load_plugin_textdomain( 'cmr-legal-fields', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}, 0 );

function fields() {
    return array( 'name' => __('Legal name', 'cmr-legal-fields'), 'tax' => __('Tax ID', 'cmr-legal-fields'), 'address' => __('Address', 'cmr-legal-fields'), 'email' => __('Email', 'cmr-legal-fields'), 'phone' => __('Phone', 'cmr-legal-fields'), 'domain' => __('Domain', 'cmr-legal-fields') );
}

function allowed() {
    return current_user_can( 'manage_options' ) && current_user_can( 'manage_options' ) ;
}

function options() {
    return (array) get_option( 'cmr_legal_fields', array() );
}

add_action( 'admin_menu', static function () {
    if ( ! allowed() ) return;
    add_options_page( 'CMR Legal Fields', __('Legal details', 'cmr-legal-fields'), 'manage_options', 'cmr-legal-fields', static function () {
        if ( ! allowed() ) return;
        $o = options();
        echo '<div class="wrap"><h1>CMR Legal Fields</h1>';
        if ( isset( $_GET['saved'] ) ) echo '<div class="notice notice-success"><p>' . esc_html( __('Saved.', 'cmr-legal-fields') ) . '</p></div>';
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="cmr_legal_fields">';
        wp_nonce_field( 'cmr_legal_fields' );
        echo '<p>' . esc_html( __('Only enter public information.', 'cmr-legal-fields') ) . '</p>';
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
    update_option( 'cmr_legal_fields', $next, false );
    wp_safe_redirect( admin_url( 'options-general.php?page=cmr-legal-fields&saved=1' ) );
    exit;
} );

add_shortcode( 'cmr_legal', static function ( $atts ) {
    $key = $atts['field'] ?? 'name';
    if ( ! isset( fields()[$key] ) ) return '';
    $value = options()[$key] ?? '';
    if ( '' === $value && current_user_can( 'edit_pages' ) ) return esc_html( __('Missing field', 'cmr-legal-fields') . ': ' . fields()[$key] );
    return esc_html( $value );
} );
