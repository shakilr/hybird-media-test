<?php
/**
 * Plugin Name: Property Listings Manager
 * Version: 1.0
 * Author: Shakil ur Rehman
 * Text Domain: hybirdmedia_propery_listing
 */

if ( ! defined( 'ABSPATH' )  ) exit;

define( 'HYBIRDMEDIA_PROPERTY_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'HYBIRDMEDIA_PROPERTY_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'HYBIRDMEDIA_PROPERTY_TEXTDOMAIN', 'hybirdmedia_propery_listing' );

/* Includes */
require_once HYBIRDMEDIA_PROPERTY_PLUGIN_DIR . '/includes/admin.php';
require_once HYBIRDMEDIA_PROPERTY_PLUGIN_DIR . '/includes/public.php';
require_once HYBIRDMEDIA_PROPERTY_PLUGIN_DIR . '/includes/ajax.php';

/* Activation flush */
function hmw_activate() {
    flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'hmw_activate' );

function hmw_deactivate() {
    flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'hmw_deactivate' );

function hybirdmedia_Property_Public()
{

  $plugin = new hybirdmedia_Property_Public();
  $plugin->run();
}
hybirdmedia_Property_Public();