<?php
/**
 * Custom Checkout Fields for WooCommerce - Frontend Class
 *
 * @version 2.0.0
 * @since   1.0.0
 *
 * @author  Algoritmika Ltd.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_CCF_Frontend' ) ) :

class Alg_WC_CCF_Frontend {

	/**
	 * Constructor.
	 *
	 * @version 1.7.0
	 * @since   1.0.0
	 *
	 * @todo    (dev) PHP validation? e.g., "min/max date" for datepicker?
	 * @todo    (feature) add fields to "My Account"
	 */
	function __construct() {
		add_filter( 'woocommerce_checkout_posted_data',           array( $this, 'remove_hidden_fields' ) );
		add_filter( 'woocommerce_checkout_fields',                array( $this, 'add_custom_checkout_fields' ), PHP_INT_MAX );
		add_filter( 'woocommerce_form_field_' . 'text',           array( $this, 'woocommerce_form_field_type_convert' ), PHP_INT_MAX, 4 );
		add_filter( 'woocommerce_form_field_' . 'select',         array( $this, 'woocommerce_form_field_type_multiselect' ), PHP_INT_MAX, 4 );
		add_action( 'woocommerce_checkout_update_order_meta',     array( $this, 'update_custom_checkout_fields_order_meta' ) );
		add_action( 'woocommerce_cart_calculate_fees',            array( $this, 'add_fees' ), PHP_INT_MAX );
		add_filter( 'woocommerce_get_country_locale',             array( $this, 'get_country_locale' ), PHP_INT_MAX );
		add_filter( 'woocommerce_country_locale_field_selectors', array( $this, 'country_locale_field_selectors' ), PHP_INT_MAX );
		add_filter( 'woocommerce_default_address_fields',         array( $this, 'default_address_fields' ), PHP_INT_MAX );
		add_filter( 'woocommerce_billing_fields',                 array( $this, 'billing_address_fields' ), PHP_INT_MAX );
		add_filter( 'woocommerce_shipping_fields',                array( $this, 'shipping_address_fields' ), PHP_INT_MAX );
	}

	/**
	 * get_own_field_nr.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 *
	 * @return  int Number of the plugin's field with this ID, or 0.
	 */
	function get_own_field_nr( $field_id ) {
		if ( preg_match( '/^(billing|shipping|account|order)_' . preg_quote( ALG_WC_CCF_KEY, '/' ) . '_(\d+)$/', $field_id, $matches ) ) {
			$i = (int) $matches[2];
			if (
				$i >= 1 && $i <= apply_filters( 'alg_wc_ccf_total_fields', 1 ) &&
				'yes' === alg_wc_ccf_get_field_option( 'enabled', $i, 'no' ) &&
				$matches[1] === alg_wc_ccf_get_field_option( 'section', $i, 'billing' )
			) {
				return $i;
			}
		}
		return 0;
	}

	/**
	 * is_hidden_by_field.
	 *
	 * Tells if the field was hidden on the checkout page by its "By another field" rule, for the form sent by the customer.
	 * Same rules as in `alg-wc-ccf-visibility.js`.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function is_hidden_by_field( $i ) {
		if ( ! ( $form = alg_wc_ccf_get_posted_form() ) ) {
			return false;
		}
		return apply_filters( 'alg_wc_ccf_hidden_by_field', $this->is_hidden_by_parent_field( $i, $form ), $i, $form, $this );
	}

	/**
	 * is_hidden_by_parent_field.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function is_hidden_by_parent_field( $i, $form ) {
		$parent = alg_wc_ccf_get_field_option( 'visibility_by_field', $i, '' );
		if ( '' === $parent ) {
			return false;
		}
		$parent_nr   = $this->get_own_field_nr( $parent );
		$is_checkbox = (
			$parent_nr ?
			'checkbox' === alg_wc_ccf_get_field_option( 'type', $parent_nr, 'text' ) :
			in_array( $parent, array( 'createaccount', 'terms', 'ship-to-different-address-checkbox' ), true )
		);
		$name = ( 'ship-to-different-address-checkbox' === $parent ? 'ship_to_different_address' : $parent );
		if ( ! isset( $form[ $name ] ) ) {
			// Browsers do not send empty checkboxes, radios and multiselects. An unknown field, or a field that is not on the page, hides nothing.
			// A field shown for each product does not have an answer with this name.
			return ( $is_checkbox || ( $parent_nr && 'no' === alg_wc_ccf_get_field_option( 'duplicate', $parent_nr, 'no' ) && $this->is_visible( $parent_nr ) ) );
		}
		if ( $is_checkbox ) {
			return false;
		}
		$value = $form[ $name ];
		return ! $this->do_visibility_by_field_match( $i, trim( is_array( $value ) ? implode( ',', $value ) : $value ) );
	}

	/**
	 * is_submitted.
	 *
	 * Tells if the field was on the page when the customer sent the form.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function is_submitted( $i ) {
		return ( $this->is_visible( $i ) && ! $this->is_in_closed_shipping_form( $i ) && ! $this->is_hidden_by_field( $i ) );
	}

	/**
	 * is_in_closed_shipping_form.
	 *
	 * The browser sends the shipping fields also when "Ship to a different address?" is not ticked, but the customer did not see them.
	 *
	 * @version 2.0.1
	 * @since   2.0.1
	 */
	function is_in_closed_shipping_form( $i ) {
		return (
			'shipping' === alg_wc_ccf_get_field_option( 'section', $i, 'billing' ) &&
			( $form = alg_wc_ccf_get_posted_form() ) &&
			empty( $form['ship_to_different_address'] ) &&
			apply_filters( 'alg_wc_ccf_is_in_shipping_form', true, $i )
		);
	}

	/**
	 * billing_address_fields.
	 *
	 * @version 1.6.4
	 * @since   1.6.2
	 *
	 * @see     https://github.com/woocommerce/woocommerce/blob/5.6.0/includes/class-wc-countries.php#L1523
	 *
	 * @todo    (dev) `duplicate`: country locale
	 */
	function billing_address_fields( $fields ) {
		for ( $i = 1; $i <= apply_filters( 'alg_wc_ccf_total_fields', 1 ); $i++ ) {
			if ( 'yes' === alg_wc_ccf_get_field_option( 'enabled', $i, 'no' ) ) {
				if ( 'billing' !== alg_wc_ccf_get_field_option( 'section', $i, 'billing' ) ) {
					if ( isset( $fields[ 'billing_' . ALG_WC_CCF_KEY . '_' . $i ] ) ) {
						unset( $fields[ 'billing_' . ALG_WC_CCF_KEY . '_' . $i ] );
					}
				}
			}
		}
		return $fields;
	}

	/**
	 * shipping_address_fields.
	 *
	 * @version 1.6.4
	 * @since   1.6.2
	 *
	 * @see     https://github.com/woocommerce/woocommerce/blob/5.6.0/includes/class-wc-countries.php#L1523
	 *
	 * @todo    (dev) `duplicate`: country locale
	 */
	function shipping_address_fields( $fields ) {
		for ( $i = 1; $i <= apply_filters( 'alg_wc_ccf_total_fields', 1 ); $i++ ) {
			if ( 'yes' === alg_wc_ccf_get_field_option( 'enabled', $i, 'no' ) ) {
				if ( 'shipping' !== alg_wc_ccf_get_field_option( 'section', $i, 'billing' ) ) {
					if ( isset( $fields[ 'shipping_' . ALG_WC_CCF_KEY . '_' . $i ] ) ) {
						unset( $fields[ 'shipping_' . ALG_WC_CCF_KEY . '_' . $i ] );
					}
				}
			}
		}
		return $fields;
	}

	/**
	 * default_address_fields.
	 *
	 * @version 1.8.0
	 * @since   1.6.2
	 *
	 * @see     https://github.com/woocommerce/woocommerce/blob/5.6.0/includes/class-wc-countries.php#L765
	 *
	 * @todo    (dev) recheck `$this->is_visible( $i )` everywhere
	 * @todo    (dev) `duplicate`: country locale
	 */
	function default_address_fields( $fields ) {
		if ( $this->is_store_api_request() ) {
			return $fields; // The block checkout sends no answers with the address: a required field would stop every order
		}
		for ( $i = 1; $i <= apply_filters( 'alg_wc_ccf_total_fields', 1 ); $i++ ) {
			if (
				'yes' === alg_wc_ccf_get_field_option( 'enabled',   $i, 'no' ) &&
				'no'  === alg_wc_ccf_get_field_option( 'duplicate', $i, 'no' ) &&
				$this->is_visible( $i )
			) {
				$fields[ ALG_WC_CCF_KEY . '_' . $i ] = $this->get_field( $i );
			}
		}
		return $fields;
	}

	/**
	 * country_locale_field_selectors.
	 *
	 * @version 1.4.0
	 * @since   1.4.0
	 *
	 * @todo    (dev) `duplicate`: country locale
	 */
	function country_locale_field_selectors( $locale_fields ) {
		for ( $i = 1; $i <= apply_filters( 'alg_wc_ccf_total_fields', 1 ); $i++ ) {
			if ( 'yes' === alg_wc_ccf_get_field_option( 'enabled', $i, 'no' ) ) {
				$countries = alg_wc_ccf_get_field_option( 'countries', $i, array() );
				if ( ! empty( $countries ) ) {
					$section = alg_wc_ccf_get_field_option( 'section', $i, 'billing' );
					$field   = ALG_WC_CCF_KEY . '_' . $i;
					$locale_fields[ $field ] = "#{$section}_{$field}_field";
				}
			}
		}
		return $locale_fields;
	}

	/**
	 * is_store_api_request.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function is_store_api_request() {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		return ( isset( $_SERVER['REQUEST_URI'] ) && false !== strpos( rawurldecode( wp_unslash( $_SERVER['REQUEST_URI'] ) ), '/wc/store' ) );
	}

	/**
	 * get_country_locale.
	 *
	 * @version 1.4.0
	 * @since   1.4.0
	 *
	 * @todo    (dev) `duplicate`: country locale
	 * @todo    (important) maybe rewrite `show` action part, e.g., see `woocommerce_get_country_locale_default` filter
	 */
	function get_country_locale( $country_locale ) {
		for ( $i = 1; $i <= apply_filters( 'alg_wc_ccf_total_fields', 1 ); $i++ ) {
			if ( 'yes' === alg_wc_ccf_get_field_option( 'enabled', $i, 'no' ) ) {
				$countries = alg_wc_ccf_get_field_option( 'countries', $i, array() );
				if ( ! empty( $countries ) ) {
					if ( 'show' === alg_wc_ccf_get_field_option( 'countries_action', $i, 'hide' ) ) {
						$all_countries = WC()->countries->get_countries();
						$countries     = array_diff( array_keys( $all_countries ), $countries );
					}
					foreach ( $countries as $country ) {
						if ( ! isset( $country_locale[ $country ] ) ) {
							$country_locale[ $country ] = array();
						}
						$field = ALG_WC_CCF_KEY . '_' . $i;
						$country_locale[ $country ][ $field ] = array(
							'required' => false,
							'hidden'   => true,
						);
					}
				}
			}
		}
		return $country_locale;
	}

	/**
	 * add_fees.
	 *
	 * @version 2.0.0
	 * @since   1.2.0
	 *
	 * @todo    (dev) check why `get_cart_contents_total()` returns wrong value (e.g., `100` -> `99.99`)
	 * @todo    (feature) percent fee: optionally add taxes to `$total` (i.e., `get_subtotal_tax()`, `get_cart_contents_tax()`, `get_shipping_tax()`)
	 * @todo    (feature) customizable `tax_class`
	 */
	function add_fees( $cart ) {
		$fees_to_add = array();
		$form        = alg_wc_ccf_get_posted_form();
		// Gather fees
		for ( $i = 1; $i <= apply_filters( 'alg_wc_ccf_total_fields', 1 ); $i++ ) {
			if ( 'yes' === alg_wc_ccf_get_field_option( 'enabled', $i, 'no' ) ) {
				$fee_value = alg_wc_ccf_get_field_option( 'fee_value', $i, 0 );
				if ( 0 != $fee_value ) {
					if ( ! $this->is_submitted( $i ) ) {
						continue;
					}
					$do_add = false;
					foreach ( $this->get_field_data( $i ) as $key => $data ) {
						$field_id = alg_wc_ccf_get_field_option( 'section', $i, 'billing' ) . '_' . $key;
						if ( false !== $form ? ! empty( $form[ $field_id ] ) : ! empty( $_REQUEST[ $field_id ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
							$do_add = true;
							break;
						}
					}
					if ( $do_add ) {
						// Gathering data
						$fee_type    = alg_wc_ccf_get_field_option( 'fee_type',    $i, 'fixed' );
						$fee_title   = alg_wc_ccf_get_field_option( 'fee_title',   $i, '' );
						$fee_taxable = alg_wc_ccf_get_field_option( 'fee_taxable', $i, 'yes' );
						if ( 'percent' === $fee_type ) {
							// Getting cart total
							$total = ( 'subtotal' === alg_wc_ccf_get_field_option( 'fee_percent_total', $i, 'cart_contents_total' ) ? $cart->get_subtotal() : $cart->get_cart_contents_total() ) +
								( 'yes' === alg_wc_ccf_get_field_option( 'fee_percent_shipping', $i, 'no' ) ? $cart->get_shipping_total() : 0 );
							$total = apply_filters( 'alg_wc_ccf_fee_cart_total', $total, $i );
							// Calculating final fee amount
							$fee_value = $total * $fee_value / 100;
						}
						// Adding fee
						$fees_to_add[] = array(
							'id'        => 'alg-wc-ccf-' . $i,
							'name'      => $fee_title,
							'amount'    => $fee_value,
							'taxable'   => ( isset( $fee_taxable ) ? ( 'yes' === $fee_taxable ) : true ),
							'tax_class' => 'standard',
						);
					}
				}
			}
		}
		// Add fees
		$fees_to_add = apply_filters( 'alg_wc_ccf_fees', $fees_to_add, $cart, $this );
		$is_same_title = ( 'yes' === alg_wc_ccf_get_option( 'fees_same_title', 'no' ) );
		foreach ( $fees_to_add as $fee_to_add ) {
			if ( $is_same_title || ! empty( $fee_to_add['is_own_id'] ) ) {
				// With an ID of its own, WooCommerce also adds a fee that has the same title as another one
				$cart->fees_api()->add_fee( $fee_to_add );
			} else {
				$cart->add_fee( $fee_to_add['name'], $fee_to_add['amount'], $fee_to_add['taxable'], $fee_to_add['tax_class'] );
			}
		}
	}

	/**
	 * get_field.
	 *
	 * @version 2.0.0
	 * @since   1.0.0
	 *
	 * @todo    (dev) `default`: `multiselect`: allow comma-separated list?
	 * @todo    (dev) `placeholder`: `select`: do we really need to add it as select option?
	 * @todo    (dev) "Change `type` to `text`": rethink this?
	 * @todo    (dev) `duplicate`: do not display item number in `label_suffix` if there is only one item?
	 * @todo    (dev) recheck zero priority + duplicate
	 * @todo    (dev) use `$field['placeholder']` instead of `alg_wc_ccf_get_field_option( 'placeholder', $field_nr, '' )`?
	 * @todo    (dev) code refactoring: do we really need to check for `array() != $excludedays` etc.
	 * @todo    (important) sanitize keys for `select` and `radio` (`alg_wc_ccf_get_select_options()`) - `default` also needs to be sanitized then
	 * @todo    (feature) default values for datepicker, timepicker etc. (e.g., `today`, `today + 3 days` etc.)
	 * @todo    (feature) add option for "not pre-populate"
	 */
	function get_field( $field_nr, $data = false ) {

		$type = alg_wc_ccf_get_field_option( 'type', $field_nr, 'text' );

		$custom_attributes = array();

		// Custom attributes: 'datepicker', 'weekpicker', 'timepicker', 'number', 'color', 'search', 'url', 'range'
		if ( in_array( $type, array( 'datepicker', 'weekpicker', 'timepicker', 'number', 'color', 'search', 'url', 'range' ) ) ) {

			if ( 'datepicker' === $type || 'weekpicker' === $type ) {
				// Datepicker/weekpicker
				$custom_attributes['display']           = ( 'datepicker' === $type ) ? 'date' : 'week';
				$custom_attributes['dateformat']        = alg_wc_ccf_date_format_php_to_js(
					( '' == ( $date_format = alg_wc_ccf_get_field_option( 'type_datepicker_format', $field_nr, '' ) ) ? alg_wc_ccf_get_default_date_format() : $date_format ) );
				$custom_attributes['mindate']           = ( 0 == ( $mindate = alg_wc_ccf_get_field_option( 'type_datepicker_mindate',  $field_nr, -365 ) ) ? 'zero' : $mindate );
				$custom_attributes['maxdate']           = ( 0 == ( $maxdate = alg_wc_ccf_get_field_option( 'type_datepicker_maxdate',  $field_nr,  365 ) ) ? 'zero' : $maxdate );
				$custom_attributes['firstday']          = alg_wc_ccf_get_field_option( 'type_datepicker_firstday', $field_nr, 0 );
				if ( 'yes' === alg_wc_ccf_get_field_option( 'type_datepicker_changeyear', $field_nr, 'no' ) ) {
					$custom_attributes['changeyear']    = 1;
					$custom_attributes['yearrange']     = alg_wc_ccf_get_field_option( 'type_datepicker_yearrange', $field_nr, 'c-10:c+10' );
				}
				if ( array() != ( $excludedays = alg_wc_ccf_get_field_option( 'type_datepicker_excludedays', $field_nr, array() ) ) ) {
					$custom_attributes['excludedays']   = implode( ',', $excludedays );
				}
				if ( array() != ( $excludemonths = alg_wc_ccf_get_field_option( 'type_datepicker_excludemonths', $field_nr, array() ) ) ) {
					$custom_attributes['excludemonths'] = implode( ',', $excludemonths );
				}
				if ( '' != ( $excludedates = alg_wc_ccf_get_field_option( 'type_datepicker_excludedates', $field_nr, '' ) ) ) {
					$custom_attributes['excludedates']  = $excludedates;
				}
				if ( 'yes' === alg_wc_ccf_get_field_option( 'type_datepicker_timepicker_addon', $field_nr, 'no' ) ) {
					$custom_attributes['addon']         = 'time';
					if ( '' != ( $mintime = alg_wc_ccf_get_field_option( 'type_datepicker_timepicker_addon_mintime', $field_nr, '' ) ) ) {
						$custom_attributes['mintime']   = $mintime;
					}
					if ( '' != ( $maxtime = alg_wc_ccf_get_field_option( 'type_datepicker_timepicker_addon_maxtime', $field_nr, '' ) ) ) {
						$custom_attributes['maxtime']   = $maxtime;
					}
					$custom_attributes['timeformat']    = alg_wc_ccf_get_field_option( 'type_datepicker_timepicker_addon_timeformat', $field_nr, 'HH:mm' );
					if ( 'yes' === alg_wc_ccf_get_field_option( 'type_datepicker_timepicker_addon_is_i18n', $field_nr, 'no' ) ) {
						foreach ( alg_wc_ccf_get_datepicker_timepicker_addon_i18n_options() as $i18n_key => $i18n_value ) {
							$custom_attributes[ $i18n_key ] = alg_wc_ccf_get_field_option( "type_datepicker_timepicker_addon_{$i18n_key}", $field_nr, $i18n_value );
						}
					}
				}
			} elseif ( 'timepicker' === $type ) {
				// Timepicker
				$custom_attributes['display']           = 'time';
				$custom_attributes['timeformat']        = alg_wc_ccf_get_field_option( 'type_timepicker_format', $field_nr, 'hh:mm p' );
				$custom_attributes['interval']          = alg_wc_ccf_get_field_option( 'type_timepicker_interval', $field_nr, 15 );
				$custom_attributes['mintime']           = alg_wc_ccf_get_field_option( 'type_timepicker_mintime', $field_nr, '' );
				$custom_attributes['maxtime']           = alg_wc_ccf_get_field_option( 'type_timepicker_maxtime', $field_nr, '' );
			} else { // 'number', 'color', 'search', 'url', 'range'
				// Other
				$custom_attributes['display']           = $type;
			}

			// Change `type` to `text`
			$type = 'text';

		} elseif ( 'multiselect' === $type ) {

			// Multiselect
			$custom_attributes['multiple'] = 'multiple';
			$type = 'select';

		}

		// Custom attributes: `min`, `max`, `step`
		if ( '' !== ( $min = alg_wc_ccf_get_field_option( 'min', $field_nr, '' ) ) ) {
			$custom_attributes['min'] = $min;
		}
		if ( '' !== ( $max = alg_wc_ccf_get_field_option( 'max', $field_nr, '' ) ) ) {
			$custom_attributes['max'] = $max;
		}
		if ( '' !== ( $step = alg_wc_ccf_get_field_option( 'step', $field_nr, '' ) ) ) {
			$custom_attributes['step'] = $step;
		}

		// Is fee
		$is_fee = apply_filters( 'alg_wc_ccf_is_fee_field', ( 0 != alg_wc_ccf_get_field_option( 'fee_value', $field_nr, 0 ) ), $field_nr );

		// The field
		$field = array(
			'type'              => $type,
			'label'             => apply_filters(
				'alg_wc_ccf_field_label',
				(
					alg_wc_ccf_get_field_option( 'label', $field_nr, '' ) .
					(
						! empty( $data['label_suffix'] ) ?
						alg_wc_ccf_get_option( 'duplicate_label_glue', ': ' ) . $data['label_suffix'] :
						''
					)
				),
				$data,
				$field_nr
			),
			'placeholder'       => alg_wc_ccf_get_field_option( 'placeholder', $field_nr, '' ),
			'required'          => ( 'yes' === alg_wc_ccf_get_field_option( 'required', $field_nr, 'no' ) ),
			'custom_attributes' => $custom_attributes,
			'class'             => array( alg_wc_ccf_get_field_option( 'class', $field_nr, 'form-row-wide' ) ),
			'default'           => alg_wc_ccf_get_field_option( 'default', $field_nr, '' ),
			'description'       => alg_wc_ccf_get_field_option( 'description', $field_nr, '' ),
			'priority'          => alg_wc_ccf_get_field_option( 'priority', $field_nr, 200 ) + ( ! empty( $data['_priority'] ) ? $data['_priority'] : 0 ),
			'maxlength'         => alg_wc_ccf_get_field_option( 'maxlength', $field_nr, 0 ),
			'label_class'       => alg_wc_ccf_get_field_option( 'label_class', $field_nr, '' ),
			'input_class'       => array( alg_wc_ccf_get_field_option( 'input_class', $field_nr, '' ), ( $is_fee ? 'alg_wc_ccf_fee' : '' ) ),
			'autofocus'         => ( 'yes' === alg_wc_ccf_get_field_option( 'autofocus', $field_nr, 'no' ) ),
			'autocomplete'      => alg_wc_ccf_get_field_option( 'autocomplete', $field_nr, 'no' ),
		);

		// Select/multiselect/radio `options`
		if ( 'select' === $type || 'radio' === $type ) {
			$type_select_options = alg_wc_ccf_get_select_options( alg_wc_ccf_get_field_option( 'type_select_options', $field_nr, '' ) );
			if ( 'select' === $type && empty( $custom_attributes['multiple'] ) ) {
				$placeholder = alg_wc_ccf_get_field_option( 'placeholder', $field_nr, '' );
				if ( '' != $placeholder ) {
					$type_select_options = array_replace( array( '' => $placeholder ), $type_select_options );
				}
			}
			$field['options'] = $type_select_options;
		}

		// Maybe change `required` by `visibility_by_field`
		if (
			$field['required'] &&
			( '' !== ( $visibility_by_field = alg_wc_ccf_get_field_option( 'visibility_by_field', $field_nr, '' ) ) ) &&
			(
				wp_doing_ajax() &&
				isset( $_REQUEST['wc-ajax'] ) && // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				'checkout' === sanitize_text_field( wp_unslash( $_REQUEST['wc-ajax'] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			) &&
			(
				! isset( $_REQUEST[ $visibility_by_field ] ) || // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$this->is_hidden_by_field( $field_nr )
			)
		) {
			$field['required'] = false;
		}

		// The end
		return apply_filters( 'alg_wc_ccf_field', $field, $field_nr, $data, $this );

	}

	/**
	 * do_visibility_by_field_match.
	 *
	 * @version 1.8.3
	 * @since   1.8.3
	 */
	function do_visibility_by_field_match( $field_nr, $value ) {
		$action = alg_wc_ccf_get_field_option( 'visibility_by_field_action', $field_nr, 'not_empty' );
		return (
			(
				'not_empty' === $action &&
				'' !== $value
			) ||
			(
				'exact_value' === $action &&
				alg_wc_ccf_get_field_option( 'visibility_by_field_exact_value', $field_nr, '' ) === $value
			)
		);
	}

	/**
	 * get_field_data.
	 *
	 * @version 2.0.0
	 * @since   1.6.0
	 *
	 * @todo    (dev) redo into `get_fields()`?
	 * @todo    (dev) `duplicate`: maybe use `product_nr` and `product_item_nr` instead of `cart_item_key`?
	 */
	function get_field_data( $i ) {
		$data      = array();
		$duplicate = alg_wc_ccf_get_field_option( 'duplicate', $i, 'no' );
		$key       = ALG_WC_CCF_KEY . '_' . $i;
		if ( 'no' === $duplicate ) {
			$data[ $key ] = array( 'key_suffix' => false, 'label_suffix' => false );
		} else {
			foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item_values ) {
				$product_name = $cart_item_values['data']->get_name();
				if ( 'each_product' === $duplicate ) {
					$data[ $key . '_' . $cart_item_key ] = array(
						'key_suffix'   => $cart_item_key,
						'label_suffix' => str_replace(
							'%product_title%',
							$product_name,
							alg_wc_ccf_get_option( 'duplicate_label_template_each_product', '%product_title%' )
						),
					);
				} elseif ( 'each_product_item' === $duplicate ) {
					for ( $m = 1; $m <= $cart_item_values['quantity']; $m++ ) {
						$data[ $key . '_' . $cart_item_key . '_' . $m ] = array(
							'key_suffix'   => $cart_item_key . '_' . $m,
							'label_suffix' => str_replace(
								array( '%product_title%', '%item_nr%' ),
								array( $product_name, $m ),
								alg_wc_ccf_get_option( 'duplicate_label_template_each_product_item', '%product_title% (%item_nr%)' )
							),
						);
					}
				}
			}
		}
		return apply_filters( 'alg_wc_ccf_field_data', $data, $i );
	}

	/**
	 * add_custom_checkout_fields.
	 *
	 * @version 1.6.2
	 * @since   1.0.0
	 *
	 * @see     https://github.com/woocommerce/woocommerce/blob/5.6.0/includes/class-wc-checkout.php#L265
	 *
	 * @todo    (dev) `duplicate`: recheck if `priority` can be decimal?
	 */
	function add_custom_checkout_fields( $fields ) {
		for ( $i = 1; $i <= apply_filters( 'alg_wc_ccf_total_fields', 1 ); $i++ ) {
			if ( 'yes' === alg_wc_ccf_get_field_option( 'enabled', $i, 'no' ) ) {
				if ( ! $this->is_visible( $i ) ) {
					continue;
				}
				$section  = alg_wc_ccf_get_field_option( 'section', $i, 'billing' );
				$priority = 0;
				foreach ( $this->get_field_data( $i ) as $key => $data ) {
					if ( isset( $fields[ $section ][ $section . '_' . $key ] ) ) {
						continue;
					}
					$data['_priority'] = $priority;
					$priority += 0.0001;
					$fields[ $section ][ $section . '_' . $key ] = $this->get_field( $i, $data );
				}
			}
		}
		if ( 'yes' === alg_wc_ccf_get_option( 'force_sort_by_priority', 'no' ) ) {
			$field_sets = array( 'billing', 'shipping', 'account', 'order' );
			foreach ( $field_sets as $field_set ) {
				if ( isset( $fields[ $field_set ] ) ) {
					uasort( $fields[ $field_set ], array( $this, 'sort_by_priority' ) );
				}
			}
		}
		return $fields;
	}

	/**
	 * sort_by_priority.
	 *
	 * @version 1.4.1
	 * @since   1.0.0
	 */
	function sort_by_priority( $a, $b ) {
		$a = ( ! empty( $a['priority'] ) ? $a['priority'] : 0 );
		$b = ( ! empty( $b['priority'] ) ? $b['priority'] : 0 );
		if ( $a == $b ) {
			return 0;
		}
		return ( $a < $b ) ? -1 : 1;
	}

	/**
	 * maybe_get_product_id_wpml.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 */
	function maybe_get_product_id_wpml( $product_id ) {
		if ( function_exists( 'icl_object_id' ) ) {
			global $sitepress;
			$product_id = icl_object_id( $product_id, 'product', true, $sitepress->get_default_language() );
		}
		return $product_id;
	}

	/**
	 * check_products_terms.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 */
	function check_products_terms( $products, $terms, $taxonomy ) {
		foreach ( $products as $product_id ) {
			$product_terms = get_the_terms( $product_id, $taxonomy );
			if ( empty( $product_terms ) ) {
				continue;
			}
			foreach( $product_terms as $product_term ) {
				if ( in_array( $product_term->term_id, $terms ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * check_products.
	 *
	 * @version 1.6.5
	 * @since   1.0.0
	 */
	function check_products( $products, $variations, $_products ) {
		$products_intersect = array_intersect( array_merge( $products, $variations ), $_products );
		return ( ! empty( $products_intersect ) );
	}

	/**
	 * check_shipping_classes.
	 *
	 * @version 1.1.0
	 * @since   1.1.0
	 */
	function check_shipping_classes( $products, $shipping_classes ) {
		foreach ( $products as $product_id ) {
			if ( $product = wc_get_product( $product_id ) ) {
				$shipping_class_id = ( 0 != ( $shipping_class_id = $product->get_shipping_class_id() ) ? $shipping_class_id : -1 );
				if ( in_array( $shipping_class_id, $shipping_classes ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * check_product_option.
	 *
	 * @version 1.2.1
	 * @since   1.2.1
	 */
	function check_product_option( $products, $option, $option_value ) {
		$is_product_in_cart = false;
		foreach ( $products as $product_id ) {
			if ( $product = wc_get_product( $product_id ) ) {
				if ( ( 'virtual' === $option && $product->is_virtual() ) || ( 'downloadable' === $option && $product->is_downloadable() ) ) {
					$is_product_in_cart = true;
					break;
				}
			}
		}
		if ( ( 'require' === $option_value && ! $is_product_in_cart ) || ( 'exclude' === $option_value && $is_product_in_cart ) ) {
			return false;
		}
		return true;
	}

	/**
	 * get_cart_total_for_visibility.
	 *
	 * While WooCommerce is calculating the fees, the cart total is not ready yet, and calling
	 * `calculate_totals()` again would never end. So we sum up the parts that are ready, i.e.,
	 * products, shipping, and the fees already added by other plugins.
	 *
	 * @version 1.9.10
	 * @since   1.9.10
	 */
	function get_cart_total_for_visibility() {
		$cart = WC()->cart;
		if ( doing_action( 'woocommerce_cart_calculate_fees' ) ) {
			return (
				(float) $cart->get_cart_contents_total() + (float) $cart->get_cart_contents_tax() +
				(float) $cart->get_shipping_total() + (float) $cart->get_shipping_tax() +
				array_sum( array_map( 'floatval', wp_list_pluck( $cart->get_fees(), 'amount' ) ) )
			);
		}
		$cart->calculate_totals();
		return $cart->get_total( 'edit' );
	}

	/**
	 * is_visible.
	 *
	 * @version 1.9.10
	 * @since   1.0.0
	 *
	 * @todo    (dev) min/max cart amount: do we need to `WC()->cart->calculate_totals()`?
	 * @todo    (dev) `alg_wc_ccf_field_visible`: rename to `alg_wc_custom_checkout_fields_field_visible`?
	 * @todo    (dev) move this to `Alg_WC_CCF_Frontend_Visibility` class?
	 */
	function is_visible( $i ) {

		// Always visible on empty cart
		if ( apply_filters( 'alg_wc_custom_checkout_fields_always_visible_on_empty_cart', false ) && isset( WC()->cart ) && WC()->cart->is_empty() ) {
			// Added for "One Page Checkout" plugin compatibility
			return true;
		}

		// Checking categories, tags, products, shipping classes, virtual products, downloadable products
		if ( isset( WC()->cart ) ) {

			// Getting options
			$categories_in         = alg_wc_ccf_get_field_option( 'categories_in', $i, array() );
			$tags_in               = alg_wc_ccf_get_field_option( 'tags_in', $i, array() );
			$products_in           = alg_wc_ccf_get_field_option( 'products_in', $i, array() );
			$shipping_classes_in   = alg_wc_ccf_get_field_option( 'shipping_classes_in', $i, array() );
			$virtual_products      = alg_wc_ccf_get_field_option( 'virtual_products', $i, '' );
			$downloadable_products = alg_wc_ccf_get_field_option( 'downloadable_products', $i, '' );

			if (
				! empty( $categories_in ) ||
				! empty( $tags_in ) ||
				! empty( $products_in ) ||
				! empty( $shipping_classes_in ) ||
				'' != $virtual_products ||
				'' != $downloadable_products
			) {

				// Getting cart product ids
				$products   = array();
				$variations = array();
				foreach ( WC()->cart->get_cart() as $cart_item_key => $values ) {
					$products[] = $this->maybe_get_product_id_wpml( $values['product_id'] );
					if ( ! empty( $values['variation_id'] ) ) {
						$variations[] = $this->maybe_get_product_id_wpml( $values['variation_id'] );
					}
				}

				// Checking categories
				if ( ! empty( $categories_in ) ) {
					if ( ! $this->check_products_terms( $products, $categories_in, 'product_cat' ) ) {
						return false;
					}
				}

				// Checking tags
				if ( ! empty( $tags_in ) ) {
					if ( ! $this->check_products_terms( $products, $tags_in, 'product_tag' ) ) {
						return false;
					}
				}

				// Checking products
				if ( ! empty( $products_in ) ) {
					if ( ! $this->check_products( $products, $variations, $products_in ) ) {
						return false;
					}
				}

				// Checking shipping classes
				if ( ! empty( $shipping_classes_in ) ) {
					if ( ! $this->check_shipping_classes( $products, $shipping_classes_in ) ) {
						return false;
					}
				}

				// Checking virtual products
				if ( '' != $virtual_products ) {
					if ( ! $this->check_product_option( $products, 'virtual', $virtual_products ) ) {
						return false;
					}
				}

				// Checking downloadable products
				if ( '' != $downloadable_products ) {
					if ( ! $this->check_product_option( $products, 'downloadable', $downloadable_products ) ) {
						return false;
					}
				}

			}
		}

		// Checking user roles
		$user_roles_in = alg_wc_ccf_get_field_option( 'user_roles_in', $i, array() );
		if ( ! empty( $user_roles_in ) ) {
			if ( ! alg_wc_ccf_is_user_role( $user_roles_in ) ) {
				return false;
			}
		}

		// Checking min/max cart amount
		$min_cart_amount = alg_wc_ccf_get_field_option( 'min_cart_amount', $i, 0 );
		$max_cart_amount = alg_wc_ccf_get_field_option( 'max_cart_amount', $i, 0 );
		if ( ( $min_cart_amount > 0 || $max_cart_amount > 0 ) && isset( WC()->cart ) ) {
			$cart_total = $this->get_cart_total_for_visibility() -
				( 'no' === alg_wc_ccf_get_field_option( 'cart_total_shipping', $i, 'yes' ) ? ( WC()->cart->get_shipping_total() + WC()->cart->get_shipping_tax() ) : 0 );
			$cart_total = apply_filters( 'alg_wc_ccf_min_max_cart_amount_cart_total', $cart_total, $i );
			if ( ( $min_cart_amount > 0 && $cart_total < $min_cart_amount ) || ( $max_cart_amount > 0 && $cart_total > $max_cart_amount ) ) {
				return false;
			}
		}

		// All passed
		return apply_filters( 'alg_wc_ccf_field_visible', true, $i, $this );

	}

	/**
	 * woocommerce_form_field_type_convert.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @todo    (dev) `'woocommerce_form_field_' . 'number'` etc. instead of `'woocommerce_form_field_' . 'text'`
	 */
	function woocommerce_form_field_type_convert( $field, $key, $args, $value ) {
		if ( isset( $args['custom_attributes']['display'] ) && in_array( $args['custom_attributes']['display'], array( 'number', 'color', 'search', 'url', 'range' ) ) ) {
			$field = str_replace( '<input type="text" class="input-text ', '<input type="' . $args['custom_attributes']['display'] . '" class="', $field );
		}
		return $field;
	}

	/**
	 * woocommerce_form_field_type_multiselect.
	 *
	 * @version 1.7.0
	 * @since   1.7.0
	 */
	function woocommerce_form_field_type_multiselect( $field, $key, $args, $value ) {
		if ( isset( $args['custom_attributes']['multiple'] ) && 'multiple' === $args['custom_attributes']['multiple'] ) {
			$field = str_replace( 'name="' . $key . '"', 'name="' . $key . '[]"', $field );
		}
		return $field;
	}

	/**
	 * get_checkbox_display_value.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 */
	function get_checkbox_display_value( $value, $field_nr ) {
		return ( $value ?
			alg_wc_ccf_get_field_option( 'type_checkbox_yes', $field_nr, __( 'Yes', 'custom-checkout-fields-for-woocommerce' ) ) :
			alg_wc_ccf_get_field_option( 'type_checkbox_no',  $field_nr, __( 'No', 'custom-checkout-fields-for-woocommerce' ) )
		);
	}

	/**
	 * remove_hidden_fields.
	 *
	 * WooCommerce saves everything the form sends, so a field that the customer did not see is taken out here.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function remove_hidden_fields( $data ) {
		for ( $i = 1; $i <= apply_filters( 'alg_wc_ccf_total_fields', 1 ); $i++ ) {
			if ( 'yes' === alg_wc_ccf_get_field_option( 'enabled', $i, 'no' ) && $this->is_visible( $i ) && ! $this->is_submitted( $i ) ) {
				$section = alg_wc_ccf_get_field_option( 'section', $i, 'billing' );
				foreach ( array_keys( $this->get_field_data( $i ) ) as $key ) {
					unset( $data[ $section . '_' . $key ] );
				}
			}
		}
		return $data;
	}

	/**
	 * sanitize_value.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function sanitize_value( $value, $type ) {
		$value = str_replace( '<', '&lt;', $value );
		return ( 'textarea' === $type && is_string( $value ) ? sanitize_textarea_field( $value ) : wc_clean( $value ) );
	}

	/**
	 * get_order_field_data.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function get_order_field_data( $i, $value, $value_meta_key, $data, $order_id ) {
		$field_data = array(
			'section'              => alg_wc_ccf_get_field_option( 'section', $i, 'billing' ),
			'type'                 => alg_wc_ccf_get_field_option( 'type', $i, 'text' ),
			'label'                => alg_wc_ccf_get_field_option( 'label', $i, '' ),
			'type_select_options'  => alg_wc_ccf_get_field_option( 'type_select_options', $i, '', 'update_order_meta' ),
			'type_checkbox_no'     => $this->get_checkbox_display_value( false, $i ),
			'type_checkbox_yes'    => $this->get_checkbox_display_value( true,  $i ),
			'_key'                 => ALG_WC_CCF_KEY,
			'_value_meta_key'      => $value_meta_key,
			'_field_nr'            => $i,
			'_value'               => $value,
			'_key_suffix'          => $data['key_suffix'],
			'_label_suffix'        => $data['label_suffix'],
			'_version'             => ALG_WC_CCF_VERSION,
		);
		return apply_filters( 'alg_wc_ccf_order_field_data', $field_data, $i, $order_id );
	}

	/**
	 * update_custom_checkout_fields_order_meta.
	 *
	 * @version 2.0.0
	 * @since   1.0.0
	 *
	 * @todo    (dev) customizable `$value_meta_key`?
	 * @todo    (dev) save all options instead, i.e., `$field_data = alg_get_field_data( $i );`
	 */
	function update_custom_checkout_fields_order_meta( $order_id ) {
		$fields_data = array();
		for ( $i = 1; $i <= apply_filters( 'alg_wc_ccf_total_fields', 1 ); $i++ ) {
			if ( 'yes' === alg_wc_ccf_get_field_option( 'enabled', $i, 'no' ) ) {
				if ( ! $this->is_submitted( $i ) ) {
					continue;
				}
				$section = alg_wc_ccf_get_field_option( 'section', $i, 'billing' );
				$type    = alg_wc_ccf_get_field_option( 'type', $i, 'text' );
				foreach ( $this->get_field_data( $i ) as $key => $data ) {
					$option_name = $section . '_' . $key;
					if (
						isset( $_POST[ $option_name ] ) || // phpcs:ignore WordPress.Security.NonceVerification.Missing
						'checkbox' === $type
					) {
						$value = (
							'checkbox' === $type ?
							$this->get_checkbox_display_value( isset( $_POST[ $option_name ] ), $i ) : // phpcs:ignore WordPress.Security.NonceVerification.Missing
							$this->sanitize_value( wp_unslash( $_POST[ $option_name ] ), $type ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing
						);
						$value          = apply_filters( 'alg_wc_ccf_order_value', $value, $i, $option_name, $order_id );
						$value_meta_key = '_' . $option_name;
						if ( ( $order = wc_get_order( $order_id ) ) ) {
							$order->update_meta_data( $value_meta_key, $value );
							$order->save();
						}
						$fields_data[] = $this->get_order_field_data( $i, $value, $value_meta_key, $data, $order_id );
					}
				}
			}
		}
		if ( ! empty( $fields_data ) ) {
			alg_wc_ccf_update_order_fields_data( $order_id, $fields_data );
		}
	}

}

endif;

return new Alg_WC_CCF_Frontend();
