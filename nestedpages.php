<?php
/*
Plugin Name: Nested Pages
Plugin URI: https://hookandfilter.com/plugins/nested-pages/?utm_source=wp-nested-pages&utm_medium=plugin&utm_campaign=plugin-info&utm_content=plugin-uri
Description: Provides an intuitive drag and drop interface for managing pages in the Wordpress admin, while enhancing quick edit. Includes an auto-generated menu to match the nested interface, support for all post types and more.
Version: 3.4.0
Tested up to: 7.2
Author: Hook & Filter
Author URI: https://hookandfilter.com/?utm_source=wp-nested-pages&utm_medium=plugin&utm_campaign=plugin-info&utm_content=author-uri
Text Domain: wp-nested-pages
Domain Path: /languages/
License: GPLv2 or later.
Copyright: Hook & Filter
*/

/*  Copyright 2026 Hook & Filter  (email : support@hookandfilter.com)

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
    
/**
* Check Wordpress and PHP versions before instantiating plugin
*/
register_activation_hook( __FILE__, 'nestedpages_check_versions' );

/**
* The versions Nested Pages needs. Returns the message to show when this site is older, or null.
* Keep this file free of PHP 8 syntax, so older PHP can show the message.
*/
function nestedpages_version_error( $wp = '3.8', $php = '8.0' ) {
    global $wp_version;
    if ( version_compare( PHP_VERSION, $php, '<' ) ) return sprintf( 'Nested Pages requires PHP %s or later. This site runs PHP %s.', $php, PHP_VERSION );
    if ( version_compare( $wp_version, $wp, '<' ) ) return sprintf( 'Nested Pages requires WordPress %s or later. This site runs WordPress %s.', $wp, $wp_version );
    return null;
}

/**
* On activation: refuse, with the message
*/
function nestedpages_check_versions() {
    $error = nestedpages_version_error();
    if ( !$error ) return;
    if ( function_exists( 'deactivate_plugins' ) ) deactivate_plugins( plugin_basename( __FILE__ ) );
    wp_die( '<p>' . esc_html( $error ) . '</p>', 'Plugin Activation Error', array( 'response' => 200, 'back_link' => true ) );
}

if ( nestedpages_version_error() ) :
    // Already active on a site that's too old (PHP was downgraded, or the plugin was copied
    // in): don't start, and tell administrators why. The front end keeps working.
    add_action( 'admin_notices', function() {
        if ( !current_user_can( 'activate_plugins' ) ) return;
        echo '<div class="notice notice-error"><p>' . esc_html( nestedpages_version_error() ) . ' ' . esc_html__( 'It isn’t running until the site is updated.', 'wp-nested-pages' ) . '</p></div>';
    } );
elseif( !class_exists('Bootstrap') ) :
    define('NESTEDPAGES_DIR', __DIR__);
    define('NESTEDPAGES_URI', __FILE__);

    require_once(NESTEDPAGES_DIR . '/vendor/autoload.php');
    require_once(NESTEDPAGES_DIR . '/app/NestedPages.php');
    NestedPages::init();
endif;