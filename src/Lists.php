<?php
/**
 * Where wishlists live: a signed-in shopper's in their user meta, a guest's in a cookie the
 * storefront script writes (so pages can stay cached). When a guest logs in or creates an
 * account, the cookie's products move into their account.
 *
 * @package ZC_Wishlist
 */

namespace ZC_Wishlist;

defined( 'ABSPATH' ) || exit;

/**
 * Wishlist storage.
 */
final class Lists {

	/** User meta: product IDs, most recently saved first. */
	public const META = 'zcwl_items';

	/** User meta: the token in the shopper's share link. */
	public const SHARE_META = 'zcwl_share';

	/** Guest cookie: product IDs joined with dots. */
	public const COOKIE = 'zcwl';

	/** Most products one list keeps. */
	public const MAX = 200;

	/**
	 * Hooks.
	 */
	public static function register(): void {
		// Fires on every log-in, including right after ZestCart creates an account.
		add_action( 'set_logged_in_cookie', array( self::class, 'merge_on_login' ), 10, 4 );
	}

	/**
	 * Cleans a list of product IDs: positive, unique, in order, at most MAX.
	 *
	 * @param mixed $ids IDs.
	 * @return array<int, int>
	 */
	public static function clean( $ids ): array {
		$ids = array_values( array_unique( array_filter( array_map( 'intval', is_array( $ids ) ? $ids : array() ), static fn( $id ) => $id > 0 ) ) );
		return array_slice( $ids, 0, self::MAX );
	}

	/**
	 * A user's saved products.
	 *
	 * @param int $user_id User.
	 * @return array<int, int>
	 */
	public static function for_user( int $user_id ): array {
		return $user_id ? self::clean( get_user_meta( $user_id, self::META, true ) ) : array();
	}

	/**
	 * Replaces a user's list.
	 *
	 * @param int             $user_id User.
	 * @param array<int, int> $ids     Product IDs.
	 * @return array<int, int> The list as saved.
	 */
	public static function save( int $user_id, array $ids ): array {
		$ids = self::clean( $ids );
		if ( $ids ) {
			update_user_meta( $user_id, self::META, $ids );
		} else {
			delete_user_meta( $user_id, self::META );
		}
		return $ids;
	}

	/**
	 * Saves or removes one product for a user.
	 *
	 * @param int  $user_id    User.
	 * @param int  $product_id Product.
	 * @param bool $saved      True to save, false to remove.
	 * @return array<int, int>
	 */
	public static function toggle( int $user_id, int $product_id, bool $saved ): array {
		$ids = array_values( array_diff( self::for_user( $user_id ), array( $product_id ) ) );
		if ( $saved ) {
			array_unshift( $ids, $product_id );
		}
		$ids = self::save( $user_id, $ids );

		/**
		 * Fires when a signed-in shopper saves a product to their wishlist or removes it.
		 *
		 * @param int  $user_id    User.
		 * @param int  $product_id Product.
		 * @param bool $saved      True when saved, false when removed.
		 */
		do_action( 'zestcart_wishlist_changed', $user_id, $product_id, $saved );
		return $ids;
	}

	/**
	 * The guest list from the cookie.
	 *
	 * @return array<int, int>
	 */
	public static function from_cookie(): array {
		$raw = isset( $_COOKIE[ self::COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) : '';
		return '' === $raw ? array() : self::clean( explode( '.', $raw ) );
	}

	/**
	 * The current visitor's list: their account's, or the guest cookie's.
	 *
	 * @return array<int, int>
	 */
	public static function current(): array {
		return is_user_logged_in() ? self::for_user( get_current_user_id() ) : self::from_cookie();
	}

	/**
	 * Moves a guest's saved products into the account they just logged in to.
	 *
	 * @param string $cookie  Auth cookie (unused).
	 * @param int    $expire  Expiry (unused).
	 * @param int    $expires Expiry (unused).
	 * @param int    $user_id User.
	 */
	public static function merge_on_login( $cookie, $expire, $expires, $user_id ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- hook signature.
		$guest = self::from_cookie();
		if ( ! $guest || ! $user_id ) {
			return;
		}
		// The guest's newest first, then what the account already had.
		self::save( (int) $user_id, array_merge( $guest, self::for_user( (int) $user_id ) ) );
		unset( $_COOKIE[ self::COOKIE ] );
		if ( ! headers_sent() ) {
			setcookie(
				self::COOKIE,
				'',
				array(
					'expires'  => time() - YEAR_IN_SECONDS,
					'path'     => '/',
					'secure'   => is_ssl(),
					'samesite' => 'Lax',
				)
			);
		}
	}

	/**
	 * The token for a user's share link, made the first time it's needed.
	 *
	 * @param int $user_id User.
	 */
	public static function share_token( int $user_id ): string {
		$token = (string) get_user_meta( $user_id, self::SHARE_META, true );
		if ( ! preg_match( '/^[a-zA-Z0-9]{20}$/', $token ) ) {
			$token = wp_generate_password( 20, false );
			update_user_meta( $user_id, self::SHARE_META, $token );
		}
		return $token;
	}

	/** User meta: the gift registry's details (title, date, note). */
	public const REGISTRY_META = 'zcwl_registry';

	/** User meta: how many of each product the registry asks for (product ID => count; 1 when unset). */
	public const WANTS_META = 'zcwl_wants';

	/** User meta: how many of each product have been bought as gifts (product ID => count). */
	public const BOUGHT_META = 'zcwl_bought';

	/** Most of one product a registry can ask for. */
	public const MAX_WANTED = 99;

	/**
	 * A user's gift registry details. An empty title means the list isn't a registry.
	 *
	 * @param int $user_id User.
	 * @return array{title: string, date: string, note: string}
	 */
	public static function registry( int $user_id ): array {
		$raw = $user_id ? get_user_meta( $user_id, self::REGISTRY_META, true ) : array();
		$raw = is_array( $raw ) ? $raw : array();
		return self::clean_registry( $raw );
	}

	/**
	 * Cleans registry details: a title of up to 80 characters, a Y-m-d date or '', a note of up to 300.
	 *
	 * @param array<string, mixed> $in Details.
	 * @return array{title: string, date: string, note: string}
	 */
	public static function clean_registry( array $in ): array {
		$date = (string) ( $in['date'] ?? '' );
		$dt   = \DateTime::createFromFormat( '!Y-m-d', $date );
		return array(
			'title' => mb_substr( sanitize_text_field( (string) ( $in['title'] ?? '' ) ), 0, 80 ),
			'date'  => $dt && $dt->format( 'Y-m-d' ) === $date ? $date : '',
			'note'  => mb_substr( sanitize_textarea_field( (string) ( $in['note'] ?? '' ) ), 0, 300 ),
		);
	}

	/**
	 * Saves a user's registry details (all empty turns the registry off).
	 *
	 * @param int                  $user_id User.
	 * @param array<string, mixed> $in      Details.
	 * @return array{title: string, date: string, note: string}
	 */
	public static function save_registry( int $user_id, array $in ): array {
		$clean = self::clean_registry( $in );
		if ( '' === $clean['title'] ) {
			delete_user_meta( $user_id, self::REGISTRY_META );
			return self::clean_registry( array() );
		}
		update_user_meta( $user_id, self::REGISTRY_META, $clean );
		return $clean;
	}

	/**
	 * Product ID => count, from a user meta map.
	 *
	 * @param int    $user_id User.
	 * @param string $key     Meta key.
	 * @return array<int, int>
	 */
	private static function counts( int $user_id, string $key ): array {
		$raw = $user_id ? get_user_meta( $user_id, $key, true ) : array();
		$out = array();
		foreach ( is_array( $raw ) ? $raw : array() as $id => $n ) {
			if ( (int) $id > 0 && (int) $n > 0 ) {
				$out[ (int) $id ] = min( 9999, (int) $n );
			}
		}
		return $out;
	}

	/**
	 * How many of each saved product the registry asks for (products not listed want 1).
	 *
	 * @param int $user_id User.
	 * @return array<int, int>
	 */
	public static function wants( int $user_id ): array {
		return self::counts( $user_id, self::WANTS_META );
	}

	/**
	 * Sets how many of a product the registry asks for.
	 *
	 * @param int $user_id    User.
	 * @param int $product_id Product.
	 * @param int $wanted     1 to MAX_WANTED.
	 * @return array<int, int> All the counts.
	 */
	public static function set_wanted( int $user_id, int $product_id, int $wanted ): array {
		$wants  = self::wants( $user_id );
		$saved  = self::for_user( $user_id );
		$wanted = max( 1, min( self::MAX_WANTED, $wanted ) );
		if ( 1 === $wanted ) {
			unset( $wants[ $product_id ] );
		} else {
			$wants[ $product_id ] = $wanted;
		}
		// Forget products that are no longer on the list.
		$wants = array_intersect_key( $wants, array_flip( $saved ) );
		if ( $wants ) {
			update_user_meta( $user_id, self::WANTS_META, $wants );
		} else {
			delete_user_meta( $user_id, self::WANTS_META );
		}
		return $wants;
	}

	/**
	 * How many of each product have been bought as gifts from this registry.
	 *
	 * @param int $user_id User.
	 * @return array<int, int>
	 */
	public static function bought( int $user_id ): array {
		return self::counts( $user_id, self::BOUGHT_META );
	}

	/**
	 * Counts gifts bought (once an order is paid).
	 *
	 * @param int $user_id    Registry owner.
	 * @param int $product_id Product.
	 * @param int $quantity   Units.
	 */
	public static function add_bought( int $user_id, int $product_id, int $quantity ): void {
		if ( $user_id < 1 || $product_id < 1 || $quantity < 1 ) {
			return;
		}
		$bought                = self::bought( $user_id );
		$bought[ $product_id ] = min( 9999, ( $bought[ $product_id ] ?? 0 ) + $quantity );
		update_user_meta( $user_id, self::BOUGHT_META, $bought );
	}

	/**
	 * Whose list a share token opens, or 0.
	 *
	 * @param string $token Token.
	 */
	public static function owner( string $token ): int {
		if ( ! preg_match( '/^[a-zA-Z0-9]{20}$/', $token ) ) {
			return 0;
		}
		$users = get_users(
			array(
				'meta_key'   => self::SHARE_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value' => $token, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'number'     => 1,
				'fields'     => 'ID',
			)
		);
		return (int) ( $users[0] ?? 0 );
	}
}
