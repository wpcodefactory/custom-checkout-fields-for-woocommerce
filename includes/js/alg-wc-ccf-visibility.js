/**
 * alg-wc-ccf-visibility.js
 *
 * Shows or hides a field by the value of another field.
 *
 * @version 2.0.0
 * @since   2.0.0
 *
 * @author  Algoritmika Ltd.
 */

jQuery( function ( $ ) {

	function findParent( id ) {
		var byId = $( document.getElementById( id ) );
		// The ID of a radio field is on none of its buttons, or on a wrapper of the theme
		return ( byId.is( 'input, select, textarea' ) ? byId : $( 'input[type="radio"]' ).filter( function () {
			return id === this.name;
		} ) );
	}

	function isMatch( rule, parent ) {
		if ( parent.is( ':checkbox' ) ) {
			return parent.is( ':checked' );
		}
		var value = ( parent.is( ':radio' ) ? parent.filter( ':checked' ).val() : parent.val() );
		value = ( Array.isArray( value ) ? value.join( ',' ) : ( value || '' ) );
		return ( 'exact_value' === rule.action ? value === rule.value : '' !== value );
	}

	// All parts of a field: also the copies made for each product
	function rows( id ) {
		return $( '[id^="' + id + '"][id$="_field"]' ).filter( function () {
			return ( id + '_field' === this.id || 0 === this.id.indexOf( id + '_' ) );
		} );
	}

	function update() {
		var isFeeChanged = false;
		alg_wc_ccf_visibility.rules.forEach( function ( rule ) {
			var parent = findParent( rule.parent );
			if ( parent.length ) {
				var row = rows( rule.field ), isShown = isMatch( rule, parent );
				if ( row.length && ( 'none' !== row[0].style.display ) !== isShown && row.find( '.alg_wc_ccf_fee' ).length ) {
					isFeeChanged = true;
				}
				row.toggle( isShown );
			}
		} );
		return isFeeChanged;
	}

	function updateWithTotals() {
		if ( update() ) {
			$( document.body ).trigger( 'update_checkout' ); // A shown or hidden field can have a fee
		}
	}

	$( document.body ).on( 'change input', 'input, select, textarea', updateWithTotals ).on( 'updated_checkout', update );
	update();

} );
