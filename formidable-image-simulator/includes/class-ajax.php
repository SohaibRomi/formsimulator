<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FIS_Ajax {
	public static function register() {
		add_action( 'wp_ajax_fis_upload_merged', [ __CLASS__, 'upload_merged' ] );
		add_action( 'wp_ajax_nopriv_fis_upload_merged', [ __CLASS__, 'upload_merged' ] );
	}

	public static function upload_merged() {
		check_ajax_referer( 'fis-merge', 'nonce' );

		$base64 = isset( $_POST['image_base64'] ) ? wp_unslash( $_POST['image_base64'] ) : '';
		$title  = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : 'merged-image';

		if ( empty( $base64 ) || strpos( $base64, 'data:image' ) !== 0 ) {
			wp_send_json_error( [ 'message' => __( 'Invalid image data.', 'formidable-image-simulator' ) ], 400 );
		}

		// Decode base64 data
		$parts = explode( ',', $base64 );
		$data  = base64_decode( end( $parts ) );
		if ( ! $data ) {
			wp_send_json_error( [ 'message' => __( 'Unable to decode image.', 'formidable-image-simulator' ) ], 400 );
		}

		// Prepare upload
		$upload = wp_upload_bits( $title . '-' . time() . '.png', null, $data );
		if ( $upload['error'] ) {
			FIS_Logger::error( 'Upload failed', [ 'error' => $upload['error'] ] );
			wp_send_json_error( [ 'message' => __( 'Upload failed.', 'formidable-image-simulator' ) ], 500 );
		}

		$filetype = wp_check_filetype( $upload['file'], null );
		$attachment = [
			'post_mime_type' => $filetype['type'],
			'post_title'     => sanitize_file_name( $title ),
			'post_content'   => '',
			'post_status'    => 'inherit',
		];
		$attach_id = wp_insert_attachment( $attachment, $upload['file'] );
		if ( is_wp_error( $attach_id ) ) {
			FIS_Logger::error( 'Insert attachment failed', [ 'error' => $attach_id->get_error_message() ] );
			wp_send_json_error( [ 'message' => __( 'Attachment failed.', 'formidable-image-simulator' ) ], 500 );
		}

		require_once ABSPATH . 'wp-admin/includes/image.php';
		$attach_data = wp_generate_attachment_metadata( $attach_id, $upload['file'] );
		wp_update_attachment_metadata( $attach_id, $attach_data );

		wp_send_json_success( [
			'attachment_id' => $attach_id,
			'url'           => wp_get_attachment_url( $attach_id ),
		] );
	}
}
