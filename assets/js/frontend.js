/**
 * Highlights the pricing-table row (or tier card) that matches the quantity field and says
 * how many more items reach the next tier.
 */
( function () {
	function sync( input ) {
		var form = input.closest( 'form' );
		var scope = ( form && form.closest( '.product' ) ) || document;
		var qty = parseInt( input.value, 10 ) || 1;

		scope.querySelectorAll( '.kayce-dr-table tbody tr, .kayce-dr-card' ).forEach( function ( row ) {
			var min = parseInt( row.dataset.min, 10 ) || 1;
			var max = parseInt( row.dataset.max, 10 ) || 0;
			row.classList.toggle( 'is-active', qty >= min && ( ! max || qty <= max ) );
		} );

		scope.querySelectorAll( '.kayce-dr-offer' ).forEach( function ( offer ) {
			var table = offer.previousElementSibling;
			var next = table && Array.prototype.find.call( table.querySelectorAll( '[data-min]' ), function ( row ) {
				return ( parseInt( row.dataset.min, 10 ) || 1 ) > qty;
			} );

			offer.hidden = ! next;
			if ( next ) {
				offer.textContent = offer.dataset.template
					.replace( '{quantity}', parseInt( next.dataset.min, 10 ) - qty )
					.replace( '{discount}', next.dataset.discount );
			}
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
