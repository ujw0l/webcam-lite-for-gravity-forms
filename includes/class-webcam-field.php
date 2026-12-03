<?php
/**
 * Gravity Forms field for a single photo.
 */

namespace Ujw0l\WebcamLite;

defined( 'ABSPATH' ) || exit;

class Webcam_Field extends \GF_Field {
	const PHOTO_PREFIX = 'data:image/jpeg;base64,';
	const MAX_BYTES = 358400;
	const MAX_EDGE = 1280;

	public $type = FIELD_TYPE;
	public $repeatable = false;
	public $duplicatable = false;

	public function get_form_editor_field_title() {
		return __( 'Webcam Lite', 'webcam-lite-for-gravity-forms' );
	}

	public function get_form_editor_inline_script_on_page_render() {
		$defaults = sprintf(
			'window.SetDefaultValues_ujw0l_webcam_lite = function (field) { field.label = %s; return field; };',
			wp_json_encode( __( 'Webcam photo', 'webcam-lite-for-gravity-forms' ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT )
		);
		$limit = <<<'JS'
gform.addFilter('gform_form_editor_can_field_be_added', function (canAdd, type) {
	if (!canAdd || type !== 'ujw0l_webcam_lite' || !GetFieldsByType([type]).length) {
		return canAdd;
	}

	const notice = document.getElementById('ujw0l-webcam-field-limit');
	if (!notice.open) {
		document.body.appendChild(notice);
		notice.querySelector('[data-close-webcam-notice]').onclick = () => notice.close();
		notice.showModal();
	}
	return false;
});
JS;

		return $defaults . "\n" . $limit;
	}

	public function get_form_editor_field_icon() {
		return 'gform-icon--image_choice';
	}

	public function get_form_editor_button() {
		return array(
			'group' => 'advanced_fields',
			'text'  => $this->get_form_editor_field_title(),
			'icon'  => $this->get_form_editor_field_icon(),
		);
	}

	public function get_form_editor_field_settings() {
		return array( 'label_setting', 'description_setting', 'admin_label_setting', 'rules_setting', 'css_class_setting', 'ujw0l_webcam_pro_options_setting' );
	}

	public function get_field_input( $form, $value = '', $entry = null ) {
		if ( $this->is_form_editor() ) {
			return '<p>' . esc_html__( 'Visitors can take or retake a single photo before submitting.', 'webcam-lite-for-gravity-forms' ) . '</p>';
		}

		if ( $this->is_entry_detail() ) {
			$markup = $this->get_value_entry_detail( $value, $entry ?: array() );
			if ( $this->is_entry_detail_edit() && \GFCommon::current_user_can_any( 'gravityforms_view_entries' ) ) {
				$markup .= sprintf( '<input type="hidden" name="input_%d" value="%s">', absint( $this->id ), esc_attr( self::validated_photo( $value ) ) );
			}
			return $markup;
		}

		if ( ! $this->is_first_camera( $form ) ) {
			return '';
		}

		$photo = self::validated_photo( $value );
		$input_id = $this->get_first_input_id( $form );
		$open_label = $photo ? __( 'Retake photo', 'webcam-lite-for-gravity-forms' ) : __( 'Open camera', 'webcam-lite-for-gravity-forms' );
		$messages = array(
			'open'        => __( 'Open camera', 'webcam-lite-for-gravity-forms' ),
			'retake'      => __( 'Retake photo', 'webcam-lite-for-gravity-forms' ),
			'opening'     => __( 'Waiting for camera access…', 'webcam-lite-for-gravity-forms' ),
			'unavailable' => __( 'Camera access requires a secure page and a supported browser.', 'webcam-lite-for-gravity-forms' ),
			'denied'      => __( 'Allow camera access in your browser, then try again.', 'webcam-lite-for-gravity-forms' ),
			'missing'     => __( 'No camera found. Connect or enable a camera and try again.', 'webcam-lite-for-gravity-forms' ),
			'failed'      => __( 'Could not start the camera. Close other apps using it and try again.', 'webcam-lite-for-gravity-forms' ),
			'capture'     => __( 'Could not take the photo. Try again.', 'webcam-lite-for-gravity-forms' ),
			'saved'       => __( 'Photo ready to submit.', 'webcam-lite-for-gravity-forms' ),
			'removed'     => __( 'Photo removed.', 'webcam-lite-for-gravity-forms' ),
		);

		ob_start();
		?>
		<div class="ginput_container ujw0l-webcam-lite" data-ujw0l-webcam="<?php echo esc_attr( wp_json_encode( $messages ) ); ?>" data-max-bytes="<?php echo esc_attr( self::MAX_BYTES ); ?>" data-max-edge="<?php echo esc_attr( self::MAX_EDGE ); ?>" data-state="<?php echo $photo ? 'review' : 'idle'; ?>">
			<input data-photo type="hidden" name="input_<?php echo esc_attr( $this->id ); ?>" value="<?php echo esc_attr( $photo ); ?>">
			<div class="ujw0l-webcam-stage">
				<div class="ujw0l-webcam-empty" data-empty <?php echo $photo ? 'hidden' : ''; ?>>
					<span class="ujw0l-webcam-icon-tile" aria-hidden="true"><span class="ujw0l-webcam-icon"></span></span>
					<p><?php esc_html_e( 'Allow camera access when prompted.', 'webcam-lite-for-gravity-forms' ); ?></p>
				</div>
				<video data-video autoplay muted playsinline hidden></video>
				<?php if ( $photo ) : ?>
					<img data-preview src="<?php echo esc_attr( $photo ); ?>" alt="<?php esc_attr_e( 'Captured photo', 'webcam-lite-for-gravity-forms' ); ?>">
				<?php else : ?>
					<img data-preview alt="<?php esc_attr_e( 'Captured photo', 'webcam-lite-for-gravity-forms' ); ?>" hidden>
				<?php endif; ?>
			</div>
			<div class="ujw0l-webcam-actions">
				<button type="button" class="gform-theme-no-framework ujw0l-webcam-button ujw0l-webcam-primary" id="<?php echo esc_attr( $input_id ); ?>" data-open aria-label="<?php echo esc_attr( $open_label ); ?>"><?php echo esc_html( $open_label ); ?></button>
				<button type="button" class="gform-theme-no-framework ujw0l-webcam-button ujw0l-webcam-primary" data-capture hidden disabled><span class="ujw0l-webcam-shutter" aria-hidden="true"></span><?php esc_html_e( 'Take photo', 'webcam-lite-for-gravity-forms' ); ?></button>
				<button type="button" class="gform-theme-no-framework ujw0l-webcam-button ujw0l-webcam-secondary" data-cancel hidden><?php esc_html_e( 'Close camera', 'webcam-lite-for-gravity-forms' ); ?></button>
				<button type="button" class="gform-theme-no-framework ujw0l-webcam-button ujw0l-webcam-secondary" data-remove <?php echo $photo ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove photo', 'webcam-lite-for-gravity-forms' ); ?></button>
			</div>
			<p class="ujw0l-webcam-status" data-status role="status" aria-atomic="true"><?php echo $photo ? esc_html( $messages['saved'] ) : ''; ?></p>
			<noscript><?php esc_html_e( 'Enable JavaScript to take a photo.', 'webcam-lite-for-gravity-forms' ); ?></noscript>
		</div>
		<?php
		return ob_get_clean();
	}

	public function is_value_submission_empty( $form_id ) {
		// Let validation distinguish a missing photo from an invalid payload, including arrays.
		$value = rgpost( 'input_' . $this->id );
		return null === $value || '' === $value;
	}

	public function validate( $value, $form ) {
		if ( ! $this->is_first_camera( $form ) ) {
			return;
		}

		if ( null === $value || '' === $value ) {
			if ( ! $this->isRequired ) {
				return;
			}
			$message = __( 'Take a photo before submitting.', 'webcam-lite-for-gravity-forms' );
		} elseif ( ! self::validated_photo( $value ) ) {
			$message = __( 'The photo is invalid or too large. Please take another photo.', 'webcam-lite-for-gravity-forms' );
		} else {
			return;
		}

		$this->failed_validation = true;
		$this->validation_message = esc_html( $message );
	}

	public function set_required_error( $value, $require_complex_message = false ) {
		if ( ! $require_complex_message ) {
			$this->failed_validation = true;
			$this->validation_message = esc_html( $this->errorMessage ?: __( 'Take a photo before submitting.', 'webcam-lite-for-gravity-forms' ) );
		}
	}

	public function get_value_save_entry( $value, $form, $input_name, $lead_id, $lead ) {
		return $this->is_first_camera( $form ) ? self::validated_photo( $value ) : '';
	}

	public function get_value_entry_detail( $value, $entry = array(), $use_text = false, $format = 'html', $media = 'screen' ) {
		if ( 'html' !== $format || 'screen' !== $media || ! $this->is_entry_detail() || ! \GFCommon::current_user_can_any( 'gravityforms_view_entries' ) ) {
			return self::photo_status( $value );
		}

		$photo = self::validated_photo( $value );
		if ( ! $photo ) {
			return '';
		}

		// Only the validated JPEG data URI is embedded. The photo has no public file URL.
		return sprintf(
			'<img src="%1$s" alt="%2$s" width="320" style="height:auto;max-width:100%%" decoding="async"><br><a href="%1$s" download="webcam-photo.jpg">%3$s</a>',
			esc_attr( $photo ),
			esc_attr__( 'Submitted webcam photo', 'webcam-lite-for-gravity-forms' ),
			esc_html__( 'Download photo', 'webcam-lite-for-gravity-forms' )
		);
	}

	public function get_value_entry_list( $value, $entry, $field_id, $columns, $form ) {
		return esc_html( self::photo_status( $value ) );
	}

	public function get_value_export( $entry, $input_id = '', $use_text = false, $is_csv = false ) {
		return self::photo_status( rgar( $entry, $input_id ?: $this->id ) );
	}

	public function get_value_merge_tag( $value, $input_id, $entry, $form, $modifier, $raw_value, $url_encode, $esc_html, $format, $nl2br ) {
		$status = self::photo_status( $raw_value );
		return parent::get_value_merge_tag( $status, $input_id, $entry, $form, $modifier, $status, $url_encode, $esc_html, $format, $nl2br );
	}

	private function is_first_camera( $form ) {
		foreach ( $form['fields'] as $field ) {
			if ( FIELD_TYPE === $field->type ) {
				return (int) $field->id === (int) $this->id;
			}
		}
		return false;
	}

	private static function photo_status( $value ) {
		return self::validated_photo( $value ) ? __( 'Photo submitted', 'webcam-lite-for-gravity-forms' ) : '';
	}

	private static function validated_photo( $value ) {
		$prefix_length = strlen( self::PHOTO_PREFIX );
		if ( ! is_string( $value ) || strlen( $value ) > $prefix_length + 4 * ceil( self::MAX_BYTES / 3 ) || 0 !== strpos( $value, self::PHOTO_PREFIX ) ) {
			return '';
		}

		$base64 = substr( $value, $prefix_length );
		$bytes = base64_decode( $base64, true );
		if ( false === $bytes || strlen( $bytes ) > self::MAX_BYTES || base64_encode( $bytes ) !== $base64 || "\xFF\xD9" !== substr( $bytes, -2 ) ) {
			return '';
		}

		// Malformed JPEG headers can emit an E_NOTICE while probing the dimensions.
		$size = @getimagesizefromstring( $bytes ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( ! $size || IMAGETYPE_JPEG !== $size[2] || min( $size[0], $size[1] ) < 1 || max( $size[0], $size[1] ) > self::MAX_EDGE ) {
			return '';
		}

		return $value;
	}
}
