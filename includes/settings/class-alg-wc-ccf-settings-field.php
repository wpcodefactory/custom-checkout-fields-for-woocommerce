<?php
/**
 * Custom Checkout Fields for WooCommerce - All Products Section Settings - Field
 *
 * @version 1.9.0
 * @since   1.0.0
 *
 * @author  Algoritmika Ltd.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_CCF_Settings_Field' ) ) :

class Alg_WC_CCF_Settings_Field extends Alg_WC_CCF_Settings_Section {

	/**
	 * field_nr.
	 *
	 * @version 1.8.1
	 * @since   1.0.0
	 */
	public $field_nr;

	/**
	 * Constructor.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 */
	function __construct( $field_nr ) {
		$this->id       = 'field_' . $field_nr;
		$this->desc     = __( 'Field', 'custom-checkout-fields-for-woocommerce' ) . ' #' . $field_nr;
		$this->field_nr = $field_nr;
		parent::__construct();
	}

	/**
	 * admin_script.
	 *
	 * @version 1.9.0
	 * @since   1.6.3
	 *
	 * @todo    (dev) move this to a JS file
	 */
	function admin_script() {
		?><script>
		jQuery( document ).ready( function() {
			// Variables
			var alg_wc_ccf_field_nr = <?php echo esc_attr( $this->field_nr ); ?>;
			var alg_wc_ccf_sections = [ 'select', 'checkbox', 'datepicker', 'timepicker', 'delivery', 'file' ];
			// On init
			alg_wc_ccf_handle_sections( jQuery( '#alg_wc_ccf_type_' + alg_wc_ccf_field_nr ).val() );
			// On change
			jQuery( '#alg_wc_ccf_type_' + alg_wc_ccf_field_nr ).on( 'change', function() { alg_wc_ccf_handle_sections( jQuery( this ).val() ) } );
			// alg_wc_ccf_handle_sections() function
			function alg_wc_ccf_handle_sections( val ) {
				// Hide all sections
				alg_wc_ccf_sections.forEach( function( section ) {
					jQuery( '#alg_wc_ccf_field_type_' + section + '_options_' + alg_wc_ccf_field_nr + '-description' ).closest( '.alg-wc-ccf-card' ).hide();
				} );
				// Show corresponding section if necessary
				var sections = [];
				switch ( val ) {
					case 'checkbox':
						sections = [ 'checkbox' ];
						break;
					case 'datepicker':
						sections = [ 'datepicker', 'delivery' ];
						break;
					case 'weekpicker':
						sections = [ 'datepicker' ];
						break;
					case 'timepicker':
						sections = [ 'timepicker' ];
						break;
					case 'file':
						sections = [ 'file' ];
						break;
					case 'multiselect':
					case 'select':
					case 'radio':
						sections = [ 'select' ];
						break;
				}
				sections.forEach( function( section ) {
					jQuery( '#alg_wc_ccf_field_type_' + section + '_options_' + alg_wc_ccf_field_nr + '-description' ).closest( '.alg-wc-ccf-card' ).show();
				} );
			}
		} );
		</script><?php
	}

	/**
	 * print_field_ids.
	 *
	 * Suggestions for the options that ask for a field ID.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function print_field_ids() {
		$fields = array();
		for ( $i = 1; $i <= apply_filters( 'alg_wc_ccf_total_fields', 1 ); $i++ ) {
			if ( $i !== (int) $this->field_nr && 'yes' === alg_wc_ccf_get_field_option( 'enabled', $i, 'no' ) ) {
				$fields[ alg_wc_ccf_get_field_option( 'section', $i, 'billing' ) . '_' . ALG_WC_CCF_KEY . '_' . $i ] = alg_wc_ccf_get_field_option( 'label', $i, '' );
			}
		}
		foreach ( array( 'billing', 'shipping' ) as $section ) {
			foreach ( WC()->countries->get_address_fields( '', $section . '_' ) as $id => $field ) {
				if ( ! isset( $fields[ $id ] ) && false === strpos( $id, ALG_WC_CCF_KEY ) && ! empty( $field['label'] ) ) {
					$fields[ $id ] = $field['label'];
				}
			}
		}
		echo '<datalist id="alg-wc-ccf-field-ids">';
		foreach ( $fields as $id => $label ) {
			echo '<option value="' . esc_attr( $id ) . '">' . esc_html( wp_strip_all_tags( $label ) ) . '</option>';
		}
		echo '</datalist>';
	}

	/**
	 * get_block_checkout_note.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	function get_block_checkout_note() {
		if ( ! class_exists( 'Alg_WC_CCF_Block_Checkout' ) || 'yes' !== alg_wc_ccf_get_option( 'block_checkout', 'no' ) || 'yes' !== alg_wc_ccf_get_field_option( 'enabled', $this->field_nr, 'no' ) ) {
			return '';
		}
		$reason = Alg_WC_CCF_Block_Checkout::get_reason( $this->field_nr );
		return (
			'' === $reason ?
			__( 'Classic checkout: shown. Block checkout: shown.', 'custom-checkout-fields-for-woocommerce' ) :
			sprintf(
				/* Translators: %s: Reason. */
				__( 'Classic checkout: shown. Block checkout: not shown, because %s.', 'custom-checkout-fields-for-woocommerce' ),
				$reason
			)
		);
	}

	/**
	 * get_settings.
	 *
	 * @version 2.0.0
	 * @since   1.0.0
	 */
	function get_settings() {
		add_action( 'admin_footer', array( $this, 'print_field_ids' ) );
		if ( 'yes' === alg_wc_ccf_get_option( 'hide_unrelated_type_options', 'no' ) ) {
			add_action( 'admin_footer', array( $this, 'admin_script' ) );
		}
		$options  = alg_get_wc_ccf_options();
		$settings = array();
		foreach ( $options as $option ) {
			if ( 'field_general_options' === $option['id'] && 'title' === $option['type'] ) {
				$option['title'] .= ' #' . $this->field_nr;
				$option['desc']  .= ' <code>' .
					'_' . alg_wc_ccf_get_field_option( 'section', $this->field_nr, 'billing' ) . '_' . ALG_WC_CCF_KEY . '_' . $this->field_nr . '</code>.' . '</em>';
			}
			if ( 'type' === $option['id'] ) {
				$option['desc'] = $this->get_block_checkout_note();
			}
			if ( 'multiselect' === $option['type'] && 'wc-product-search' === $option['class'] ) {
				$product_ids = alg_wc_ccf_get_field_option( $option['id'], $this->field_nr, array() );
				foreach ( $product_ids as $product_id ) {
					$product = wc_get_product( $product_id );
					if ( is_object( $product ) ) {
						$option['options'][ esc_attr( $product_id ) ] = esc_html( wp_strip_all_tags( $product->get_formatted_name() ) );
					}
				}
			}
			$option['id'] = $option['id'] . '_' . $this->field_nr;
			$settings[] = $option;
		}
		return $settings;
	}

}

endif;
