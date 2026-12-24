<?php
/**
 * REST: a signed-in shopper saves or removes a product. Guests' lists stay in their browser,
 * so they never call this.
 *
 * POST /wp-json/zestcart-wishlist/v1/items { product_id, saved } → { items }
 * POST /wp-json/zestcart-wishlist/v1/registry { title, date, note } → { registry }
 * POST /wp-json/zestcart-wishlist/v1/wanted { product_id, wanted } → { wants }
 *
 * @package ZC_Wishlist
 */

namespace ZC_Wishlist;

use WP_Error;
use WP_REST_Request;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * Wishlist API.
 */
final class Rest {

	public const NS = 'zestcart-wishlist/v1';

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'rest_api_init', array( self::class, 'routes' ) );
	}

	/**
	 * Routes.
	 */
	public static function routes(): void {
		$signed_in = static fn() => is_user_logged_in() ? true : new WP_Error( 'zcwl_signed_out', __( 'Please log in to save products.', 'zestcart-wishlist' ), array( 'status' => 401 ) );
		register_rest_route(
			self::NS,
			'/registry',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => static function ( WP_REST_Request $r ) {
					if ( ! Front::setting( 'registry' ) ) {
						return new WP_Error( 'zcwl_no_registry', __( 'Gift registries are turned off in this shop.', 'zestcart-wishlist' ), array( 'status' => 403 ) );
					}
					return array(
						'registry' => Lists::save_registry(
							get_current_user_id(),
							array(
								'title' => (string) $r['title'],
								'date'  => (string) $r['date'],
								'note'  => (string) $r['note'],
							)
						),
					);
				},
				'permission_callback' => $signed_in,
				'args'                => array(
					'title' => array(
						'type'    => 'string',
						'default' => '',
					),
					'date'  => array(
						'type'    => 'string',
						'default' => '',
					),
					'note'  => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/wanted',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => static function ( WP_REST_Request $r ) {
					$id = (int) $r['product_id'];
					if ( ! in_array( $id, Lists::for_user( get_current_user_id() ), true ) ) {
						return new WP_Error( 'zcwl_not_saved', __( 'That product isn’t on your list.', 'zestcart-wishlist' ), array( 'status' => 404 ) );
					}
					return array( 'wants' => (object) Lists::set_wanted( get_current_user_id(), $id, (int) $r['wanted'] ) );
				},
				'permission_callback' => $signed_in,
				'args'                => array(
					'product_id' => array(
						'type'     => 'integer',
						'required' => true,
						'minimum'  => 1,
					),
					'wanted'     => array(
						'type'     => 'integer',
						'required' => true,
						'minimum'  => 1,
						'maximum'  => Lists::MAX_WANTED,
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/items',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( self::class, 'toggle' ),
				// Cookie sign-in: WordPress checks the X-WP-Nonce header before this runs.
				'permission_callback' => $signed_in,
				'args'                => array(
					'product_id' => array(
						'type'     => 'integer',
						'required' => true,
						'minimum'  => 1,
					),
					'saved'      => array(
						'type'     => 'boolean',
						'required' => true,
					),
				),
			)
		);
	}

	/**
	 * Saves or removes one product.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array{items: array<int, int>}|WP_Error
	 */
	public static function toggle( WP_REST_Request $request ) {
		$id    = (int) $request['product_id'];
		$saved = (bool) $request['saved'];
		if ( $saved ) {
			$p = zestcart()->products->find( $id );
			if ( ! $p || 'active' !== ( $p['status'] ?? '' ) ) {
				return new WP_Error( 'zcwl_no_product', __( 'That product isn’t available.', 'zestcart-wishlist' ), array( 'status' => 404 ) );
			}
		}
		return array( 'items' => Lists::toggle( get_current_user_id(), $id, $saved ) );
	}
}
