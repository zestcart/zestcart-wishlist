<?php
/**
 * Gifts from a registry: "Buy as a gift" on a shared registry adds the product with the list's
 * token (`zcwl_for`) as cart data. The cart line says who it's for, and once the order is paid
 * the units count as bought on that registry.
 *
 * @package ZC_Wishlist
 */

namespace ZC_Wishlist;

defined( 'ABSPATH' ) || exit;

/**
 * Registry gifts.
 */
final class Gifts {

	/** Order meta: set once the order's gifts have been counted. */
	private const COUNTED_META = 'zcwl_gifts_counted';

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_filter( 'zestcart_cart_item_data', array( self::class, 'item_data' ), 10, 3 );
		add_filter( 'zestcart_cart_line', array( self::class, 'line' ), 10, 2 );
		add_action( 'zestcart_order_paid', array( self::class, 'count' ) );
	}

	/**
	 * The registry a token opens, if it's a live registry with this product on it.
	 *
	 * @param string $token      Share token.
	 * @param int    $product_id Product.
	 * @return int Owner, or 0.
	 */
	public static function owner_for( string $token, int $product_id ): int {
		if ( ! Front::setting( 'registry' ) ) {
			return 0;
		}
		$owner = Lists::owner( $token );
		if ( ! $owner || '' === Lists::registry( $owner )['title'] ) {
			return 0;
		}
		return in_array( $product_id, Lists::for_user( $owner ), true ) ? $owner : 0;
	}

	/**
	 * Keeps the registry token on a gift's cart line.
	 *
	 * @param array|\WP_Error      $clean      Data kept so far.
	 * @param array<string, mixed> $data       What the shopper sent.
	 * @param int                  $product_id Product.
	 * @return array|\WP_Error
	 */
	public static function item_data( $clean, $data, $product_id ) {
		if ( is_wp_error( $clean ) || ! is_array( $data ) || empty( $data['zcwl_for'] ) ) {
			return $clean;
		}
		$token = (string) $data['zcwl_for'];
		if ( ! self::owner_for( $token, (int) $product_id ) ) {
			return $clean;
		}
		$clean             = (array) $clean;
		$clean['zcwl_for'] = $token;
		return $clean;
	}

	/**
	 * "Gift for …" under the product name in the cart, checkout and order.
	 *
	 * @param array<string, mixed> $line Cart line.
	 * @param array<string, mixed> $item Cart item.
	 * @return array<string, mixed>
	 */
	public static function line( $line, $item ): array {
		$line  = (array) $line;
		$token = (string) ( $item['data']['zcwl_for'] ?? '' );
		if ( '' === $token ) {
			return $line;
		}
		$owner = Lists::owner( $token );
		$title = $owner ? Lists::registry( $owner )['title'] : '';
		if ( '' === $title ) {
			return $line;
		}
		/* translators: %s: the registry's title, e.g. "Sam and Alex's housewarming". */
		$gift                  = sprintf( __( 'Gift for %s', 'zestcart-wishlist' ), $title );
		$label                 = (string) ( $line['variant_label'] ?? '' );
		$line['variant_label'] = trim( $label . ( '' !== $label ? ' · ' : '' ) . $gift );
		return $line;
	}

	/**
	 * Counts an order's gifts on their registries, once, when it's paid.
	 *
	 * @param int $order_id Order.
	 */
	public static function count( $order_id ): void {
		$order_id = (int) $order_id;
		$orders   = zestcart()->orders;
		$order    = $order_id ? $orders->find( $order_id ) : null;
		if ( ! $order || '' !== (string) $orders->meta( $order_id, self::COUNTED_META ) ) {
			return;
		}
		$counted = false;
		foreach ( (array) ( $order['items'] ?? array() ) as $item ) {
			$token = (string) ( $item['data']['zcwl_for'] ?? '' );
			$pid   = (int) ( $item['product_id'] ?? 0 );
			if ( '' === $token || ! $pid ) {
				continue;
			}
			$owner = Lists::owner( $token );
			if ( $owner ) {
				Lists::add_bought( $owner, $pid, (int) ( $item['quantity'] ?? 0 ) );
				$counted = true;
			}
		}
		if ( $counted ) {
			$orders->update_meta( $order_id, self::COUNTED_META, gmdate( 'c' ) );
		}
	}
}
