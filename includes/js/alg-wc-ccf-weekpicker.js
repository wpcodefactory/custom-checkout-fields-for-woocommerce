/**
 * alg-wc-ccf-weekpicker.js
 *
 * @version 2.0.0
 * @since   1.0.0
 *
 * @author  Algoritmika Ltd.
 */

jQuery( document ).ready( function() {
	alg_wc_ccf_init_weekpickers();
	// WooCommerce prints parts of the checkout again when the totals change
	jQuery( document.body ).on( 'updated_checkout', alg_wc_ccf_init_weekpickers );
} );

function alg_wc_ccf_init_weekpickers() {
	/**
	 * Weekpicker.
	 *
	 * @version 1.4.3
	 * @since   1.0.0
	 *
	 * @todo    (test) `minDate` and `maxDate` (check "Datepicker")
	 * @todo    (dev) localization
	 * @todo    (dev) more options from "Datepicker", i.e., "Exclude days", "Exclude months", "Exclude dates", (maybe) "Timepicker addon"
	 */
	jQuery( "input[display='week']" ).each( function() {
		if ( jQuery( this ).data( "alg-wc-ccf-ready" ) ) {
			return;
		}
		jQuery( this ).data( "alg-wc-ccf-ready", true );
		jQuery( this ).datepicker( {
			dateFormat:        jQuery( this ).attr( "dateformat" ),
			minDate:           jQuery( this ).attr( "mindate" ),
			maxDate:           jQuery( this ).attr( "maxdate" ),
			firstDay:          jQuery( this ).attr( "firstday" ),
			changeYear:        jQuery( this ).attr( "changeyear" ),
			yearRange:         jQuery( this ).attr( "yearrange" ),
			showOtherMonths:   true,
			selectOtherMonths: true,
			changeMonth:       true,
			showWeek:          true,
			beforeShow:        function( dateText, inst ) {
				// for week highlighting
				jQuery( "body" ).on( "mousemove", ".ui-datepicker-calendar tbody tr", function() {
					jQuery( this ).find( "td a" ).addClass( "ui-state-hover" );
					jQuery( this ).find( ".ui-datepicker-week-col" ).addClass( "ui-state-hover" );
				} );
				jQuery( "body" ).on( "mouseleave", ".ui-datepicker-calendar tbody tr", function() {
					jQuery( this ).find( "td a" ).removeClass( "ui-state-hover" );
					jQuery( this ).find( ".ui-datepicker-week-col" ).removeClass( "ui-state-hover" );
				} );
			},
			onClose:           function( dateText, inst ) {
				var input = jQuery( this ), dateFormat = input.datepicker( "option", "dateFormat" ), date = null;
				try {
					date = jQuery.datepicker.parseDate( dateFormat, dateText, inst.settings );
				} catch ( e ) {
					// The box has a week already
				}
				if ( date ) {
					var firstDay = parseInt( input.datepicker( "option", "firstDay" ), 10 ) || 0;
					var start    = new Date( date.getFullYear(), date.getMonth(), date.getDate() - ( date.getDay() - firstDay + 7 ) % 7 );
					var end      = new Date( start.getFullYear(), start.getMonth(), start.getDate() + 6 );
					input.val(
						jQuery.datepicker.formatDate( dateFormat, start, inst.settings ) + " - " +
						jQuery.datepicker.formatDate( dateFormat, end, inst.settings )
					);
					inst.settings.defaultDate = start; // The calendar opens at the chosen week
				}
				// disable live listeners so they don't impact other instances
				jQuery( "body" ).off( "mousemove",  ".ui-datepicker-calendar tbody tr" );
				jQuery( "body" ).off( "mouseleave", ".ui-datepicker-calendar tbody tr" );
			},
		} );
	} );
}
