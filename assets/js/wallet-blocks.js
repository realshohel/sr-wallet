(function () {
	'use strict';

	if (
		!window.wc ||
		!window.wc.wcBlocksRegistry ||
		typeof window.wc.wcBlocksRegistry.registerPaymentMethod !== 'function' ||
		!window.wc.wcSettings ||
		typeof window.wc.wcSettings.getSetting !== 'function' ||
		!window.wp ||
		!window.wp.element ||
		typeof window.wp.element.createElement !== 'function'
	) {
		return;
	}

	var registerPaymentMethod = window.wc.wcBlocksRegistry.registerPaymentMethod;
	var createElement = window.wp.element.createElement;
	var settings = window.wc.wcSettings.getSetting('sr_wallet_data', {});

	var amountToNumber = function (value) {
		if (value === null || typeof value === 'undefined' || value === '') {
			return 0;
		}

		var number = Number(value);
		return isFinite(number) ? number : 0;
	};

	var getCartTotal = function (props) {
		if (!props) {
			return 0;
		}

		// WooCommerce passes CartTotals to canMakePayment().
		if (props.cartTotals && typeof props.cartTotals.total_price !== 'undefined') {
			var minorUnit = Number.isFinite(Number(settings.currency_minor_unit)) ? Number(settings.currency_minor_unit) : 2;
			return amountToNumber(props.cartTotals.total_price) / Math.pow(10, minorUnit);
		}

		// Keep a compatibility fallback for environments exposing totals
		// through the billing object.
		if (props.billing && props.billing.cartTotal) {
			var legacyTotal = props.billing.cartTotal;
			if (typeof legacyTotal === 'object' && legacyTotal !== null && typeof legacyTotal.value !== 'undefined') {
				legacyTotal = legacyTotal.value;
			}
			var legacyMinorUnit = Number.isFinite(Number(settings.currency_minor_unit)) ? Number(settings.currency_minor_unit) : 2;
			return amountToNumber(legacyTotal) / Math.pow(10, legacyMinorUnit);
		}

		return 0;
	};

	var formatPrice = function (amount) {
		var currency = settings.currency || '';
		var decimals = Number.isFinite(Number(settings.currency_minor_unit)) ? Number(settings.currency_minor_unit) : 2;
		var value = amountToNumber(amount).toFixed(decimals);
		return value + (currency ? ' ' + currency : '');
	};

	var Content = function () {
		return createElement(
			'div',
			{ className: 'srw-blocks-wallet-content' },
			createElement('div', null, settings.description || 'Pay using your available wallet balance.'),
			createElement('div', null,
				createElement('strong', null, 'Available wallet balance: ' + formatPrice(settings.balance))
			)
		);
	};

	var Label = function () {
		return createElement('span', null, settings.title || 'Wallet Balance');
	};

	registerPaymentMethod({
		name: 'sr_wallet',
		title: settings.title || 'Wallet Balance',
		description: settings.description || 'Pay using your available wallet balance.',
		label: createElement(Label),
		ariaLabel: settings.title || 'Wallet Balance',
		content: createElement(Content),
		edit: createElement(Content),
		gatewayId: 'sr_wallet',
		paymentMethodId: 'sr_wallet',
		canMakePayment: function (props) {
			var balance = amountToNumber(settings.balance);
			var total = getCartTotal(props);

			return balance > 0 && total > 0 && balance + 0.0000001 >= total;
		},
		supports: {
			features: Array.isArray(settings.supports) ? settings.supports : ['products']
		}
	});
})();
