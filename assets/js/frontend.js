/**
 * Highlights the pricing-table row that matches the quantity field.
 */
( function () {
	function sync( input ) {
		var form = input.closest( 'form' );
		var scope = ( form && form.closest( '.product' ) ) || document;
		var qty = parseInt( input.value, 10 ) || 1;

		scope.querySelectorAll( '.kayce-dr-table tbody tr' ).forEach( function ( row ) {
			var min = parseInt( row.dataset.min, 10 ) || 1;
			var max = parseInt( row.dataset.max, 10 ) || 0;
			row.classList.toggle( 'is-active', qty >= min && ( ! max || qty <= max ) );
		} );
	}

	function init() {
		document.querySelectorAll( 'form.cart input.qty, .wc-block-add-to-cart-form input.qty' ).forEach( function ( input ) {
			sync( input );
			input.addEventListener( 'input', function () {
				sync( input );
			} );
			input.addEventListener( 'change', function () {
				sync( input );
			} );
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
