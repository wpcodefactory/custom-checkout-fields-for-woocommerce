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

	function update() {
		alg_wc_ccf_visibility.rules.forEach( function ( rule ) {
			var parent = findParent( rule.parent );
			if ( parent.length ) {
				$( document.getElementById( rule.field + '_field' ) ).toggle( isMatch( rule, parent ) );
			}
		} );
	}

	$( document.body ).on( 'change input', 'input, select, textarea', update ).on( 'updated_checkout', update );
	update();

} );
