<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( 'FrmFieldType' ) ) {
	class FIS_Field_Canvas extends FrmFieldType {
		public $type = 'fis_canvas';

		protected function field_settings_for_type() {
			$settings = parent::field_settings_for_type();
			$settings['fis_background'] = true; // Background image attachment ID
			$settings['fis_width']      = true; // Desired width (px)
			$settings['fis_height']     = true; // Desired height (px)
			$settings['fis_upload']     = true; // Upload merged image to Media Library
			$settings['fis_title']      = true; // Base file title for uploaded image
			$settings['multiple']       = false; // No multiple values
			return $settings;
		}

		public function get_field_name( $field ) {
			return 'Canvas Background';
		}

		public function get_field_type_settings() {
			return array(
				'in_section' => true,
			);
		}

		public function front_field_input( $args, $shortcode_atts ) {
			$field = $args['field'];
			$bg_id = isset( $field['fis_background'] ) ? absint( $field['fis_background'] ) : 0;
			$width = isset( $field['fis_width'] ) ? absint( $field['fis_width'] ) : 0;
			$height = isset( $field['fis_height'] ) ? absint( $field['fis_height'] ) : 0;

			$bg_url = $bg_id ? wp_get_attachment_image_url( $bg_id, 'full' ) : '';
			$upload = ! empty( $field['fis_upload'] ) ? 1 : 0;
			$title  = isset( $field['fis_title'] ) ? sanitize_title( $field['fis_title'] ) : '';

			$attrs = [
				'class'          => 'fis-canvas',
				'data-bg'        => esc_url( $bg_url ),
				'data-width'     => $width,
				'data-height'    => $height,
				'data-field-id'  => absint( $field['id'] ),
				'data-upload'    => $upload,
				'data-title'     => $title,
			];

			$attr_html = '';
			foreach ( $attrs as $k => $v ) {
				$attr_html .= sprintf( ' %s="%s"', esc_attr( $k ), esc_attr( $v ) );
			}

			// Container which will hold <img> background and layer <img>s.
			// Hidden input to store merged result base64 if needed.
			ob_start();
			?>
			<div<?php echo $attr_html; ?>></div>
			<input type="hidden" name="item_meta[<?php echo esc_attr( $field['id'] ); ?>]" class="fis-merged" value="" />
			<?php
			return ob_get_clean();
		}

		public function field_settings( $field, $display, $values ) {
			$bg_id = isset( $field['fis_background'] ) ? absint( $field['fis_background'] ) : 0;
			$width = isset( $field['fis_width'] ) ? absint( $field['fis_width'] ) : '';
			$height = isset( $field['fis_height'] ) ? absint( $field['fis_height'] ) : '';
			$upload = ! empty( $field['fis_upload'] );
			$title  = isset( $field['fis_title'] ) ? sanitize_text_field( $field['fis_title'] ) : '';
			$bg_url = $bg_id ? wp_get_attachment_image_url( $bg_id, 'thumbnail' ) : '';
			?>
			<div class="fis-setting">
				<label><?php esc_html_e( 'Background Image', 'formidable-image-simulator' ); ?></label>
				<div class="fis-media-picker" data-target="fis_background">
					<button type="button" class="button fis-select-media" data-field="fis_background"><?php esc_html_e( 'Select Image', 'formidable-image-simulator' ); ?></button>
					<input type="hidden" name="field_options[fis_background_<?php echo esc_attr( $field['id'] ); ?>]" value="<?php echo esc_attr( $bg_id ); ?>" />
					<div class="fis-media-preview"><?php if ( $bg_url ) echo '<img src="' . esc_url( $bg_url ) . '" style="max-width:100px;height:auto;" />'; ?></div>
				</div>
			</div>
			<div class="fis-setting">
				<label><?php esc_html_e( 'Canvas Width (px)', 'formidable-image-simulator' ); ?></label>
				<input type="number" min="0" name="field_options[fis_width_<?php echo esc_attr( $field['id'] ); ?>]" value="<?php echo esc_attr( $width ); ?>" />
			</div>
			<div class="fis-setting">
				<label><?php esc_html_e( 'Canvas Height (px)', 'formidable-image-simulator' ); ?></label>
				<input type="number" min="0" name="field_options[fis_height_<?php echo esc_attr( $field['id'] ); ?>]" value="<?php echo esc_attr( $height ); ?>" />
			</div>
			<div class="fis-setting">
				<label>
					<input type="checkbox" name="field_options[fis_upload_<?php echo esc_attr( $field['id'] ); ?>]" value="1" <?php checked( $upload ); ?> />
					<?php esc_html_e( 'Upload merged image to Media Library on submit', 'formidable-image-simulator' ); ?>
				</label>
			</div>
			<div class="fis-setting">
				<label><?php esc_html_e( 'Merged Image Title (optional)', 'formidable-image-simulator' ); ?></label>
				<input type="text" name="field_options[fis_title_<?php echo esc_attr( $field['id'] ); ?>]" value="<?php echo esc_attr( $title ); ?>" placeholder="merged-image" />
			</div>
			<?php
		}
	}
}
