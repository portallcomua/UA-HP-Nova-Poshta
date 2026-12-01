# UA HP Nova Poshta

WordPress integration for HivePress listings. Buyers can submit a Nova Poshta cash-on-delivery delivery request from a listing page. The plugin stores the request in WordPress, sends the seller a HivePress message when HivePress Messages is available, and emails the seller.

## Requirements

- WordPress 6.0+
- PHP 7.4+
- HivePress
- Nova Poshta API key

## Installation

1. Install and activate the ZIP from WordPress → Plugins → Add New → Upload Plugin.
2. Open Settings → UA HP Nova Poshta.
3. Add the Nova Poshta API key.
4. Make sure HivePress is active.
5. On a public listing page, the buyer can use the delivery button. The buyer must be signed in.

## Orders

Requests are stored in the WordPress admin under **Order NP**. The seller receives the order details through HivePress Messages (if available) and email. This plugin creates a delivery request; it does not create a Nova Poshta shipment or a TTN automatically.

## Payments / PRO

The plugin registers the service slug `ua-hp-nova-poshta` in the embedded UA Project Manager Pay Box when that integration is available. Configure Freemius and Privat Konvert in **UA Project Manager → Pay Box → Services**. Product IDs, plan IDs, API secrets, prices and payment settings remain in UA Project Manager; they are not duplicated in this plugin.

## Languages

The interface supports Ukrainian and English. Ukrainian is selected for the `uk` WordPress locale; English is used for other locales.

## Automatic updates and releases

The plugin checks the latest GitHub Release and supports WordPress plugin auto-updates. Every release contains the stable ZIP:

`https://github.com/portallcomua/UA-HP-Nova-Poshta/releases/latest/download/ua-hp-nova-poshta.zip`

To publish a new version, update the `Version` header and `UA_HPNP_VERSION` constant in `ua-hp-nova-poshta.php` to the same new version, then push to `main`. GitHub Actions validates PHP syntax, builds the ZIP and publishes the release automatically.

## Important

Nova Poshta API credentials are stored in the WordPress options table. Use HTTPS on the website and restrict administrator access. Cash-on-delivery terms, shipping price and transfer fees are determined by Nova Poshta.
