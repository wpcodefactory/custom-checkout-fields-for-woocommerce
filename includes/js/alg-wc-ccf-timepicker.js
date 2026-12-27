/**
 * alg-wc-ccf-timepicker.js
 *
 * @version 2.0.0
 * @since   1.0.0
 *
 * @author  Algoritmika Ltd.
 */

jQuery( document ).ready( function() {
	alg_wc_ccf_init_timepickers();
	// WooCommerce prints parts of the checkout again when the totals change
	jQuery( document.body ).on( 'updated_checkout', alg_wc_ccf_init_timepickers );
} );

function alg_wc_ccf_init_timepickers() {
	/**
	 * Timepicker.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 *
	 * @todo    (dev) localization
	 */
	jQuery( "input[display='time']" ).each( function() {
		if ( jQuery( this ).data( "alg-wc-ccf-ready" ) ) {
			return;
		}
		jQuery( this ).data( "alg-wc-ccf-ready", true );
		jQuery( this ).timepicker( {
			timeFormat: jQuery( this ).attr( "timeformat" ),
			interval:   jQuery( this ).attr( "interval" ),
			minTime:    jQuery( this ).attr( "mintime" ),
			maxTime:    jQuery( this ).attr( "maxtime" ),
		} );
	} );
}
