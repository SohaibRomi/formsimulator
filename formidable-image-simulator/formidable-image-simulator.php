<?php
/**
 * Plugin Name: Formidable Image Simulator (Canvas + Layers)
 * Description: Adds Canvas Background and Simulator Layer field types for Formidable Forms. Renders responsive layered images and merges them client-side on submit.
 * Version: 1.0.0
 * Author: Your Company
 * Text Domain: formidable-image-simulator
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Constants.
define( 'FIS_PLUGIN_FILE', __FILE__ );
define( 'FIS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'FIS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Simple PSR-4-ish autoloader for this plugin namespace.
spl_autoload_register( function ( $class ) {
	if ( strpos( $class, 'FIS_' ) !== 0 ) {
		return;
	}
	$map = array(
		'FIS_Plugin'                 => 'includes/class-plugin.php',
		'FIS_Logger'                 => 'includes/class-logger.php',
		'FIS_Ajax'                   => 'includes/class-ajax.php',
		'FIS_Field_Canvas'           => 'includes/fields/class-field-canvas.php',
		'FIS_Field_Layer'            => 'includes/fields/class-field-layer.php',
	);
	if ( isset( $map[ $class ] ) ) {
		$path = FIS_PLUGIN_DIR . $map[ $class ];
		if ( file_exists( $path ) ) {
			require_once $path;
		}
	}
} );

/**
 * Bootstrap plugin.
 */
add_action( 'plugins_loaded', function () {
	load_plugin_textdomain( 'formidable-image-simulator', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

	// Guard: Ensure Formidable is active.
	if ( ! class_exists( 'FrmAppHelper' ) ) {
		add_action( 'admin_notices', function () {
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html__( 'Formidable Forms plugin is required for Formidable Image Simulator.', 'formidable-image-simulator' )
			);
		} );
		return;
	}

	// Initialize core services.
	try {
		FIS_Plugin::instance();
	} catch ( Exception $e ) {
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			FIS_Logger::error( 'Plugin bootstrap failed: ' . $e->getMessage(), [ 'trace' => $e->getTraceAsString() ] );
		}
	}
} );

// Activation: basic checks.
register_activation_hook( __FILE__, function () {
	if ( ! class_exists( 'FrmAppHelper' ) ) {
		deactivate_plugins( plugin_basename( __FILE__ ) );
		wp_die( esc_html__( 'Formidable Forms must be installed and active before activating this add-on.', 'formidable-image-simulator' ) );
	}
} );
