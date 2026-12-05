# UA HP Nova Poshta

WordPress / HivePress integration for person-to-person Nova Poshta delivery orders.

## Current version: 1.6.2

- Guest AJAX endpoints for settlement, warehouse, street search and order submission.
- Separate Nova Poshta delivery city reference and settlement reference.
- Hidden address fields are enabled/required only for courier-to-address delivery.
- Warehouse search runs through Nova Poshta FindByString with paginated server-side loading and a versioned `ua_hpnp_wh_v2_` cache.
- Frontend checkout uses a standalone script file, readyState initialization, delegated modal clicks, keyboard-selectable results and visible network/API errors.
- Guest orders using an existing email are linked to that account without automatic login; the buyer receives the order details by email.
- Seller order cabinet: `[ua_hpnp_seller_orders]`.
- Buyer order cabinet: `[ua_hpnp_buyer_orders]`; the plugin creates `/my-orders/` and `/seller-orders/` pages on activation.
- Seller enters the TTN created under their own Nova Poshta account. The plugin does not create shipments or collect COD money.
- Tracking is checked by WP-Cron and status changes are emailed to buyer and seller.
- A delivery request does not process item payment; buyer and seller settle payment and COD directly.

## Installation

1. Upload the ZIP in WordPress → Plugins → Add New → Upload Plugin.
2. Open Settings → UA HP Nova Poshta and enter the Nova Poshta API key. The shared key is used for address directory and tracking lookup, not as a shared sender identity for creating shipments.
3. Keep HivePress active.
4. Verify the pages `/seller-orders/` and `/my-orders/` exist. When HivePress Shops is active, seller orders are also embedded in `/shop-account/`.

## Seller workflow

Buyer submits the delivery request from a listing. The listing author receives the recipient's details by email and in the seller cabinet. The seller creates a TTN using their own Nova Poshta account/app or at a branch, then enters or corrects the TTN in the cabinet. Buyer and seller receive tracking status changes by email.

## Pay Box

PRO service slug: `ua-hp-nova-poshta`. Configure Freemius product, plan, checkout and webhook centrally in UA Project Manager → UA Pay Box. Payment credentials are not stored in this plugin.

## Updates

Permanent package: https://github.com/portallcomua/UA-HP-Nova-Poshta/releases/latest/download/ua-hp-nova-poshta.zip
