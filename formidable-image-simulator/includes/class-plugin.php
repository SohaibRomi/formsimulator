<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FIS_Plugin {
	private static $instance;

	public static function instance() {
		if ( ! isset( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->hooks();
	}

	private function hooks() {
        // Register custom fields with Formidable.
        $this->register_fields();

		// Enqueue public assets when a form is present.
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_frontend' ] );

		// Enqueue admin assets in Formidable builder.
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin' ] );

		// AJAX for uploading merged image to Media Library.
		FIS_Ajax::register();
	}

	public function register_fields() {
		// Field classes must extend FrmFieldType for full integration.
		if ( ! class_exists( 'FrmFieldType' ) ) {
			return;
		}

		require_once FIS_PLUGIN_DIR . 'includes/fields/class-field-canvas.php';
		require_once FIS_PLUGIN_DIR . 'includes/fields/class-field-layer.php';

        // Register via filter hooks used by Formidable to discover custom fields (free & pro).
        $register_cb = function ( $fields ) {
            $fields['fis_canvas'] = 'FIS_Field_Canvas';
            $fields['fis_layer']  = 'FIS_Field_Layer';
            return $fields;
        };
        add_filter( 'frm_available_fields', $register_cb );
        add_filter( 'frm_pro_available_fields', $register_cb );
	}

	public function enqueue_frontend() {
		// Only enqueue when Formidable forms exist on the page.
		if ( ! function_exists( 'frm_has_form_shortcode' ) ) {
			return;
		}

		// Conservative enqueue: load on all frontend, small footprint.
		wp_register_style( 'fis-styles', FIS_PLUGIN_URL . 'assets/css/fis.css', [], '1.0.0' );
		wp_register_script( 'fis-frontend', FIS_PLUGIN_URL . 'assets/js/frontend.js', [ 'jquery' ], '1.0.0', true );

		wp_localize_script( 'fis-frontend', 'FIS_DATA', [
			'ajax_url'     => admin_url( 'admin-ajax.php' ),
			'nonce'        => wp_create_nonce( 'fis-merge' ),
			'i18n'         => [
				'upload_failed' => __( 'Failed to upload merged image.', 'formidable-image-simulator' ),
			],
		] );

		wp_enqueue_style( 'fis-styles' );
		wp_enqueue_script( 'fis-frontend' );
	}

	public function enqueue_admin( $hook ) {
		// Load only on Formidable builder screens if possible.
        if ( function_exists( 'wp_enqueue_media' ) ) {
            wp_enqueue_media();
        }
		wp_register_script( 'fis-admin', FIS_PLUGIN_URL . 'assets/js/admin.js', [ 'jquery' ], '1.0.0', true );
		wp_localize_script( 'fis-admin', 'FIS_ADMIN', [
			'i18n' => [
				'choose_image' => __( 'Choose Image', 'formidable-image-simulator' ),
				'use_image'    => __( 'Use this image', 'formidable-image-simulator' ),
			],
		] );
		wp_enqueue_script( 'fis-admin' );
	}
}
