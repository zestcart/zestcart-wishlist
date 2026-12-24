<?php
/**
 * Wishlist: loaded by ZestCart on `init` once its services exist.
 *
 * Shoppers save products with a heart (product page, product cards), see them on the Wishlist
 * page and in My account, and share their list with a link. Guests' lists live in their
 * browser and move to their account when they log in.
 *
 * @package ZC_Wishlist
 */

defined( 'ABSPATH' ) || exit;

foreach ( array( 'Lists', 'Rest', 'Front', 'Gifts' ) as $zestcart_wishlist_file ) {
	require_once __DIR__ . '/' . $zestcart_wishlist_file . '.php';
}

ZC_Wishlist\Lists::register();
ZC_Wishlist\Rest::register();
ZC_Wishlist\Front::register();
ZC_Wishlist\Gifts::register();

// Translations: PHP strings, and the storefront script's (languages/).
load_textdomain( 'zestcart-wishlist', dirname( __DIR__ ) . '/languages/zestcart-wishlist-' . determine_locale() . '.mo' );
