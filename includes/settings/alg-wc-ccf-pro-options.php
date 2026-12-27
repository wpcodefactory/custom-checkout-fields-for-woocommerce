<?php
/**
 * Custom Checkout Fields for WooCommerce - Options of the Pro Version
 *
 * The settings only: the free version shows them locked, and the code that uses them is in the Pro version.
 *
 * @version 2.0.0
 * @since   2.0.0
 *
 * @author  WPFactory
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'alg_wc_ccf_insert_options' ) ) {
	/**
	 * alg_wc_ccf_insert_options.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 *
	 * @param   string $section_id  ID of a section.
	 * @param   bool   $is_inside   Add at the end of the section, or after it.
	 */
	function alg_wc_ccf_insert_options( $options, $section_id, $new_options, $is_inside = false ) {
		foreach ( $options as $pos => $option ) {
			if ( 'sectionend' === $option['type'] && $section_id === $option['id'] ) {
				array_splice( $options, ( $is_inside ? $pos : $pos + 1 ), 0, $new_options );
				break;
			}
		}
		return $options;
	}
}

if ( ! function_exists( 'alg_wc_ccf_prepare_pro_options' ) ) {
	/**
	 * alg_wc_ccf_prepare_pro_options.
	 *
	 * Locks the options in the free version: they are disabled, and they are not saved.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function alg_wc_ccf_prepare_pro_options( $options ) {
		$locked = apply_filters( 'alg_wc_ccf_settings', array( 'disabled' => 'disabled' ), 'pro' );
		foreach ( $options as &$option ) {
			$option['alg_wc_ccf_is_pro'] = true;
			if ( ! empty( $locked ) && ! in_array( $option['type'], array( 'title', 'sectionend' ), true ) ) {
				$option['is_option']         = false;
				$option['custom_attributes'] = array_merge( ( isset( $option['custom_attributes'] ) ? $option['custom_attributes'] : array() ), $locked );
			}
		}
		return $options;
	}
}

if ( ! function_exists( 'alg_wc_ccf_add_pro_field_options' ) ) {
	/**
	 * alg_wc_ccf_add_pro_field_options.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function alg_wc_ccf_add_pro_field_options( $options ) {

		$price_step = number_format( 1 / pow( 10, wc_get_price_decimals() ), wc_get_price_decimals(), '.', '' );
		$currency   = html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' );

		// Place on the checkout
		$options = alg_wc_ccf_insert_options( $options, 'field_position_options', alg_wc_ccf_prepare_pro_options( array(
			array(
				'title'    => __( 'Place on the checkout', 'custom-checkout-fields-for-woocommerce' ),
				'desc_tip' => __( 'For the classic checkout. The answer is still saved with the section chosen above.', 'custom-checkout-fields-for-woocommerce' ),
				'id'       => 'place',
				'default'  => '',
				'type'     => 'select',
				'class'    => 'wc-enhanced-select',
				'options'  => array(
					''               => __( 'In the section chosen above', 'custom-checkout-fields-for-woocommerce' ),
					'before_details' => __( 'Above the billing details', 'custom-checkout-fields-for-woocommerce' ),
					'after_details'  => __( 'Below the customer details', 'custom-checkout-fields-for-woocommerce' ),
					'before_payment' => __( 'Above the payment methods', 'custom-checkout-fields-for-woocommerce' ),
					'before_terms'   => __( 'Above the terms and conditions', 'custom-checkout-fields-for-woocommerce' ),
					'before_button'  => __( 'Above the "Place order" button', 'custom-checkout-fields-for-woocommerce' ),
				),
			),
			array(
				'title'    => __( 'Heading above the field', 'custom-checkout-fields-for-woocommerce' ),
				'desc_tip' => __( 'Fields with the same place and the same heading are shown together, as a section of their own.', 'custom-checkout-fields-for-woocommerce' ),
				'id'       => 'place_heading',
				'default'  => '',
				'type'     => 'text',
			),
		) ), true );

		// Delivery and pickup dates
		$delivery = array(
			array(
				'title'    => __( 'Delivery and Pickup Dates', 'custom-checkout-fields-for-woocommerce' ),
				'desc'     => __( 'For a date field that customers use to choose a delivery or pickup day. Used only for the "Datepicker" type, and not together with "Duplicate".', 'custom-checkout-fields-for-woocommerce' ),
				'type'     => 'title',
				'id'       => 'field_type_delivery_options',
			),
			array(
				'title'    => __( 'Delivery or pickup date', 'custom-checkout-fields-for-woocommerce' ),
				'desc'     => __( 'Use this field as a delivery or pickup date', 'custom-checkout-fields-for-woocommerce' ),
				'id'       => 'delivery_enabled',
				'default'  => 'no',
				'type'     => 'checkbox',
			),
			array(
				'title'    => __( 'Orders per day', 'custom-checkout-fields-for-woocommerce' ),
				'desc_tip' => __( 'A day with this number of orders can not be chosen any more. Set to zero for no limit.', 'custom-checkout-fields-for-woocommerce' ),
				'id'       => 'delivery_max_orders',
				'default'  => 0,
				'type'     => 'number',
				'custom_attributes' => array( 'min' => 0 ),
			),
			array(
				'title'    => __( 'Time slots', 'custom-checkout-fields-for-woocommerce' ),
				'desc'     => sprintf(
					/* Translators: %s: Example. */
					__( 'One per line. You can add the number of orders for the slot, e.g., %s.', 'custom-checkout-fields-for-woocommerce' ),
					'<code>10:00 - 12:00 = 5</code>'
				),
				'desc_tip' => __( 'Leave blank to ask for the day only.', 'custom-checkout-fields-for-woocommerce' ),
				'id'       => 'delivery_slots',
				'default'  => '',
				'type'     => 'textarea',
				'css'      => 'height:100px;',
			),
			array(
				'title'    => __( 'Label for the time', 'custom-checkout-fields-for-woocommerce' ),
				'id'       => 'delivery_slot_label',
				'default'  => __( 'Time', 'custom-checkout-fields-for-woocommerce' ),
				'type'     => 'text',
			),
			array(
				'title'    => __( 'Last time for orders of the same day', 'custom-checkout-fields-for-woocommerce' ),
				'desc'     => sprintf(
					/* Translators: %1$s: Time format, %2$s: Time example. */
					__( 'In %1$s format, e.g.: %2$s', 'custom-checkout-fields-for-woocommerce' ),
					'<code>HH:MM</code>',
					'<code>14:00</code>'
				),
				'desc_tip' => __( 'After this time, an order counts as an order of the next day. Uses the time zone of your site.', 'custom-checkout-fields-for-woocommerce' ),
				'id'       => 'delivery_cutoff',
				'default'  => '',
				'type'     => 'text',
			),
			array(
				'title'    => __( 'Preparation days', 'custom-checkout-fields-for-woocommerce' ),
				'desc_tip' => __( 'The number of days you need before the first possible day.', 'custom-checkout-fields-for-woocommerce' ),
				'id'       => 'delivery_prepare_days',
				'default'  => 0,
				'type'     => 'number',
				'custom_attributes' => array( 'min' => 0, 'max' => 365 ),
			),
			array(
				'desc'     => __( 'Do not count excluded days and dates as preparation days', 'custom-checkout-fields-for-woocommerce' ),
				'id'       => 'delivery_prepare_open_days',
				'default'  => 'no',
				'type'     => 'checkbox',
			),
		);
		foreach ( array(
			1 => __( 'Sunday', 'custom-checkout-fields-for-woocommerce' ),
			2 => __( 'Monday', 'custom-checkout-fields-for-woocommerce' ),
			3 => __( 'Tuesday', 'custom-checkout-fields-for-woocommerce' ),
			4 => __( 'Wednesday', 'custom-checkout-fields-for-woocommerce' ),
			5 => __( 'Thursday', 'custom-checkout-fields-for-woocommerce' ),
			6 => __( 'Friday', 'custom-checkout-fields-for-woocommerce' ),
			7 => __( 'Saturday', 'custom-checkout-fields-for-woocommerce' ),
		) as $weekday => $title ) {
			$delivery[] = array(
				'title'    => ( 1 === $weekday ? __( 'Price by day', 'custom-checkout-fields-for-woocommerce' ) : '' ),
				'desc'     => $title . ' (' . $currency . ')',
				'desc_tip' => ( 1 === $weekday ? __( 'Added to the order total. The title and the tax are set in "Fee Options".', 'custom-checkout-fields-for-woocommerce' ) : false ),
				'id'       => 'delivery_price_' . $weekday,
				'default'  => 0,
				'type'     => 'number',
				'custom_attributes' => array( 'step' => $price_step ),
			);
		}
		$delivery[] = array(
			'type'     => 'sectionend',
			'id'       => 'field_type_delivery_options',
		);
		$options = alg_wc_ccf_insert_options( $options, 'field_type_datepicker_options', alg_wc_ccf_prepare_pro_options( $delivery ) );

		// Validation
		$options = alg_wc_ccf_insert_options( $options, 'input_options', alg_wc_ccf_prepare_pro_options( array(
			array(
				'title'    => __( 'Answer Rules', 'custom-checkout-fields-for-woocommerce' ),
				'desc'     => __( 'The customer sees a message when the answer does not follow the rule.', 'custom-checkout-fields-for-woocommerce' ),
				'type'     => 'title',
				'id'       => 'field_validation_options',
			),
			array(
				'title'    => __( 'The answer must have', 'custom-checkout-fields-for-woocommerce' ),
				'id'       => 'validation_rule',
				'default'  => '',
				'type'     => 'select',
				'class'    => 'wc-enhanced-select',
				'options'  => array(
					''               => __( 'No rule', 'custom-checkout-fields-for-woocommerce' ),
					'letters'        => __( 'Letters only', 'custom-checkout-fields-for-woocommerce' ),
					'digits'         => __( 'Digits only', 'custom-checkout-fields-for-woocommerce' ),
					'letters_digits' => __( 'Letters and digits only', 'custom-checkout-fields-for-woocommerce' ),
					'length'         => __( 'An exact length', 'custom-checkout-fields-for-woocommerce' ),
					'same_as'        => __( 'The same answer as another field, e.g., to confirm the email', 'custom-checkout-fields-for-woocommerce' ),
					'pattern'        => __( 'A pattern of my own (regular expression)', 'custom-checkout-fields-for-woocommerce' ),
				),
			),
			array(
				'title'    => __( 'Exact length', 'custom-checkout-fields-for-woocommerce' ),
				'desc_tip' => __( 'Number of characters.', 'custom-checkout-fields-for-woocommerce' ) . ' ' .
					__( 'Used only for the "An exact length" rule.', 'custom-checkout-fields-for-woocommerce' ),
				'id'       => 'validation_length',
				'default'  => 0,
				'type'     => 'number',
				'custom_attributes' => array( 'min' => 0 ),
			),
			array(
				'title'    => __( 'Same as this field', 'custom-checkout-fields-for-woocommerce' ),
				'desc_tip' => __( 'Enter field ID here.', 'custom-checkout-fields-for-woocommerce' ) . ' ' .
					__( 'Used only for the "The same answer as another field" rule.', 'custom-checkout-fields-for-woocommerce' ),
				'id'       => 'validation_same_as',
				'default'  => 'billing_email',
				'type'     => 'text',
				'custom_attributes' => array( 'list' => 'alg-wc-ccf-field-ids' ),
			),
			array(
				'title'    => __( 'Pattern', 'custom-checkout-fields-for-woocommerce' ),
				'desc'     => sprintf(
					/* Translators: %s: Example. */
					__( 'E.g.: %s.', 'custom-checkout-fields-for-woocommerce' ),
					'<code>[A-Z]{2}[0-9]{6}</code>'
				),
				'desc_tip' => __( 'The whole answer must match.', 'custom-checkout-fields-for-woocommerce' ) . ' ' .
					__( 'Used only for the "A pattern of my own" rule.', 'custom-checkout-fields-for-woocommerce' ),
				'id'       => 'validation_pattern',
				'default'  => '',
				'type'     => 'text',
				'alg_wc_ccf_sanitize' => 'alg_wc_ccf_sanitize_pattern',
			),
			array(
				'title'    => __( 'Message', 'custom-checkout-fields-for-woocommerce' ),
				'desc_tip' => __( 'Leave blank for the default message.', 'custom-checkout-fields-for-woocommerce' ),
				'id'       => 'validation_message',
				'default'  => '',
				'type'     => 'text',
			),
			array(
				'type'     => 'sectionend',
				'id'       => 'field_validation_options',
			),
		) ) );

		// Rules
		$options = alg_wc_ccf_insert_options( $options, 'field_visibility_options', alg_wc_ccf_prepare_pro_options( array(
			array(
				'title'    => __( 'Rules', 'custom-checkout-fields-for-woocommerce' ),
				'desc'     => __( 'Show, hide or require this field by products, categories, tags, number of items, payment method, shipping method, and other fields. Used together with the options above.', 'custom-checkout-fields-for-woocommerce' ),
				'type'     => 'title',
				'id'       => 'field_rules_options',
			),
			array(
				'title'    => __( 'Show or hide', 'custom-checkout-fields-for-woocommerce' ),
				'id'       => 'rules',
				'default'  => array(),
				'type'     => 'alg_wc_ccf_rules',
				'alg_wc_ccf_sanitize' => 'alg_wc_ccf_pro_sanitize_rules',
			),
			array(
				'title'    => __( 'Required only if', 'custom-checkout-fields-for-woocommerce' ),
				'id'       => 'required_rules',
				'default'  => array(),
				'type'     => 'alg_wc_ccf_rules',
				'alg_wc_ccf_sanitize' => 'alg_wc_ccf_pro_sanitize_rules',
			),
			array(
				'type'     => 'sectionend',
				'id'       => 'field_rules_options',
			),
		) ) );

		// Prices
		$options = alg_wc_ccf_insert_options( $options, 'field_fee_options', alg_wc_ccf_prepare_pro_options( array(
			array(
				'title'    => __( 'Price per option', 'custom-checkout-fields-for-woocommerce' ),
				'desc'     => sprintf(
					/* Translators: %1$s, %2$s, %3$s: Examples. */
					__( 'For select, multiselect and radio fields. One per line, e.g., %1$s, %2$s for a discount, or %3$s of the cart total.', 'custom-checkout-fields-for-woocommerce' ),
					'<code>Gift box = 4.50</code>',
					'<code>No box = -1</code>',
					'<code>Express = 10%</code>'
				),
				'id'       => 'option_prices',
				'default'  => '',
				'type'     => 'textarea',
				'css'      => 'height:100px;',
			),
			array(
				'desc'     => __( 'Show the price next to the option', 'custom-checkout-fields-for-woocommerce' ),
				'id'       => 'option_prices_show',
				'default'  => 'yes',
				'type'     => 'checkbox',
			),
			array(
				'title'    => __( 'Charge per item', 'custom-checkout-fields-for-woocommerce' ),
				'desc'     => __( 'Multiply fixed prices by the number of items in the cart', 'custom-checkout-fields-for-woocommerce' ),
				'id'       => 'fee_per_item',
				'default'  => 'no',
				'type'     => 'checkbox',
			),
		) ), true );

		// Orders and My Account
		return array_merge( $options, alg_wc_ccf_prepare_pro_options( array(
			array(
				'title'    => __( 'Orders and My Account', 'custom-checkout-fields-for-woocommerce' ),
				'type'     => 'title',
				'id'       => 'field_orders_options',
			),
			array(
				'title'    => __( 'Orders list', 'custom-checkout-fields-for-woocommerce' ),
				'desc'     => __( 'Show this field on the orders list, with a filter', 'custom-checkout-fields-for-woocommerce' ),
				'desc_tip' => __( 'The filter is for date, checkbox, select, multiselect and radio fields. You can also export the answers from the orders list.', 'custom-checkout-fields-for-woocommerce' ),
				'id'       => 'orders_column',
				'default'  => 'no',
				'type'     => 'checkbox',
			),
			array(
				'title'    => __( 'My Account', 'custom-checkout-fields-for-woocommerce' ),
				'desc'     => __( 'Let customers change the answer after the order', 'custom-checkout-fields-for-woocommerce' ),
				'desc_tip' => __( 'On the order page of My Account. Not for fields with a price, files and passwords. The order statuses are in the "General" section.', 'custom-checkout-fields-for-woocommerce' ),
				'id'       => 'account_edit',
				'default'  => 'no',
				'type'     => 'checkbox',
			),
			array(
				'type'     => 'sectionend',
				'id'       => 'field_orders_options',
			),
		) ) );

	}
}
add_filter( 'alg_wc_ccf_field_options', 'alg_wc_ccf_add_pro_field_options' );

if ( ! function_exists( 'alg_wc_ccf_add_pro_general_options' ) ) {
	/**
	 * alg_wc_ccf_add_pro_general_options.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function alg_wc_ccf_add_pro_general_options( $options ) {
		$statuses = array();
		foreach ( wc_get_order_statuses() as $status => $title ) {
			$statuses[ str_replace( 'wc-', '', $status ) ] = $title;
		}
		return alg_wc_ccf_insert_options( $options, 'checkout_options', alg_wc_ccf_prepare_pro_options( array(
			array(
				'title'    => __( 'My Account Options', 'custom-checkout-fields-for-woocommerce' ),
				'type'     => 'title',
				'id'       => 'account_options',
			),
			array(
				'title'    => __( 'Customers can change answers while the order is', 'custom-checkout-fields-for-woocommerce' ),
				'desc_tip' => __( 'For the fields that have "Let customers change the answer after the order" turned on.', 'custom-checkout-fields-for-woocommerce' ),
				'id'       => 'account_edit_statuses',
				'default'  => array( 'pending', 'on-hold', 'processing' ),
				'type'     => 'multiselect',
				'class'    => 'wc-enhanced-select',
				'options'  => $statuses,
			),
			array(
				'type'     => 'sectionend',
				'id'       => 'account_options',
			),

			array(
				'title'    => __( 'File Upload Options', 'custom-checkout-fields-for-woocommerce' ),
				'desc'     => __( 'For the fields with the "File" type.', 'custom-checkout-fields-for-woocommerce' ),
				'type'     => 'title',
				'id'       => 'file_options',
			),
			array(
				'title'    => __( 'Attach files to emails', 'custom-checkout-fields-for-woocommerce' ),
				'desc_tip' => __( 'Sends the uploaded files as email attachments. Mail servers can refuse emails with large files.', 'custom-checkout-fields-for-woocommerce' ),
				'id'       => 'file_email_attach',
				'default'  => 'no',
				'type'     => 'select',
				'class'    => 'wc-enhanced-select',
				'options'  => array(
					'no'       => __( 'Do not attach', 'custom-checkout-fields-for-woocommerce' ),
					'admin'    => __( 'Admin emails only (e.g., "New order")', 'custom-checkout-fields-for-woocommerce' ),
					'customer' => __( 'Customer emails only', 'custom-checkout-fields-for-woocommerce' ),
					'all'      => __( 'All order emails', 'custom-checkout-fields-for-woocommerce' ),
				),
			),
			array(
				'title'    => __( 'Download links in emails', 'custom-checkout-fields-for-woocommerce' ),
				'desc'     => __( 'Show', 'custom-checkout-fields-for-woocommerce' ),
				'desc_tip' => __( 'When this is off, emails show the file name only.', 'custom-checkout-fields-for-woocommerce' ),
				'id'       => 'file_email_links',
				'default'  => 'yes',
				'type'     => 'checkbox',
			),
			array(
				'title'    => __( 'Who can download files', 'custom-checkout-fields-for-woocommerce' ),
				'id'       => 'file_download_access',
				'default'  => 'key',
				'type'     => 'select',
				'class'    => 'wc-enhanced-select',
				'options'  => array(
					'key'   => __( 'Anyone with the link (customers can open their own files)', 'custom-checkout-fields-for-woocommerce' ),
					'user'  => __( 'Logged-in customer who placed the order, and shop managers', 'custom-checkout-fields-for-woocommerce' ),
					'admin' => __( 'Shop managers only', 'custom-checkout-fields-for-woocommerce' ),
				),
			),
			array(
				'type'     => 'sectionend',
				'id'       => 'file_options',
			),
		) ) );
	}
}
add_filter( 'alg_wc_ccf_general_options', 'alg_wc_ccf_add_pro_general_options' );
