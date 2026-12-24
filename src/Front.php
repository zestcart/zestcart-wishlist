<?php
/**
 * The storefront: a heart under Add to cart and on product cards, a wishlist link beside the
 * mini cart, the Wishlist page ([zestcart_wishlist]) and a Wishlist section in My account.
 *
 * Pages never print which products are saved: assets/wishlist.js fills the hearts in from the
 * shopper's list, so cached pages show the right state for everyone.
 *
 * @package ZC_Wishlist
 */

namespace ZC_Wishlist;

use ZestCart\Frontend\Blocks;
use ZestCart\Frontend\Pages;

defined( 'ABSPATH' ) || exit;

/**
 * Storefront.
 */
final class Front {

	/** Option: the Wishlist page's ID. */
	public const PAGE_OPTION = 'zcwl_page';

	/**
	 * True while the Wishlist page prints its own cards, which always get a heart (to remove).
	 *
	 * @var bool
	 */
	private static bool $listing = false;

	/**
	 * While a gift registry's cards print: whose ('own' or 'shared'), the share token and the
	 * wanted and bought counts.
	 *
	 * @var array{mode: string, token: string, wants: array<int, int>, bought: array<int, int>}|null
	 */
	private static ?array $registry = null;

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'wp_enqueue_scripts', array( self::class, 'assets' ) );
		add_action( 'zestcart_product_actions', array( self::class, 'product_button' ) );
		add_filter( 'zestcart_product_card_actions', array( self::class, 'card_button' ), 10, 2 );
		add_filter( 'render_block_zestcart/mini-cart', array( self::class, 'header_link' ) );
		add_filter( 'zestcart_account_sections', array( self::class, 'account_section' ) );
		add_shortcode( 'zestcart_wishlist', array( self::class, 'page_shortcode' ) );
		add_shortcode( 'zestcart_wishlist_link', array( self::class, 'link_shortcode' ) );
		add_action( 'admin_init', array( self::class, 'ensure_page' ) );
		add_action( 'template_redirect', array( self::class, 'no_cache' ) );
	}

	/**
	 * A setting from Settings → Extensions → Wishlist.
	 *
	 * @param string $key Key.
	 */
	public static function setting( string $key ): bool {
		return (bool) zestcart()->extensions->setting( 'wishlist', $key );
	}

	/**
	 * Registers the script and style; they load when a heart or the list is printed.
	 */
	public static function assets(): void {
		$dir = dirname( __DIR__ );
		// From the folder name, not plugins_url( '', __FILE__ ): that misreads symlinked plugins.
		$base = plugins_url( basename( $dir ) );
		wp_register_script( 'zcwl', $base . '/assets/wishlist.js', array( 'wp-i18n' ), (string) filemtime( $dir . '/assets/wishlist.js' ), true );
		wp_register_style( 'zcwl', $base . '/assets/wishlist.css', array(), (string) filemtime( $dir . '/assets/wishlist.css' ) );
		wp_set_script_translations( 'zcwl', 'zestcart-wishlist', $dir . '/languages' );
		$signed_in = is_user_logged_in();
		wp_add_inline_script(
			'zcwl',
			'window.zcwlConfig = ' . wp_json_encode(
				array(
					'signedIn' => $signed_in,
					// A signed-in shopper's list (their pages aren't cached); guests' is in the cookie.
					'items'    => $signed_in ? Lists::for_user( get_current_user_id() ) : array(),
					'guests'   => self::setting( 'guests' ),
					'cookie'   => Lists::COOKIE,
					'max'      => Lists::MAX,
					'rest'     => esc_url_raw( rest_url( Rest::NS . '/items' ) ),
					'nonce'    => $signed_in ? wp_create_nonce( 'wp_rest' ) : '',
					'login'    => esc_url_raw( Pages::url( 'account' ) ),
					'registry' => esc_url_raw( rest_url( Rest::NS . '/registry' ) ),
					'wanted'   => esc_url_raw( rest_url( Rest::NS . '/wanted' ) ),
					'store'    => esc_url_raw( rest_url( 'zestcart/v1/store/' ) ),
					'cart'     => esc_url_raw( Pages::url( 'cart' ) ),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Loads the script and style (once printed, wp_enqueue_* is a no-op).
	 */
	private static function enqueue(): void {
		wp_enqueue_script( 'zcwl' );
		wp_enqueue_style( 'zcwl' );
	}

	/**
	 * The heart icon.
	 */
	private static function heart(): string {
		return '<svg class="zcwl-heart" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M12 20.3s-7.6-4.6-9.4-9.4C1.3 7.6 3.5 4.2 7 4.2c2 0 3.5 1.1 5 3 1.5-1.9 3-3 5-3 3.5 0 5.7 3.4 4.4 6.7-1.8 4.8-9.4 9.4-9.4 9.4Z"/></svg>';
	}

	/**
	 * "Add to wishlist" under Add to cart (zestcart_product_actions).
	 *
	 * @param array<string, mixed> $product Product.
	 */
	public static function product_button( $product ): void {
		$id = (int) ( ( (array) $product )['id'] ?? 0 );
		if ( ! $id ) {
			return;
		}
		self::enqueue();
		printf(
			'<button type="button" class="zc-product__action zcwl-toggle" data-zcwl="%1$d" data-zcwl-text>%2$s<span data-zcwl-label>%3$s</span></button>',
			(int) $id,
			self::heart(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
			esc_html__( 'Add to wishlist', 'zestcart-wishlist' )
		);
	}

	/**
	 * A heart over a product card's image (zestcart_product_card_actions).
	 *
	 * @param string               $html    Buttons so far.
	 * @param array<string, mixed> $product Product list row.
	 */
	public static function card_button( $html, $product ): string {
		$product = (array) $product;
		if ( ! self::$listing && ! self::setting( 'cards' ) ) {
			return (string) $html;
		}
		self::enqueue();
		return (string) $html . sprintf(
			'<button type="button" class="zc-card__action zcwl-toggle" data-zcwl="%1$d" aria-pressed="false" aria-label="%2$s" title="%3$s">%4$s</button>',
			(int) ( $product['id'] ?? 0 ),
			/* translators: %s: product name. */
			esc_attr( sprintf( __( 'Save %s to wishlist', 'zestcart-wishlist' ), (string) ( $product['name'] ?? '' ) ) ),
			esc_attr__( 'Wishlist', 'zestcart-wishlist' ),
			self::heart() // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
		);
	}

	/**
	 * On a gift registry's cards: how many are wanted and bought, with a count to change (the
	 * owner's own list) or "Buy as a gift" (a shared registry).
	 *
	 * @param array<string, mixed> $product Product list row.
	 */
	private static function registry_bits( array $product ): string {
		$r  = self::$registry;
		$id = (int) ( $product['id'] ?? 0 );
		if ( ! $r || ! $id ) {
			return '';
		}
		$wanted = (int) ( $r['wants'][ $id ] ?? 1 );
		$bought = (int) ( $r['bought'][ $id ] ?? 0 );
		/* translators: %d: units bought as gifts so far. */
		$bought_text = sprintf( _n( '%d bought', '%d bought', $bought, 'zestcart-wishlist' ), $bought );
		if ( 'own' === $r['mode'] ) {
			return '<div class="zcwl-gift zcwl-gift--own"><label class="zcwl-gift__wanted"><span>' . esc_html__( 'Wanted', 'zestcart-wishlist' ) . '</span>'
				. '<input type="number" min="1" max="' . (int) Lists::MAX_WANTED . '" step="1" inputmode="numeric" value="' . $wanted . '" data-zcwl-wanted="' . $id . '"></label>'
				. '<span class="zcwl-gift__bought">' . esc_html( $bought_text ) . '</span></div>';
		}
		$left = max( 0, $wanted - $bought );
		$out  = '<div class="zcwl-gift' . ( $left ? '' : ' is-done' ) . '"><p class="zcwl-gift__count">'
			. ( $left
				/* translators: 1: units wanted, 2: units still needed. */
				? esc_html( sprintf( _n( 'Wanted %1$d · %2$d still needed', 'Wanted %1$d · %2$d still needed', $left, 'zestcart-wishlist' ), $wanted, $left ) )
				: esc_html__( 'All bought, thank you', 'zestcart-wishlist' ) )
			. '</p>';
		if ( $left ) {
			$simple = 'simple' === ( $product['type'] ?? 'simple' ) && ! (int) ( $product['variant_count'] ?? 0 ) && 'out_of_stock' !== ( $product['stock_status'] ?? '' );
			$out   .= $simple
				? '<button type="button" class="wp-element-button zcwl-gift__buy" data-zcwl-gift="' . esc_attr( $r['token'] ) . '" data-zcwl-product="' . $id . '">' . esc_html__( 'Buy as a gift', 'zestcart-wishlist' ) . '</button>'
				: '<a class="zcwl-gift__see" href="' . esc_url( (string) ( $product['url'] ?? '' ) ) . '">' . esc_html__( 'See the product', 'zestcart-wishlist' ) . '</a>';
		}
		return $out . '</div>';
	}

	/**
	 * The header link with a count: [zestcart_wishlist_link], and beside the mini cart.
	 */
	public static function link_html(): string {
		self::enqueue();
		return sprintf(
			'<a class="zcwl-link" href="%1$s">%2$s<span class="screen-reader-text">%3$s</span><span class="zcwl-link__count" data-zcwl-count hidden></span></a>',
			esc_url( self::url() ),
			self::heart(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
			esc_html__( 'Wishlist', 'zestcart-wishlist' )
		);
	}

	/**
	 * Puts the wishlist link before ZestCart's mini cart.
	 *
	 * @param string $html Mini cart HTML.
	 */
	public static function header_link( $html ): string {
		return self::setting( 'header' ) && '' !== trim( (string) $html ) ? self::link_html() . $html : (string) $html;
	}

	/**
	 * [zestcart_wishlist_link]
	 */
	public static function link_shortcode(): string {
		return self::link_html();
	}

	/**
	 * Where the Wishlist page is: the one made for it, else My account's Wishlist section.
	 */
	public static function url(): string {
		$id = (int) get_option( self::PAGE_OPTION );
		if ( $id && 'publish' === get_post_status( $id ) ) {
			return (string) get_permalink( $id );
		}
		return add_query_arg( 'section', 'wishlist', Pages::url( 'account' ) );
	}

	/**
	 * Makes the Wishlist page once (in the admin). A page the owner deleted isn't made again.
	 */
	public static function ensure_page(): void {
		if ( false !== get_option( self::PAGE_OPTION, false ) || ! current_user_can( 'publish_pages' ) ) {
			return;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => __( 'Wishlist', 'zestcart-wishlist' ),
				'post_name'    => 'wishlist',
				'post_content' => '<!-- wp:shortcode -->[zestcart_wishlist]<!-- /wp:shortcode -->',
			),
			true
		);
		update_option( self::PAGE_OPTION, is_wp_error( $id ) ? 0 : (int) $id, false );
	}

	/**
	 * The Wishlist page is different for every shopper: don't let it be cached.
	 */
	public static function no_cache(): void {
		$id = (int) get_option( self::PAGE_OPTION );
		if ( $id && is_page( $id ) ) {
			nocache_headers();
		}
	}

	/**
	 * [zestcart_wishlist]: the shopper's list, or a shared one (?list=token).
	 */
	public static function page_shortcode(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a share link, read only.
		$token = isset( $_GET['list'] ) ? sanitize_text_field( wp_unslash( $_GET['list'] ) ) : '';
		if ( '' !== $token ) {
			$owner = Lists::owner( $token );
			if ( ! $owner ) {
				return '<div class="zcwl-page"><p class="zcwl-empty">' . esc_html__( 'This wishlist link no longer works.', 'zestcart-wishlist' ) . '</p></div>';
			}
			if ( get_current_user_id() !== $owner ) {
				$user  = get_userdata( $owner );
				$name  = $user && '' !== $user->first_name ? $user->first_name : '';
				$title = '' !== $name
					/* translators: %s: the owner's first name. */
					? sprintf( __( '%s’s wishlist', 'zestcart-wishlist' ), $name )
					: __( 'A shared wishlist', 'zestcart-wishlist' );
				$reg = self::setting( 'registry' ) ? Lists::registry( $owner ) : array( 'title' => '' );
				if ( '' !== $reg['title'] ) {
					self::$registry = array(
						'mode'   => 'shared',
						'token'  => $token,
						'wants'  => Lists::wants( $owner ),
						'bought' => Lists::bought( $owner ),
					);
					$html           = self::list_html( Lists::for_user( $owner ), '', false, self::registry_head( $reg, $name ) );
					self::$registry = null;
					return $html;
				}
				return self::list_html( Lists::for_user( $owner ), $title, false );
			}
		}
		return self::own_html( Lists::current() );
	}

	/**
	 * The shopper's own list, with the registry's counts when it is one.
	 *
	 * @param array<int, int> $ids Product IDs.
	 */
	private static function own_html( array $ids ): string {
		$user = get_current_user_id();
		if ( $user && self::setting( 'registry' ) && '' !== Lists::registry( $user )['title'] ) {
			self::$registry = array(
				'mode'   => 'own',
				'token'  => '',
				'wants'  => Lists::wants( $user ),
				'bought' => Lists::bought( $user ),
			);
		}
		$html           = self::list_html( $ids, '', true );
		self::$registry = null;
		return $html;
	}

	/**
	 * The top of a shared registry: its title, whose it is, the date and the note.
	 *
	 * @param array{title: string, date: string, note: string} $reg  Registry.
	 * @param string                                           $name Owner's first name ('' if unknown).
	 */
	private static function registry_head( array $reg, string $name ): string {
		$kicker = '' !== $name
			/* translators: %s: the owner's first name. */
			? sprintf( __( '%s’s gift registry', 'zestcart-wishlist' ), $name )
			: __( 'Gift registry', 'zestcart-wishlist' );
		$out = '<header class="zcwl-registry-head"><p class="zcwl-registry-head__kicker">' . esc_html( $kicker ) . '</p>'
			. '<h2 class="zcwl-page__title">' . esc_html( $reg['title'] ) . '</h2>';
		if ( '' !== $reg['date'] ) {
			$out .= '<p class="zcwl-registry-head__date"><time datetime="' . esc_attr( $reg['date'] ) . '">' . esc_html( wp_date( (string) get_option( 'date_format' ), (int) strtotime( $reg['date'] . ' 12:00:00' ) ) ) . '</time></p>';
		}
		if ( '' !== $reg['note'] ) {
			$out .= '<p class="zcwl-registry-head__note">' . nl2br( esc_html( $reg['note'] ) ) . '</p>';
		}
		return $out . '<p class="zcwl-registry-head__help">' . esc_html__( 'Choose “Buy as a gift” and it’s counted here once your order is paid, so nobody buys the same thing twice.', 'zestcart-wishlist' ) . '</p></header>';
	}

	/**
	 * The owner's registry form: turn the list into a gift registry, or change its details.
	 */
	private static function registry_form(): string {
		$reg = Lists::registry( get_current_user_id() );
		$on  = '' !== $reg['title'];
		return '<form class="zcwl-registry" data-zcwl-registry-form><fieldset><legend>' . esc_html__( 'Gift registry', 'zestcart-wishlist' ) . '</legend>'
			. '<p class="zcwl-share__help">' . esc_html( $on
				? __( 'Your list is a gift registry. Friends who open your link see how many of each thing you’d like and buy them as gifts; what they buy is counted once their order is paid.', 'zestcart-wishlist' )
				: __( 'Moving house, getting married or celebrating? Give your list a name and it becomes a gift registry: friends see how many of each thing you’d like and buy them as gifts.', 'zestcart-wishlist' ) ) . '</p>'
			. '<div class="zcwl-registry__fields"><label><span>' . esc_html__( 'Occasion', 'zestcart-wishlist' ) . '</span><input type="text" name="title" maxlength="80" value="' . esc_attr( $reg['title'] ) . '" placeholder="' . esc_attr__( 'Sam and Alex’s housewarming', 'zestcart-wishlist' ) . '"></label>'
			. '<label><span>' . esc_html__( 'Date (optional)', 'zestcart-wishlist' ) . '</span><input type="date" name="date" value="' . esc_attr( $reg['date'] ) . '"></label>'
			. '<label class="zcwl-registry__note"><span>' . esc_html__( 'A note for your guests (optional)', 'zestcart-wishlist' ) . '</span><textarea name="note" rows="2" maxlength="300">' . esc_textarea( $reg['note'] ) . '</textarea></label></div>'
			. '<p class="zcwl-registry__actions"><button type="submit" class="wp-element-button">' . esc_html( $on ? __( 'Save the registry', 'zestcart-wishlist' ) : __( 'Make it a gift registry', 'zestcart-wishlist' ) ) . '</button>'
			. ( $on ? ' <button type="button" class="zcwl-registry__off" data-zcwl-registry-off>' . esc_html__( 'Turn the registry off', 'zestcart-wishlist' ) . '</button>' : '' )
			. '<span class="zcwl-registry__status" role="status"></span></p></fieldset></form>';
	}

	/**
	 * Adds Wishlist to My account.
	 *
	 * @param array<string, mixed> $sections Sections.
	 * @return array<string, mixed>
	 */
	public static function account_section( $sections ): array {
		$sections             = (array) $sections;
		$sections['wishlist'] = array(
			'label'  => __( 'Wishlist', 'zestcart-wishlist' ),
			'render' => static fn( \WP_User $user ) => self::own_html( Lists::for_user( $user->ID ) ),
		);
		return $sections;
	}

	/**
	 * A list of saved products as product cards.
	 *
	 * @param array<int, int> $ids   Product IDs.
	 * @param string          $title Heading ('' for none).
	 * @param bool            $own   The shopper's own list (hearts remove; share link shown).
	 * @param string          $head  HTML to print above the cards instead of the title.
	 */
	public static function list_html( array $ids, string $title, bool $own, string $head = '' ): string {
		self::enqueue();
		wp_enqueue_style( 'zestcart-store' );
		$items = $ids
			? zestcart()->products->list(
				array(
					'include'  => $ids,
					'orderby'  => 'include',
					'status'   => 'active',
					'per_page' => Lists::MAX,
				)
			)['items']
			: array();

		$out = '<div class="zcwl-page' . ( self::$registry ? ' is-registry' : '' ) . '"' . ( $own ? ' data-zcwl-own' : '' ) . '>' . $head;
		if ( '' !== $title ) {
			$out .= '<h2 class="zcwl-page__title">' . esc_html( $title ) . '</h2>';
		}
		$empty = '<div class="zcwl-empty"' . ( $items ? ' hidden' : '' ) . ' data-zcwl-empty>' . self::heart()
			. '<p class="zcwl-empty__title">' . esc_html( $own ? __( 'Your wishlist is empty', 'zestcart-wishlist' ) : __( 'Nothing saved here yet', 'zestcart-wishlist' ) ) . '</p>'
			. ( $own ? '<p>' . esc_html__( 'Tap the heart on any product to save it here for later.', 'zestcart-wishlist' ) . '</p>' : '' )
			. '<p><a class="wp-element-button" href="' . esc_url( Pages::url( 'shop' ) ) . '">' . esc_html__( 'Browse the shop', 'zestcart-wishlist' ) . '</a></p></div>';
		$out  .= $empty;

		if ( $items ) {
			if ( $own && ! is_user_logged_in() && self::setting( 'guests' ) ) {
				$out .= '<p class="zcwl-note">' . sprintf(
					/* translators: %s: "Log in" link. */
					esc_html__( 'Saved in this browser. %s to keep your wishlist on every device.', 'zestcart-wishlist' ),
					'<a href="' . esc_url( Pages::url( 'account' ) ) . '">' . esc_html__( 'Log in', 'zestcart-wishlist' ) . '</a>'
				) . '</p>';
			}
			$blocks        = new Blocks( zestcart()->products, zestcart()->orders, zestcart()->gateways, static fn() => zestcart()->cart() );
			$columns       = 4;
			$cards         = '';
			self::$listing = true;
			foreach ( $items as $i => $p ) {
				$card = $blocks->card( $p, $i, $columns );
				$end  = self::$registry ? strrpos( $card, '</li>' ) : false;
				// A registry's counts go at the foot of the card.
				$cards .= false === $end ? $card : substr_replace( $card, self::registry_bits( (array) $p ), $end, 0 );
			}
			self::$listing = false;
			$out          .= '<div class="zc-grid-block zcwl-list" data-zcwl-list><ul class="zc-grid" style="--zc-cols:' . (int) $columns . '">' . $cards . '</ul></div>';

			if ( $own && is_user_logged_in() ) {
				$link = add_query_arg( 'list', Lists::share_token( get_current_user_id() ), self::url() );
				$out .= '<div class="zcwl-share" data-zcwl-share-box><label for="zcwl-share-url">' . esc_html__( 'Share your wishlist', 'zestcart-wishlist' ) . '</label>'
					. '<p class="zcwl-share__help">' . esc_html__( 'Anyone with this link can see the products on your wishlist, and your first name.', 'zestcart-wishlist' ) . '</p>'
					. '<div class="zcwl-share__row"><input id="zcwl-share-url" type="text" readonly value="' . esc_attr( $link ) . '">'
					. '<button type="button" class="wp-element-button" data-zcwl-copy="' . esc_attr( $link ) . '">' . esc_html__( 'Copy link', 'zestcart-wishlist' ) . '</button></div></div>';
				if ( self::setting( 'registry' ) ) {
					$out .= self::registry_form();
				}
			} elseif ( $own && self::setting( 'registry' ) && ! self::setting( 'guests' ) ) {
				$out .= '<p class="zcwl-note">' . sprintf(
					/* translators: %s: "Log in" link. */
					esc_html__( '%s to share your list or make it a gift registry.', 'zestcart-wishlist' ),
					'<a href="' . esc_url( Pages::url( 'account' ) ) . '">' . esc_html__( 'Log in', 'zestcart-wishlist' ) . '</a>'
				) . '</p>';
			}
		}
		return $out . '</div>';
	}
}
