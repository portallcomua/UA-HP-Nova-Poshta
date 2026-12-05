=== UA HP Nova Poshta ===
Contributors: portallcomua
Tags: hivepress, nova-poshta, delivery, shipping
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.5.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Person-to-person Nova Poshta delivery requests on HivePress listing pages. Buyer and seller arrange item payment and shipping terms directly.

== Description ==

Adds a delivery request form to HivePress listings. Buyers select settlements and delivery addresses from Nova Poshta API suggestions. Free mode supports branches. Lifetime PRO unlocks parcel lockers and courier delivery to a street address. Requests are stored in WordPress and sent to the seller through HivePress Messages (when available) and email.

The plugin does not process item payments and does not create TTN / electronic waybills. The seller sends the parcel independently.

Integrates with UA Project Manager Pay Box for Freemius and Privat Konvert payments.

== Installation ==

1. Upload and activate the plugin ZIP.
2. Open Settings > UA HP Nova Poshta.
3. Enter your Nova Poshta API key.
4. Activate HivePress.
5. Configure the product, one-time lifetime Freemius plan and payment methods in UA Project Manager > Pay Box > Services.

== PRO ==

Recommended price: $19.99 one-time for one website. Configure the Freemius plan as a one-time lifetime purchase and set the UA Project Manager service duration to 9999 days. Freemius payment is activated automatically after webhook confirmation. Privat Konvert requires manual payment confirmation in UA Project Manager.

== Changelog ==

= 1.5.2 =
* Prevent guest accounts from being created when a logged-in seller tries to order their own listing.
* Send shipment tracking status updates to both buyer and seller.

= 1.3.6 =
* Complete Ukrainian and English localization for admin order details and API errors.
* Check all administrator accounts for site-wide PRO entitlement.

= 1.3.5 =
* Allow administrators to submit delivery requests for their own listings.
* Fix required HivePress Message sender fields and seller notifications.
* Complete Ukrainian and English delivery form and notification strings.

= 1.3.4 =
* Rendered the order button from the listing footer for theme-independent visibility.
* Fixed the top-level admin menu Pay Box asset hook and settings link.

= 1.3.3 =
* Added a dedicated top-level admin menu.
* Added a listing content fallback for themes that do not render the HivePress template block.
* Fixed registration of the inline frontend script.

= 1.3.2 =
* Validate that selected branch or parcel locker matches its Nova Poshta category.

= 1.3.1 =
* Clarified person-to-person payment and delivery terms; no cash-on-delivery requirement.
* Added Nova Poshta street search and courier address delivery.
* Added parcel locker selection.
* Added lifetime PRO entitlement via UA Project Manager Pay Box.
* Added site-wide PRO checks for WordPress administrators.
* Kept branch delivery available in Free.
* Clarified person-to-person delivery workflow; no TTN creation.
* Fixed Pay Box checkout integration to use the supported frontend asset loader.
