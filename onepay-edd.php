<?php
/**
 * Plugin Name: 01Pay — Crypto Payments for Easy Digital Downloads
 * Description: Accept USDT, USDC, BTC, ETH, TON, SOL and other coins in Easy Digital Downloads. The buyer picks the coin on the 01Pay page; the files open once the payment is confirmed on chain.
 * Version: 1.7.0
 * Requires Plugins: easy-digital-downloads
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: 01Pay
 * Author URI: https://01pay.io
 * License: GPL-3.0-or-later
 * Text Domain: onepay-edd
 *
 * The order is completed only after 01Pay itself says so: a signed webhook (or the buyer's return) makes the
 * plugin read the checkout from the API, and its order id and amount are checked against the order.
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/lib/OnePayLite.php';
require_once __DIR__ . '/lib/OnePayOrder.php';

const ONEPAY_EDD_META = '_onepay_checkout_id';

function onepay_edd_api() {
	return new OnePay_EDD_Lite( edd_get_option( 'onepay_base_url', OnePay_EDD_Order::URL ), edd_get_option( 'onepay_api_key', '' ) );
}
function onepay_edd_prefix() {
	return (string) edd_get_option( 'onepay_prefix', 'edd-' );
}
/** The order's number and a mark of its random key. */
function onepay_edd_ref( $order ) {
	return OnePay_EDD_Order::ref( $order->id, $order->payment_key );
}
function onepay_edd_rate() {
	return (string) edd_get_option( 'onepay_usd_rate', '' );
}
function onepay_edd_ready() {
	return OnePay_EDD_Lite::validKey( edd_get_option( 'onepay_api_key', '' ) )
		&& '' !== (string) edd_get_option( 'onepay_webhook_secret', '' )
		&& null !== OnePay_EDD_Order::price( 1000, edd_get_currency(), onepay_edd_rate() );
}

add_filter( 'edd_payment_gateways', function ( $gateways ) {
	$gateways['onepay'] = array(
		'admin_label'    => '01Pay — crypto',
		'checkout_label' => __( 'Crypto (USDT, BTC, ETH and more)', 'onepay-edd' ),
	);
	return $gateways;
} );

// Not offered to buyers until it can really take a payment.
add_filter( 'edd_enabled_payment_gateways', function ( $gateways ) {
	if ( ! is_admin() && isset( $gateways['onepay'] ) && ! onepay_edd_ready() ) {
		unset( $gateways['onepay'] );
	}
	return $gateways;
} );

add_action( 'edd_onepay_cc_form', '__return_false' ); // the coin is picked on the 01Pay page

add_filter( 'edd_settings_sections_gateways', function ( $sections ) {
	$sections['onepay'] = '01Pay';
	return $sections;
} );

add_filter( 'edd_settings_gateways', function ( $settings ) {
	$settings['onepay'] = array(
		'onepay_base_url'       => array( 'id' => 'onepay_base_url', 'name' => __( '01Pay address', 'onepay-edd' ), 'desc' => 'https://app.01pay.io', 'type' => 'text', 'std' => OnePay_EDD_Order::URL ),
		'onepay_api_key'        => array( 'id' => 'onepay_api_key', 'name' => __( 'API key', 'onepay-edd' ), 'desc' => __( '01Pay dashboard → API keys. Scopes: "Create invoices" and "Read invoices" only.', 'onepay-edd' ), 'type' => 'password' ),
		'onepay_webhook_secret' => array( 'id' => 'onepay_webhook_secret', 'name' => __( 'Webhook secret', 'onepay-edd' ), 'desc' => __( '01Pay dashboard → Webhooks → signing secret. For a test key, the secret shown with that key.', 'onepay-edd' ), 'type' => 'password' ),
		'onepay_usd_rate'       => array( 'id' => 'onepay_usd_rate', 'name' => __( 'USD per 1 unit of store currency', 'onepay-edd' ), 'desc' => __( 'Leave empty: 01Pay converts your prices itself at the current rate. Enter a number only to use your own rate, for example 1.08 for EUR.', 'onepay-edd' ), 'type' => 'text', 'size' => 'small' ),
		'onepay_prefix'         => array( 'id' => 'onepay_prefix', 'name' => __( 'Order id prefix', 'onepay-edd' ), 'desc' => __( 'Use a different one in every shop on the same 01Pay account.', 'onepay-edd' ), 'type' => 'text', 'size' => 'small', 'std' => 'edd-' ),
	);
	return $settings;
} );

add_action( 'edd_gateway_onepay', function ( $purchase ) {
	if ( ! wp_verify_nonce( $purchase['gateway_nonce'], 'edd-gateway' ) ) {
		wp_die( esc_html__( 'Nonce verification has failed', 'onepay-edd' ), '', array( 'response' => 403 ) );
	}
	$sorry = function ( $why, $order_id = 0 ) {
		edd_record_gateway_error( '01Pay', $why, $order_id );
		edd_set_error( 'onepay', __( 'Crypto payments are unavailable right now. Please try again in a minute.', 'onepay-edd' ) );
		edd_send_back_to_checkout( array( 'payment-mode' => 'onepay' ) );
	};
	$currency = edd_get_currency();
	$price    = OnePay_EDD_Order::price( $purchase['price'], $currency, onepay_edd_rate() );
	if ( null === $price || ! onepay_edd_ready() ) {
		$sorry( 'Not configured, or no rate for ' . $currency );
	}
	$order_id = edd_build_order( array(
		'price'        => $purchase['price'],
		'date'         => $purchase['date'],
		'user_email'   => $purchase['user_email'],
		'purchase_key' => $purchase['purchase_key'],
		'currency'     => $currency,
		'downloads'    => $purchase['downloads'],
		'user_info'    => $purchase['user_info'],
		'cart_details' => $purchase['cart_details'],
		'gateway'      => 'onepay',
		'status'       => 'pending',
	) );
	if ( ! $order_id ) {
		$sorry( 'Could not create the pending order.' );
	}
	try {
		$c = OnePay_EDD_Order::open( onepay_edd_api(), onepay_edd_prefix(), onepay_edd_ref( edd_get_order( $order_id ) ), edd_get_payment_amount( $order_id ), $price, array(
			'description'  => sprintf( 'Order #%s · %s', edd_get_payment_number( $order_id ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
			'success_url'  => add_query_arg( array( 'payment-confirmation' => 'onepay', 'payment_key' => $purchase['purchase_key'] ), edd_get_success_page_uri() ),
			'cancel_url'   => edd_get_checkout_uri(),
			'callback_url' => add_query_arg( 'edd-listener', 'onepay', home_url( '/' ) ),
		) );
	} catch ( Exception $e ) {
		$sorry( $e->getMessage(), $order_id );
	}
	edd_update_order_meta( $order_id, ONEPAY_EDD_META, $c['id'] );
	edd_insert_payment_note( $order_id, sprintf( '01Pay: checkout %s opened for %s.', $c['id'], OnePay_EDD_Order::money( $c ) ) );
	edd_empty_cart();
	wp_redirect( $c['pay_url'] ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- the 01Pay page, offsite by design
	exit;
} );

/** Apply a checkout, freshly read from the API, to its order. Once, whoever asks. */
function onepay_edd_settle( array $c ) {
	global $wpdb;
	$p = OnePay_EDD_Order::parse( onepay_edd_prefix(), $c['order_id'] ?? '' );
	if ( ! $p ) {
		return 'not ours';
	}
	$id   = (int) $p[0];
	$lock = 'onepay_edd_' . $wpdb->prefix . $id;
	$wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 15)', $lock ) );
	try {
		$order = edd_get_order( $id );
		if ( ! $order || 'onepay' !== $order->gateway || ! OnePay_EDD_Order::same( $p[0], onepay_edd_ref( $order ) ) ) {
			return 'no such order';
		}
		// Straight from the table: the webhook and the buyer's return come together, and EDD keeps the order it read before the lock.
		$status = (string) $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$wpdb->prefix}edd_orders WHERE id = %d", $id ) );
		if ( ! in_array( $status, array( 'pending', 'processing', 'abandoned', 'failed' ), true ) ) {
			$tx = OnePay_EDD_Lite::isPaid( $c ) ? OnePay_EDD_Order::txid( $c ) : '';
			if ( $tx && edd_get_payment_transaction_id( $id ) !== $tx && edd_get_order_meta( $id, '_onepay_extra', true ) !== $tx ) {
				edd_update_order_meta( $id, '_onepay_extra', $tx );
				edd_insert_payment_note( $id, '01Pay: one more payment came for this order (' . $tx . '). The money is in your 01Pay account: refund the buyer.' );
			}
			return 'already handled';
		}
		if ( OnePay_EDD_Lite::isPaid( $c ) ) {
			if ( ! OnePay_EDD_Order::pays( $c, onepay_edd_prefix(), onepay_edd_ref( $order ), $order->total, $order->currency, onepay_edd_rate() ) ) {
				if ( edd_get_order_meta( $id, '_onepay_mismatch', true ) !== $c['id'] ) {
					edd_update_order_meta( $id, '_onepay_mismatch', $c['id'] );
					edd_insert_payment_note( $id, '01Pay: ' . $c['id'] . ' is paid, but not for this total. The order was not completed; check it by hand.' );
				}
				return 'amount mismatch';
			}
			edd_set_payment_transaction_id( $id, OnePay_EDD_Order::txid( $c ), $order->total );
			edd_insert_payment_note( $id, '01Pay: paid ' . OnePay_EDD_Order::summary( $c ) );
			edd_update_payment_status( $id, 'complete' );
			return 'paid';
		}
		if ( 'late' === $c['status'] && edd_get_order_meta( $id, '_onepay_late', true ) !== $c['id'] ) {
			edd_update_order_meta( $id, '_onepay_late', $c['id'] );
			edd_insert_payment_note( $id, '01Pay: the payment came after the time to pay ran out. The order stays unpaid; the money is in your 01Pay account.' );
		}
		return 'waiting';
	} finally {
		$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
	}
}

add_action( 'init', function () {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- signed by 01Pay, not by a form
	if ( ! function_exists( 'edd_get_order' ) || ! isset( $_GET['edd-listener'] ) || 'onepay' !== $_GET['edd-listener'] ) {
		return;
	}
	nocache_headers();
	list( $ev, $code ) = OnePay_EDD_Order::webhook( edd_get_option( 'onepay_webhook_secret', '' ) );
	if ( ! $ev ) {
		status_header( $code );
		exit( 'refused' );
	}
	$checkout = (string) ( $ev['data']['checkout_id'] ?? '' );
	if ( '' === $checkout ) {
		exit( 'ignored' );
	}
	try {
		$c = onepay_edd_api()->getCheckout( $checkout ); // never trust the webhook body alone
	} catch ( Exception $e ) {
		status_header( 404 === $e->getCode() ? 200 : 502 );
		exit( 'retry' );
	}
	status_header( 200 );
	exit( esc_html( onepay_edd_settle( $c ) ) );
}, 20 );

// The buyer came back: ask the API before the receipt is shown.
add_action( 'template_redirect', function () {
	if ( ! function_exists( 'edd_get_order_by' ) || 'onepay' !== ( $_GET['payment-confirmation'] ?? '' ) || empty( $_GET['payment_key'] ) ) {
		return;
	}
	$order = edd_get_order_by( 'payment_key', sanitize_text_field( wp_unslash( $_GET['payment_key'] ) ) );
	if ( ! $order || 'onepay' !== $order->gateway || 'pending' !== $order->status ) {
		return;
	}
	$checkout = edd_get_order_meta( $order->id, ONEPAY_EDD_META, true );
	try {
		if ( $checkout ) {
			onepay_edd_settle( onepay_edd_api()->getCheckout( $checkout ) );
		}
	} catch ( Exception $e ) {
		edd_debug_log( '01Pay: ' . $e->getMessage() );
	}
} );
