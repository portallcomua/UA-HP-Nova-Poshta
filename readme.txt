=== UA HP Nova Poshta ===
Contributors: portallcomua
Tags: hivepress, nova-poshta, delivery, shipping
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.6.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Person-to-person Nova Poshta delivery orders for HivePress listings. The website does not collect item payments or COD proceeds.

== Description ==

Guest buyers can search settlements and warehouses and submit delivery orders. Sellers receive buyer and delivery details, create a TTN under their own Nova Poshta identity, and enter the TTN in their seller cabinet. Buyer and seller receive tracking updates.

The plugin uses a site API key for address lookup and tracking only. It does not create shipments using a shared sender identity.

Shortcodes: [ua_hpnp_seller_orders], [ua_hpnp_buyer_orders].

== Installation ==

1. Upload and activate the ZIP.
2. Open Settings > UA HP Nova Poshta and enter the Nova Poshta API key.
3. Keep HivePress active.
4. Check /seller-orders/ and /my-orders/ after activation.

== Changelog ==

= 1.6.2 =
* Replace the false script handle with a standalone frontend asset and robust fetch/error handling.
* Search and paginate warehouses server-side using FindByString and a versioned cache.
* Support keyboard selection, automatic warehouse list opening, and guest orders linked to an existing email without auto-login.
* Correct warehouse name matching for UTF-8.

= 1.6.0 =
* Add public AJAX endpoints for guest delivery requests and address search.
* Fix required fields hidden for branch / parcel locker delivery.
* Separate DeliveryCity and settlement Ref for Nova Poshta API calls.
* Paginate and compact cached warehouse data; validate from cache first.
* Add buyer order cabinet and create seller/buyer cabinet pages.
* Prevent duplicate listing order buttons.

= 1.5.2 =
* Prevent guest accounts from being created when a logged-in seller tries to order their own listing.
* Send shipment tracking status updates to both buyer and seller.
