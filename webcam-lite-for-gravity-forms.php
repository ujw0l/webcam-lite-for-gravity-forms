<?php
/**
 * Plugin Name: Webcam Lite for Gravity Forms
 * Description: Add one webcam field per form and save the latest photo with each Gravity Forms entry.
 * Version: 1.0.4
 * Requires at least: 6.8
 * Requires PHP: 7.4
 * Author: Ujwol Bastakoti
 * Author URI: https://profiles.wordpress.org/ujw0l/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: webcam-lite-for-gravity-forms
 */

namespace Ujw0l\WebcamLite;

defined( 'ABSPATH' ) || exit;

const FIELD_TYPE = 'ujw0l_webcam_lite';
const VERSION = '1.0.4';
const MIN_GRAVITY_FORMS = '2.9';

add_action( 'gform_loaded', __NAMESPACE__ . '\\register_field', 10 );
add_action( 'admin_notices', __NAMESPACE__ . '\\dependency_notice' );
add_action( 'gform_field_standard_settings', __NAMESPACE__ . '\\render_pro_options' );
add_action( 'gform_enqueue_scripts', __NAMESPACE__ . '\\enqueue_camera', 10, 1 );
add_filter( 'gform_form_update_meta', __NAMESPACE__ . '\\limit_webcam_fields', 10, 3 );

function gravity_forms_ready() {
	return class_exists( 'GF_Fields' ) && class_exists( 'GF_Field' ) &&
		class_exists( 'GFForms' ) && version_compare( \GFForms::$version, MIN_GRAVITY_FORMS, '>=' );
}

function register_field() {
	if ( gravity_forms_ready() ) {
		require_once __DIR__ . '/includes/class-webcam-field.php';
		\GF_Fields::register( new Webcam_Field() );
	}
}

function dependency_notice() {
	if ( ! current_user_can( 'activate_plugins' ) || gravity_forms_ready() ) {
		return;
	}

	echo '<div class="notice notice-warning"><p>' .
		esc_html__( 'Webcam Lite requires Gravity Forms 2.9 or later. Install and activate Gravity Forms to use the Webcam Lite field.', 'webcam-lite-for-gravity-forms' ) .
		'</p></div>';
}

function render_pro_options( $position ) {
	if ( -1 !== $position ) {
		return;
	}
	?>
	<li class="field_setting ujw0l_webcam_pro_options_setting">
		<strong><?php esc_html_e( 'Need more than one photo?', 'webcam-lite-for-gravity-forms' ); ?></strong>
		<p><?php esc_html_e( 'Explore these separately sold add-ons.', 'webcam-lite-for-gravity-forms' ); ?></p>
		<ul>
			<li><?php esc_html_e( 'Webcam for Gravity Forms adds separate webcam fields to the same form.', 'webcam-lite-for-gravity-forms' ); ?></li>
			<li><?php esc_html_e( 'Multi Image Webcam for Gravity Forms saves several photos from one webcam in a single field.', 'webcam-lite-for-gravity-forms' ); ?></li>
			<li><?php esc_html_e( 'Multi Image Cam for Gravity Forms saves several photos and lets visitors switch between available cameras.', 'webcam-lite-for-gravity-forms' ); ?></li>
		</ul>
		<p><a href="https://gfaddon.ujwolb.com.np/"><?php esc_html_e( 'Compare webcam add-ons', 'webcam-lite-for-gravity-forms' ); ?></a></p>
	</li>
	<?php
}

function enqueue_camera( $form ) {
	foreach ( $form['fields'] as $field ) {
		if ( FIELD_TYPE === $field->type ) {
			wp_enqueue_style( 'ujw0l-webcam-lite', plugins_url( 'assets/camera.css', __FILE__ ), array(), VERSION );
			wp_enqueue_script( 'ujw0l-webcam-lite', plugins_url( 'assets/camera.js', __FILE__ ), array(), VERSION, true );
			return;
		}
	}
}

/** Keep the first Webcam Lite field when saving or importing a form. */
function limit_webcam_fields( $form, $form_id, $meta_name ) {
	if ( 'display_meta' !== $meta_name || empty( $form['fields'] ) ) {
		return $form;
	}

	$found = false;
	$fields = array();
	foreach ( $form['fields'] as $field ) {
		$type = is_object( $field ) ? $field->type : ( $field['type'] ?? '' );
		if ( FIELD_TYPE === $type ) {
			if ( $found ) {
				continue;
			}
			$found = true;

			// Imported metadata can carry settings that the field editor does not expose.
			if ( is_object( $field ) ) {
				$field->conditionalLogic = null;
			} else {
				$field['conditionalLogic'] = null;
			}
		}
		$fields[] = $field;
	}

	$form['fields'] = $fields;
	return $form;
}
