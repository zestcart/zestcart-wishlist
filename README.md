<p align="center"><a href="https://zestcart.io/product/wishlist/?utm_source=github&utm_medium=logo&utm_campaign=zestcart-wishlist"><img src="https://zestcart.io/wp-content/uploads/2026/11/zestcart-wishlist-300x300.png" width="96" height="96" alt="ZestCart Wishlist"></a></p>

<h1 align="center">ZestCart Wishlist</h1>

<p align="center"><b>Shoppers save products with a heart, find them on a Wishlist page and in My account, share the list with a link, and can turn it into a gift registry that friends buy from.</b></p>

<p align="center"><img src="https://img.shields.io/badge/version-1.1.0-ffcc00" alt="Version 1.1.0"> <img src="https://img.shields.io/badge/PHP-8.1%2B-777bb4" alt="PHP 8.1+"> <img src="https://img.shields.io/badge/WordPress-6.7%2B-21759b" alt="WordPress 6.7+"> <img src="https://img.shields.io/badge/licence-GPL--2.0--or--later-blue" alt="GPL-2.0-or-later"> <img src="https://img.shields.io/badge/price-free-2ea44f" alt="Free"></p>

<p align="center"><a href="https://zestcart.io/product/wishlist/?utm_source=github&amp;utm_medium=readme&amp;utm_campaign=zestcart-wishlist">Product page</a> · <a href="https://zestcart.io/docs/?utm_source=github&amp;utm_medium=readme&amp;utm_campaign=zestcart-wishlist">Docs</a> · <a href="https://zestcart.io/add-ons/?utm_source=github&amp;utm_medium=readme&amp;utm_campaign=zestcart-wishlist">All add-ons</a> · <a href="https://zestcart.io/support/?utm_source=github&amp;utm_medium=readme&amp;utm_campaign=zestcart-wishlist">Support</a></p>

> A free add-on for **[ZestCart](https://zestcart.io/?utm_source=github&utm_medium=readme&utm_campaign=zestcart-wishlist)**, the free e-commerce plugin for WordPress with 0% transaction fees. Needs the [ZestCart plugin](https://github.com/zestcart/zestcart) (0.1 or newer) to be installed and active.

Shoppers save products with a heart, find them on a Wishlist page and in My account, and share their list with a link, or turn it into a gift registry that friends buy from. Guests can save without an account.

## What you get

- **A heart on every product.** Under Add to cart on product pages, and on product cards in the shop, categories and related products.
- **A header link with a count.** Next to the cart, so the list is always one click away.
- **A Wishlist page.** Created for you at /wishlist/, with the newest saves first.
- **In My account.** The same list, in the customer’s account.
- **Share with a link.** Signed-in shoppers copy a link that shows their list to anyone, and others can save those products to their own list.
- **Gift registry.** Moving house, getting married or celebrating? Shoppers name the occasion, add a date and a note, and say how many of each product they'd like. Friends open the share link and choose "Buy as a gift": the gift is marked in the cart and the order, and what's bought is counted once the order is paid, so nobody buys the same thing twice.
- **Guests welcome.** A guest’s list is kept in their browser and moves into their account when they log in or sign up.
- **Cache-friendly.** Pages never print who saved what, so cached pages are right for everyone.

## Screenshots

![The Wishlist page, with saved products and filled hearts. Guests are reminded to log in to keep the list on every device.](https://zestcart.io/wp-content/themes/zestcart-io/assets/product-shots/front-wishlist.webp?v=6b138539)

*The Wishlist page, with saved products and filled hearts. Guests are reminded to log in to keep the list on every device.*

## Good to know

- Products taken off sale drop out of lists on their own.
- Gift registries need an account, so the share link lasts and the counts are kept.
- Switch off guest saving, the shop hearts or gift registries in Settings → Extensions → Wishlist.
- Shortcodes are included for themes and menus.

[Read the guide in the docs →](https://zestcart.io/docs/customers/?utm_source=github&utm_medium=readme&utm_campaign=zestcart-wishlist)

## Install

1. Install and activate the [ZestCart](https://github.com/zestcart/zestcart) plugin.
2. Download **zestcart-wishlist.zip** from the [latest release](../../releases/latest) or from the [product page](https://zestcart.io/product/wishlist/?utm_source=github&utm_medium=readme&utm_campaign=zestcart-wishlist).
3. In WordPress go to **Plugins → Add New → Upload Plugin**, choose the zip and click **Install Now**, then **Activate**.

Or install it in one click from **ZestCart → Add-ons** inside your store.

**Requires:** WordPress 6.7+, PHP 8.1+, ZestCart 0.1+.

## Setup and technical details

Free add-on. Shoppers save products with a heart, find them on a Wishlist page and in My
account, share the list with a link, and can turn it into a gift registry.

### What shoppers get

- **A heart under Add to cart** on every product page ("Add to wishlist" / "In your wishlist").
- **A heart on product cards** in the shop, categories and related products (on hover; always
  on phones). A saved product's heart stays filled.
- **A wishlist link next to the cart** in the header, with a count.
- **The Wishlist page** (made at `/wishlist/` when the add-on is turned on): the saved products,
  newest first. Pressing a heart there takes the product off the list.
- **My account → Wishlist**: the same list.
- **Share link**: signed-in shoppers can copy a link that shows their list (and first name) to
  anyone. Anyone opening it can save those products to their own list.

- **Gift registry**: signed-in shoppers can name an occasion ("Sam and Alex's housewarming"),
  add a date and a note, and say how many of each product they'd like. Friends who open the share
  link see the occasion, how many of each thing are still needed and a **Buy as a gift** button.
  The gift's cart line reads "Gift for …", and once the order is paid the units count as bought
  on the registry, so nobody buys the same thing twice. Products with options (variants) link to
  their page instead and aren't counted.

Guests can save without an account: their list is kept in a cookie in their browser and moves
into their account when they log in or create one. Products taken off sale (draft or archived)
drop out of lists on their own.

### Settings (Settings → Extensions → Wishlist)

| | Default | |
| --- | --- | --- |
| Guests can save products without an account | On | Off: the heart sends guests to log in. |
| Show the heart on products in the shop | On | The product page always has it. |
| Show a wishlist link next to the cart in the header | On | Beside ZestCart's mini cart block. |
| Shoppers can turn their wishlist into a gift registry | On | Off: no registry form, and shared lists show no counts. |

### Shortcodes

- `[zestcart_wishlist]`: the shopper's list (the Wishlist page holds it).
- `[zestcart_wishlist_link]`: the heart link with a count, for a header or menu.

### Caching

Pages never print which products are saved: `assets/wishlist.js` fills the hearts in from the
shopper's list, so cached product and shop pages are right for everyone. The Wishlist page
itself is sent with no-cache headers.

### For developers

- Storage: user meta `zcwl_items` (product IDs, newest first, at most 200); guests' cookie `zcwl`
  (IDs joined with dots).
- `POST /wp-json/zestcart-wishlist/v1/items` `{ product_id, saved }` for signed-in shoppers
  (cookie auth with `X-WP-Nonce`); answers `{ items }`.
- `POST /wp-json/zestcart-wishlist/v1/registry` `{ title, date, note }` (an empty title turns
  the registry off) and `POST /wp-json/zestcart-wishlist/v1/wanted` `{ product_id, wanted }`.
- Registry storage: user meta `zcwl_registry` (title, Y-m-d date, note), `zcwl_wants` (product
  ID => count; 1 when unset) and `zcwl_bought` (product ID => units bought as gifts).
- A gift is a cart item with data `zcwl_for` (the share token), kept only when that registry is
  live and has the product. On `zestcart_order_paid` the units are added to the owner's
  `zcwl_bought`, once per order (order meta `zcwl_gifts_counted`).
- Action `zestcart_wishlist_changed( int $user_id, int $product_id, bool $saved )` after a
  signed-in shopper saves or removes a product.
- The filled heart's colour is the CSS variable `--zcwl-heart`.

Uses ZestCart's `zestcart_product_actions`, `zestcart_product_card_actions`,
`zestcart_account_sections`, `zestcart_cart_item_data`, `zestcart_cart_line` and
`zestcart_order_paid` hooks.

### Translations

French, Spanish, Russian and Arabic, from `languages/translations.json`:
`python3 ../zestcart/bin/addon-i18n.py .`

## Changelog

### 1.1.0

- Gift registries: shoppers name the occasion, add a date and a note, and say how many of each product they would like. Friends open the share link and choose Buy as a gift; the gift is marked in the cart and the order, and what is bought is counted once the order is paid. A new setting turns registries off. Translated into French, Spanish, Russian and Arabic.

### 1.0.1

- Empty-list heading uses the text colour; more room between the header heart and the cart.

### 1.0.0

- First release.

## Support

Questions or a bug? Open an [issue](../../issues) or ask on [zestcart.io/support](https://zestcart.io/support/?utm_source=github&utm_medium=readme&utm_campaign=zestcart-wishlist). Guides for every feature are in the [ZestCart docs](https://zestcart.io/docs/?utm_source=github&utm_medium=readme&utm_campaign=zestcart-wishlist).

## More from ZestCart

- [ZestCart](https://github.com/zestcart/zestcart): the free e-commerce plugin for WordPress
- [Free and paid add-ons](https://zestcart.io/add-ons/?utm_source=github&utm_medium=readme&utm_campaign=zestcart-wishlist): payments, shipping, marketing, bookings, subscriptions and more
- [Themes](https://zestcart.io/themes/?utm_source=github&utm_medium=readme&utm_campaign=zestcart-wishlist): store themes built for ZestCart
- [ZestCart One](https://zestcart.io/one/?utm_source=github&utm_medium=readme&utm_campaign=zestcart-wishlist): a complete store and website on your own hosting, no WordPress needed

## Licence

GPL-2.0-or-later. See [LICENSE](LICENSE). © ZestCart, [zestcart.io](https://zestcart.io/?utm_source=github&utm_medium=readme&utm_campaign=zestcart-wishlist).
