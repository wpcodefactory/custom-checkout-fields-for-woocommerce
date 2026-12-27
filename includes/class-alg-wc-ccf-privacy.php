<?php
/**
 * Custom Checkout Fields for WooCommerce - Privacy Class
 *
 * Adds the fields to the personal data tools of WordPress (Tools > Export Personal Data, and Erase Personal Data).
 *
 * @version 2.0.0
 * @since   2.0.0
 *
 * @author  Algoritmika Ltd.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_CCF_Privacy' ) ) :

class Alg_WC_CCF_Privacy {

	/**
	 * Constructor.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function __construct() {
		add_filter( 'woocommerce_privacy_export_order_personal_data',    array( $this, 'export_order' ), 10, 2 );
		add_action( 'woocommerce_privacy_remove_order_personal_data',    array( $this, 'erase_order' ) );
		add_filter( 'woocommerce_privacy_export_customer_personal_data', array( $this, 'export_customer' ), 10, 2 );
		add_filter( 'woocommerce_privacy_erase_personal_data_customer',  array( $this, 'erase_customer' ), 10, 2 );
	}

	/**
	 * export_order.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function export_order( $personal_data, $order ) {
		foreach ( (array) alg_wc_ccf_get_order_fields_data( $order->get_id() ) as $field_data ) {
			if ( ! is_array( $field_data ) || '' === $field_data['_value'] || array() === $field_data['_value'] ) {
				continue;
			}
			$personal_data[] = array(
				'name'  => wp_strip_all_tags( $field_data['label'] . ( ! empty( $field_data['_label_suffix'] ) ? ' ' . $field_data['_label_suffix'] : '' ) ),
				'value' => esc_html( implode( ', ', (array) $field_data['_value'] ) ),
			);
		}
		return $personal_data;
	}

	/**
	 * erase_order.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function erase_order( $order ) {
		$fields_data = alg_wc_ccf_get_order_fields_data( $order->get_id() );
		if ( empty( $fields_data ) || ! is_array( $fields_data ) ) {
			return;
		}
		do_action( 'alg_wc_ccf_before_erase_order', $order, $fields_data );
		foreach ( $fields_data as &$field_data ) {
			$field_data['_value'] = __( '[deleted]', 'custom-checkout-fields-for-woocommerce' );
			$order->update_meta_data( $field_data['_value_meta_key'], $field_data['_value'] );
		}
		$order->update_meta_data( '_' . ALG_WC_CCF_ID . '_data', $fields_data );
		$order->save();
	}

	/**
	 * get_customer_meta.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function get_customer_meta( $user_id ) {
		$result = array();
		foreach ( (array) get_user_meta( $user_id ) as $key => $values ) {
			if ( preg_match( '/^(billing|shipping|account|order)_' . preg_quote( ALG_WC_CCF_KEY, '/' ) . '_(\d+)/', $key, $matches ) ) {
				$result[ $key ] = array(
					'label' => wp_strip_all_tags( alg_wc_ccf_get_field_option( 'label', $matches[2], '' ) ),
					'value' => implode( ', ', (array) maybe_unserialize( $values[0] ) ),
				);
			}
		}
		return $result;
	}

	/**
	 * export_customer.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function export_customer( $personal_data, $customer ) {
		foreach ( $this->get_customer_meta( $customer->get_id() ) as $key => $data ) {
			if ( '' !== $data['value'] ) {
				$personal_data[] = array( 'name' => ( '' !== $data['label'] ? $data['label'] : $key ), 'value' => esc_html( $data['value'] ) );
			}
		}
		return $personal_data;
	}

	/**
	 * erase_customer.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function erase_customer( $response, $customer ) {
		foreach ( $this->get_customer_meta( $customer->get_id() ) as $key => $data ) {
			delete_user_meta( $customer->get_id(), $key );
			$response['items_removed'] = true;
			/* Translators: %s: Field name. */
			$response['messages'][] = sprintf( __( 'Removed customer "%s"', 'custom-checkout-fields-for-woocommerce' ), ( '' !== $data['label'] ? $data['label'] : $key ) );
		}
		return $response;
	}

}

endif;

return new Alg_WC_CCF_Privacy();
