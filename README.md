# UA HP Nova Poshta

WordPress / HivePress integration for person-to-person delivery requests through Nova Poshta.

## What it does

- Adds a delivery order button to HivePress listing pages.
- Buyer selects a Nova Poshta settlement from live API suggestions.
- Free mode supports delivery to a Nova Poshta branch.
- Lifetime PRO unlocks parcel lockers and courier delivery to a street address.
- Branches, parcel lockers, streets and settlements are selected from Nova Poshta API data; selected references are verified server-side.
- Stores the request in WordPress admin and sends details to the seller through HivePress Messages (when available) and email.
- Does not sell goods, collect payment for the item, calculate marketplace commissions, or create an electronic waybill / TTN. The seller sends the parcel independently.

## Requirements

- WordPress 6.0+
- PHP 7.4+
- HivePress
- Nova Poshta API key

## Installation

1. Upload and activate the ZIP from WordPress → Plugins → Add New → Upload Plugin.
2. Open Settings → UA HP Nova Poshta.
3. Add the Nova Poshta API key.
4. Make sure HivePress is active.
5. On a public listing page, the buyer must be signed in to submit a delivery request.

## Delivery flow

1. Buyer and seller agree on the item through HivePress Messages.
2. Buyer clicks the Nova Poshta delivery button on the listing.
3. Buyer enters recipient name and phone number, selects a settlement, then chooses a branch, parcel locker (PRO), or courier street address (PRO).
4. The request is saved and sent to the seller. The seller creates the shipment independently in Nova Poshta.

## PRO and payments

The plugin registers service slug `ua-hp-nova-poshta` in UA Project Manager → Pay Box.

Recommended price: **$19.99 one-time payment for one website**. Configure the Freemius product and one-time lifetime plan in UA Project Manager → Pay Box → Services. Set the service duration to `9999` days (unlimited) and use a non-recurring / lifetime Freemius plan. The UA Project Manager webhook activates PRO after confirmed Freemius payment.

Privat Konvert remains a manual-confirmation payment option. Set its access term to `9999` days and activate the buyer in UA Project Manager after checking the transfer.

The lifetime entitlement is site-wide: the plugin checks PRO status for administrator accounts on the WordPress site. Product IDs, plan IDs, secrets and payment settings are managed centrally in UA Project Manager and are not stored in this plugin.

## Languages

The interface supports Ukrainian and English. Ukrainian is selected for the `uk` WordPress locale; English is used for other locales.

## Current version

The current development version is 1.3.6. The GitHub Actions release workflow runs PHP syntax validation, creates an installable ZIP and publishes a release.

## Version 1.3.6 fixes

- Completes Ukrainian/English localization for administration, API errors and saved order details.
- Removes the administrator lookup limit when checking site-wide PRO entitlement.

## Version 1.3.5 fixes

- Allows administrators to submit a delivery request for their own listings.
- Supplies all required HivePress Message sender fields so seller conversations can be saved.
- Keeps admin self-orders in the order records and sends the notification email without creating a self-conversation.
- Completes Ukrainian/English localization for delivery placeholders, validation errors and seller notifications.

## Version 1.3.4 fixes

- Renders the order button from the listing footer, independent of the theme's content loop or HivePress template blocks.
- Fixes the admin Pay Box asset hook for the top-level plugin menu.
- Corrects the direct settings link.

## Version 1.3.3 fixes

- Adds a dedicated top-level Nova Poshta menu in WordPress admin.
- Adds a theme-independent listing-content fallback for the delivery button.
- Registers the inline-only frontend script correctly.

## Automatic updates and releases

The plugin checks the latest GitHub Release and supports WordPress plugin auto-updates. Every release contains the stable ZIP:

`https://github.com/portallcomua/UA-HP-Nova-Poshta/releases/latest/download/ua-hp-nova-poshta.zip`

To publish a new version, update the `Version` header and `UA_HPNP_VERSION` constant in `ua-hp-nova-poshta.php` to the same new version, then push to `main`. GitHub Actions validates PHP syntax, builds the ZIP and publishes the release automatically.

## Security and privacy

Nova Poshta API credentials are stored in the WordPress options table. API calls are proxied through the WordPress server. Use HTTPS and restrict administrator access. Recipient name, phone and delivery details are stored with the delivery request and sent to the seller.
