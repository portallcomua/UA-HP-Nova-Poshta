# UA HP Nova Poshta

WordPress / HivePress integration for person-to-person delivery requests through Nova Poshta.

## Current version

The current version is **1.7.0**.

## What it does

- Adds a Nova Poshta delivery order button to HivePress listing pages.
- Buyer searches a settlement from live Nova Poshta API suggestions and immediately receives all available branches/postomats (paginated full-city loading + local filtering).
- Works for both guests and logged-in buyers; guest orders reuse existing email accounts or create a buyer account automatically without blocking repeat buyers.
- Sends formatted recipient delivery details to the listing seller (normal user or Shop) via email and HivePress Messages.
- Automatically creates seller (`/seller-orders/`, `[ua_hpnp_seller_orders]`) and buyer (`/my-orders/`, `[ua_hpnp_buyer_orders]`) cabinet pages on activation.
- Sellers enter the 14-digit TTN after shipping at Nova Poshta; tracking statuses are fetched immediately and synced hourly via `TrackingDocument.getStatusDocuments`.


## Marketplace shipping policy (1.7.3)

BookMarket stores the buyer's delivery destination and sends the order details to the listing owner. Ordinary sellers and users with the Shop role follow the same process: pack the item and take it to a Nova Poshta branch. The postal operator processes the shipment. BookMarket does not ask sellers to create, enter, or track a TTN. The Nova Poshta API is used for buyer-side settlement and branch lookup only.
