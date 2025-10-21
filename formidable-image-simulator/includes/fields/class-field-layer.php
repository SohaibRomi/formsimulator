<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( 'FrmFieldType' ) ) {
	class FIS_Field_Layer extends FrmFieldType {
		public $type = 'fis_layer';

		protected function field_settings_for_type() {
			$settings = parent::field_settings_for_type();
			$settings['fis_overlay'] = true; // Overlay image attachment ID
			$settings['multiple']    = false; // Single image per layer
			return $settings;
		}

		public function get_field_name( $field ) {
			return 'Simulator Layer';
		}

		public function get_field_type_settings() {
			return array(
				'in_section' => true, // only meaningful inside canvas/section
			);
		}

		public function front_field_input( $args, $shortcode_atts ) {
			$field = $args['field'];
			$overlay_id = isset( $field['fis_overlay'] ) ? absint( $field['fis_overlay'] ) : 0;
			$overlay_url = $overlay_id ? wp_get_attachment_image_url( $overlay_id, 'full' ) : '';

			// This field does not render a visible input itself; it contributes a layer to nearest canvas container.
			// We output a placeholder <div> with data attributes. Frontend JS will read it and move into the canvas.
			$attrs = [
				'class'          => 'fis-layer',
				'data-src'       => esc_url( $overlay_url ),
				'data-field-id'  => absint( $field['id'] ),
			];

			$attr_html = '';
			foreach ( $attrs as $k => $v ) {
				$attr_html .= sprintf( ' %s="%s"', esc_attr( $k ), esc_attr( $v ) );
			}

			return '<div' . $attr_html . ' style="display:none"></div>';
		}

		public function field_settings( $field, $display, $values ) {
			$overlay_id  = isset( $field['fis_overlay'] ) ? absint( $field['fis_overlay'] ) : 0;
			$overlay_url = $overlay_id ? wp_get_attachment_image_url( $overlay_id, 'thumbnail' ) : '';
			?>
			<div class="fis-setting">
				<label><?php esc_html_e( 'Layer Image', 'formidable-image-simulator' ); ?></label>
				<div class="fis-media-picker" data-target="fis_overlay">
					<button type="button" class="button fis-select-media" data-field="fis_overlay"><?php esc_html_e( 'Select Image', 'formidable-image-simulator' ); ?></button>
					<input type="hidden" name="field_options[fis_overlay_<?php echo esc_attr( $field['id'] ); ?>]" value="<?php echo esc_attr( $overlay_id ); ?>" />
					<div class="fis-media-preview"><?php if ( $overlay_url ) echo '<img src="' . esc_url( $overlay_url ) . '" style="max-width:100px;height:auto;" />'; ?></div>
				</div>
			</div>
			<p class="description"><?php esc_html_e( 'Use Formidable conditional logic to control visibility of this layer.', 'formidable-image-simulator' ); ?></p>
			<?php
		}
	}
}
