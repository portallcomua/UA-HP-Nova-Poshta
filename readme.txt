=== UA HP Nova Poshta ===
Contributors: uaserver
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.7.0
License: GPLv2 or later

Person-to-person Nova Poshta delivery requests and tracking cabinets for HivePress.

== Changelog ==

= 1.7.0 =
* Moved frontend script and styles to standalone assets (cache/defer safe).
* Fixed template block detection so the order button never disappears across themes.
* Added paginated full-city warehouse loading and instant list opening after city selection.
* Added automatic nonce recovery and clean JSON/network error handling.
* Allowed guest orders with existing emails without 409 blocking and normalized 9/10/11/12-digit Ukrainian phones.
* Added live tracking refresh button, API key test button, page recreation tool, and version display in admin menu.
