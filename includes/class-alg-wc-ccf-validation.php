<?php
/**
 * Custom Checkout Fields for WooCommerce - Validation Class
 *
 * Checks the answers on the server when the order is placed.
 *
 * @version 2.0.0
 * @since   2.0.0
 *
 * @author  Algoritmika Ltd.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_CCF_Validation' ) ) :

class Alg_WC_CCF_Validation {

	/**
	 * Constructor.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function __construct() {
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate_checkout' ), 10, 2 );
	}

	/**
	 * validate_checkout.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function validate_checkout( $data, $errors ) {
		if ( ! ( $form = alg_wc_ccf_get_posted_form() ) ) {
			return;
		}
		$frontend = alg_wc_custom_checkout_fields()->frontend;
		for ( $i = 1; $i <= apply_filters( 'alg_wc_ccf_total_fields', 1 ); $i++ ) {
			if ( 'yes' !== alg_wc_ccf_get_field_option( 'enabled', $i, 'no' ) || ! $frontend->is_submitted( $i ) ) {
				continue;
			}
			$section = alg_wc_ccf_get_field_option( 'section', $i, 'billing' );
			if ( 'shipping' === $section && empty( $data['ship_to_different_address'] ) ) {
				continue; // The customer did not see this field
			}
			foreach ( array_keys( $frontend->get_field_data( $i ) ) as $key ) {
				$field_id = $section . '_' . $key;
				$message  = $this->validate_value( ( isset( $form[ $field_id ] ) ? $form[ $field_id ] : '' ), $i, $field_id, $form );
				if ( '' !== $message ) {
					$errors->add( $field_id . '_validation', $message, array( 'id' => $field_id ) );
				}
			}
		}
	}

	/**
	 * validate_value.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 *
	 * @return  string Error message, or an empty string.
	 */
	function validate_value( $value, $i, $field_id = '', $form = array() ) {
		$message = '';
		if ( '' !== $value && array() !== $value && 'yes' === alg_wc_ccf_get_option( 'validate_answers', 'no' ) && apply_filters( 'alg_wc_ccf_do_check_type', true, $i, $field_id ) ) {
			$message = $this->check_type( $value, $i );
		}
		return apply_filters( 'alg_wc_ccf_validate_value', $message, $value, $i, $field_id, $form );
	}

	/**
	 * check_type.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function check_type( $value, $i ) {

		$type  = alg_wc_ccf_get_field_option( 'type', $i, 'text' );
		$label = '<strong>' . esc_html( wp_strip_all_tags( alg_wc_ccf_get_field_option( 'label', $i, '' ) ) ) . '</strong>';

		if ( is_array( $value ) !== ( 'multiselect' === $type ) ) {
			/* Translators: %s: Field label. */
			return sprintf( __( '%s is not valid.', 'custom-checkout-fields-for-woocommerce' ), $label );
		}

		// Max length
		$max_length = (int) alg_wc_ccf_get_field_option( 'maxlength', $i, 0 );
		if ( $max_length > 0 && ! is_array( $value ) && in_array( $type, array( 'text', 'textarea', 'password', 'email', 'tel', 'search', 'url' ), true ) && mb_strlen( str_replace( "\r\n", "\n", $value ) ) > $max_length ) {
			/* Translators: %1$s: Field label, %2$d: Number of characters. */
			return sprintf( _n( '%1$s can have at most %2$d character.', '%1$s can have at most %2$d characters.', $max_length, 'custom-checkout-fields-for-woocommerce' ), $label, $max_length );
		}

		switch ( $type ) {

			case 'number':
			case 'range':
				$min = alg_wc_ccf_get_field_option( 'min', $i, '' );
				$max = alg_wc_ccf_get_field_option( 'max', $i, '' );
				if ( ! is_numeric( $value ) ) {
					/* Translators: %s: Field label. */
					return sprintf( __( '%s must be a number.', 'custom-checkout-fields-for-woocommerce' ), $label );
				}
				if ( is_numeric( $min ) && (float) $value < (float) $min ) {
					/* Translators: %1$s: Field label, %2$s: Number. */
					return sprintf( __( '%1$s must be %2$s or more.', 'custom-checkout-fields-for-woocommerce' ), $label, esc_html( $min ) );
				}
				if ( is_numeric( $max ) && (float) $value > (float) $max ) {
					/* Translators: %1$s: Field label, %2$s: Number. */
					return sprintf( __( '%1$s must be %2$s or less.', 'custom-checkout-fields-for-woocommerce' ), $label, esc_html( $max ) );
				}
				break;

			case 'email':
				if ( ! is_email( $value ) ) {
					/* Translators: %s: Field label. */
					return sprintf( __( '%s is not a valid email address.', 'custom-checkout-fields-for-woocommerce' ), $label );
				}
				break;

			case 'url':
				if ( ! preg_match( '#^https?://[^\s/.]+\.[^\s]+$#i', $value ) ) {
					/* Translators: %s: Field label. */
					return sprintf( __( '%s is not a valid web address. It must start with https:// or http://.', 'custom-checkout-fields-for-woocommerce' ), $label );
				}
				break;

			case 'select':
			case 'multiselect':
			case 'radio':
				if ( 'radio' !== $type && 'yes' === alg_wc_ccf_get_field_option( 'type_select_select2', $i, 'no' ) && 'yes' === alg_wc_ccf_get_field_option( 'type_select_select2_is_tagging', $i, 'no' ) ) {
					break; // Customers can add their own options
				}
				$options = array_map( 'strval', array_keys( alg_wc_ccf_get_select_options( alg_wc_ccf_get_field_option( 'type_select_options', $i, '' ) ) ) );
				if ( array_diff( array_map( 'trim', array_map( 'strval', (array) $value ) ), $options ) ) {
					/* Translators: %s: Field label. */
					return sprintf( __( 'Please choose one of the options for %s.', 'custom-checkout-fields-for-woocommerce' ), $label );
				}
				break;

			case 'datepicker':
				$date = alg_wc_ccf_parse_date( $value, $i );
				if ( '' === $date || ( $date && alg_wc_ccf_is_date_excluded( $date, $i ) ) ) {
					/* Translators: %s: Field label. */
					return sprintf( __( 'Please choose another day for %s.', 'custom-checkout-fields-for-woocommerce' ), $label );
				}
				break;

		}

		return '';

	}

}

endif;

return new Alg_WC_CCF_Validation();
