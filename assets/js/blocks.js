/**
 * Registers the VietQR payment method in the WooCommerce Checkout block.
 *
 * Plain ES2015 using the globals WordPress already loads (no build step):
 * the block only needs a label and the description; the QR code is shown
 * on the order confirmation page.
 */
( function ( wc, wp ) {
	'use strict';

	if ( ! wc || ! wc.wcBlocksRegistry || ! wc.wcSettings || ! wp || ! wp.element ) {
		return;
	}

	const settings = wc.wcSettings.getSetting( 'vietqr_data', {} );
	const decode = wp.htmlEntities ? wp.htmlEntities.decodeEntities : ( text ) => text;
	const el = wp.element.createElement;
	const title = decode( settings.title || '' ) || 'VietQR';

	const Content = () => el( 'div', { className: 'wc-vietqr-block-description' }, decode( settings.description || '' ) );

	const Label = ( props ) => {
		const PaymentMethodLabel = props.components && props.components.PaymentMethodLabel;
		return PaymentMethodLabel ? el( PaymentMethodLabel, { text: title } ) : el( 'span', null, title );
	};

	wc.wcBlocksRegistry.registerPaymentMethod( {
		name: 'vietqr',
		label: el( Label ),
		content: el( Content ),
		edit: el( Content ),
		canMakePayment: () => true,
		ariaLabel: title,
		supports: {
			features: Array.isArray( settings.supports ) ? settings.supports : [ 'products' ],
		},
	} );
} )( window.wc, window.wp );
