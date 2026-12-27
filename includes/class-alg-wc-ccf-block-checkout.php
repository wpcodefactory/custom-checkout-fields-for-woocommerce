<?php
/**
 * Custom Checkout Fields for WooCommerce - Block Checkout Class
 *
 * Shows the fields on the checkout block with the "Additional Checkout Fields" of WooCommerce, and saves the answers the same way as the classic checkout.
 *
 * @version 2.0.0
 * @since   2.0.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_CCF_Block_Checkout' ) ) :

class Alg_WC_CCF_Block_Checkout {

	/**
	 * Start of the field ID on the block checkout.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	const PREFIX = 'alg-wc-ccf/field-';

	/**
	 * Constructor.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function __construct() {
		if ( 'yes' !== alg_wc_ccf_get_option( 'block_checkout', 'no' ) ) {
			return;
		}
		add_action( 'woocommerce_init',                                  array( $this, 'register_fields' ) );
		add_action( 'woocommerce_validate_additional_field',             array( $this, 'validate' ), 10, 3 );
		add_action( 'woocommerce_store_api_checkout_order_processed',    array( $this, 'save' ), 5 );
		foreach ( array( 'billing', 'shipping', 'order' ) as $section ) {
			add_filter( 'woocommerce_admin_' . $section . '_fields',     array( $this, 'remove_admin_fields' ), PHP_INT_MAX );
		}
	}

	/**
	 * is_available.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	static function is_available() {
		return function_exists( 'woocommerce_register_additional_checkout_field' );
	}

	/**
	 * is_block_checkout_page.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	static function is_block_checkout_page() {
		$page_id = wc_get_page_id( 'checkout' );
		return ( $page_id > 0 && has_block( 'woocommerce/checkout', $page_id ) );
	}

	/**
	 * get_block_type.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	static function get_block_type( $i ) {
		$types = array(
			'text'     => 'text',
			'email'    => 'text',
			'tel'      => 'text',
			'url'      => 'text',
			'number'   => 'text',
			'search'   => 'text',
			'select'   => 'select',
			'radio'    => 'select',
			'checkbox' => 'checkbox',
		);
		$type = alg_wc_ccf_get_field_option( 'type', $i, 'text' );
		return ( isset( $types[ $type ] ) ? $types[ $type ] : '' );
	}

	/**
	 * get_reason.
	 *
	 * A field with a condition or a price that the checkout block can not follow is left out: shown to everybody, it would be wrong.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 *
	 * @return  string Why the field can not be shown on the block checkout, or an empty string.
	 */
	static function get_reason( $i ) {
		$reason = '';
		if ( '' === self::get_block_type( $i ) ) {
			$reason = __( 'the checkout block does not have this field type', 'custom-checkout-fields-for-woocommerce' );
		} elseif ( 'select' === self::get_block_type( $i ) && ! array_filter( array_keys( alg_wc_ccf_get_select_options( alg_wc_ccf_get_field_option( 'type_select_options', $i, '' ) ) ), 'strlen' ) ) {
			$reason = __( 'the field has no options to choose from', 'custom-checkout-fields-for-woocommerce' );
		} elseif ( '' === trim( wp_strip_all_tags( alg_wc_ccf_get_field_option( 'label', $i, '' ) ) ) ) {
			$reason = __( 'the checkout block needs a label', 'custom-checkout-fields-for-woocommerce' );
		} elseif ( 'no' !== alg_wc_ccf_get_field_option( 'duplicate', $i, 'no' ) ) {
			$reason = __( 'the checkout block can not repeat a field for each product', 'custom-checkout-fields-for-woocommerce' );
		} elseif ( apply_filters( 'alg_wc_ccf_is_fee_field', ( 0 != alg_wc_ccf_get_field_option( 'fee_value', $i, 0 ) ), $i ) ) {
			$reason = __( 'fees work on the classic checkout only', 'custom-checkout-fields-for-woocommerce' );
		} elseif (
			array_filter( array_map( function ( $option ) use ( $i ) {
				return alg_wc_ccf_get_field_option( $option, $i, '' );
			}, array( 'categories_in', 'tags_in', 'products_in', 'shipping_classes_in', 'virtual_products', 'downloadable_products', 'countries', 'visibility_by_field' ) ) ) ||
			alg_wc_ccf_get_field_option( 'min_cart_amount', $i, 0 ) > 0 ||
			alg_wc_ccf_get_field_option( 'max_cart_amount', $i, 0 ) > 0
		) {
			$reason = __( 'visibility options work on the classic checkout only, except for user roles', 'custom-checkout-fields-for-woocommerce' );
		}
		return apply_filters( 'alg_wc_ccf_block_checkout_reason', $reason, $i );
	}

	/**
	 * is_block_field.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	static function is_block_field( $i ) {
		return (
			$i >= 1 && $i <= apply_filters( 'alg_wc_ccf_total_fields', 1 ) &&
			'yes' === alg_wc_ccf_get_field_option( 'enabled', $i, 'no' ) &&
			'' === self::get_reason( $i )
		);
	}

	/**
	 * register_fields.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function register_fields() {
		if ( ! self::is_available() ) {
			return;
		}
		$fields = array();
		for ( $i = 1; $i <= apply_filters( 'alg_wc_ccf_total_fields', 1 ); $i++ ) {
			$user_roles = alg_wc_ccf_get_field_option( 'user_roles_in', $i, array() );
			if ( self::is_block_field( $i ) && ( empty( $user_roles ) || is_admin() || alg_wc_ccf_is_user_role( $user_roles ) ) ) {
				$fields[ $i ] = (float) alg_wc_ccf_get_field_option( 'priority', $i, 200 );
			}
		}
		asort( $fields );
		foreach ( array_keys( $fields ) as $i ) {
			$label = html_entity_decode( trim( wp_strip_all_tags( alg_wc_ccf_get_field_option( 'label', $i, '' ) ) ), ENT_QUOTES, 'UTF-8' );
			$type  = self::get_block_type( $i );
			$field = array(
				'id'                         => self::PREFIX . $i,
				'label'                      => $label,
				'location'                   => 'order',
				'type'                       => $type,
				'required'                   => ( 'yes' === alg_wc_ccf_get_field_option( 'required', $i, 'no' ) ),
				'show_in_order_confirmation' => false, // Printed by `Alg_WC_CCF_Order_Details`, with the templates of the plugin
			);
			if ( 'select' === $type ) {
				$placeholder = alg_wc_ccf_get_field_option( 'placeholder', $i, '' );
				if ( '' !== $placeholder ) {
					$field['placeholder'] = $placeholder;
				}
				$field['options'] = array();
				foreach ( array_filter( alg_wc_ccf_get_select_options( alg_wc_ccf_get_field_option( 'type_select_options', $i, '' ) ), 'strlen' ) as $value => $title ) {
					$field['options'][] = array( 'value' => (string) $value, 'label' => html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ) );
				}
			} elseif ( 'text' === $type ) {
				$max_length   = (int) alg_wc_ccf_get_field_option( 'maxlength', $i, 0 );
				$autocomplete = alg_wc_ccf_get_field_option( 'autocomplete', $i, '' );
				if ( $max_length > 0 ) {
					$field['attributes']['maxLength'] = $max_length;
				}
				if ( '' !== $autocomplete ) {
					$field['attributes']['autocomplete'] = $autocomplete;
				}
			}
			woocommerce_register_additional_checkout_field( apply_filters( 'alg_wc_ccf_block_checkout_field', $field, $i ) );
		}
	}

	/**
	 * get_field_nr.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function get_field_nr( $id ) {
		return ( 0 === strpos( $id, self::PREFIX ) ? (int) substr( $id, strlen( self::PREFIX ) ) : 0 );
	}

	/**
	 * validate.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function validate( $errors, $id, $value ) {
		$i = $this->get_field_nr( $id );
		if ( ! $i || 'checkbox' === self::get_block_type( $i ) ) {
			return;
		}
		$message = alg_wc_custom_checkout_fields()->validation->validate_value( (string) $value, $i, alg_wc_ccf_get_field_option( 'section', $i, 'billing' ) . '_' . ALG_WC_CCF_KEY . '_' . $i );
		if ( '' !== $message ) {
			$errors->add( 'alg_wc_ccf_invalid', html_entity_decode( wp_strip_all_tags( $message ), ENT_QUOTES, 'UTF-8' ) );
		}
	}

	/**
	 * save.
	 *
	 * Moves the answers to the same place as the answers of the classic checkout, so that emails, order pages and exports are the same.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function save( $order ) {
		$frontend    = alg_wc_custom_checkout_fields()->frontend;
		$fields_data = array();
		for ( $i = 1; $i <= apply_filters( 'alg_wc_ccf_total_fields', 1 ); $i++ ) {
			$block_key = '_wc_other/' . self::PREFIX . $i;
			if ( ! self::is_block_field( $i ) || ! $order->meta_exists( $block_key ) ) {
				continue;
			}
			$type        = alg_wc_ccf_get_field_option( 'type', $i, 'text' );
			$value       = $order->get_meta( $block_key );
			$value       = ( 'checkbox' === $type ? $frontend->get_checkbox_display_value( wc_string_to_bool( $value ), $i ) : $frontend->sanitize_value( $value, $type ) );
			$option_name = alg_wc_ccf_get_field_option( 'section', $i, 'billing' ) . '_' . ALG_WC_CCF_KEY . '_' . $i;
			$value       = apply_filters( 'alg_wc_ccf_order_value', $value, $i, $option_name, $order->get_id() );
			$order->update_meta_data( '_' . $option_name, $value );
			$order->delete_meta_data( $block_key );
			$fields_data[] = $frontend->get_order_field_data( $i, $value, '_' . $option_name, array( 'key_suffix' => false, 'label_suffix' => false ), $order->get_id() );
		}
		if ( $fields_data ) {
			$order->update_meta_data( '_' . ALG_WC_CCF_ID . '_data', $fields_data );
			$order->save();
		}
	}

	/**
	 * remove_admin_fields.
	 *
	 * The order screen shows the answers already.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function remove_admin_fields( $fields ) {
		foreach ( array_keys( $fields ) as $key ) {
			if ( 0 === strpos( $key, self::PREFIX ) ) {
				unset( $fields[ $key ] );
			}
		}
		return $fields;
	}

}

endif;

return new Alg_WC_CCF_Block_Checkout();
