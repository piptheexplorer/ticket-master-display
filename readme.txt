=== Ticketmaster Events Sunderland ===
Contributors: philyork
Tags: events, ticketmaster, sunderland, calendar, tickets
Requires at least: 6.2
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display upcoming Ticketmaster events for Sunderland or any configured location using the Ticketmaster Discovery API.

== Description ==

Ticketmaster Events Sunderland provides a responsive event grid, keyword and category filters, pagination, transient caching, and a configurable default search location.

Features:

* Ticketmaster Discovery API v2 integration.
* Sunderland defaults.
* Search by city or postcode and radius.
* Keyword and Ticketmaster classification filters.
* Responsive one-to-four-column event grid.
* Event images, dates, times, venues and price ranges.
* API test and cache-clearing tools.
* Hourly WordPress cron cache warm-up.
* Accessible server-rendered output with no front-end JavaScript dependency.

== Installation ==

1. Upload the plugin ZIP in Plugins > Add New > Upload Plugin.
2. Activate the plugin.
3. Open Settings > Ticketmaster Events.
4. Enter your Ticketmaster Consumer Key and save.
5. Click Test API connection.
6. Add `[ticketmaster_events]` to a page.

Get an API key by registering on the Ticketmaster Developer Portal. The Consumer Key is used as the API key.

== Shortcodes ==

Basic:

`[ticketmaster_events]`

City search:

`[ticketmaster_events city="Sunderland" limit="9" columns="3"]`

Postcode and radius:

`[ticketmaster_events location_type="postal" postal_code="SR1" radius="15" unit="miles"]`

Filtered display:

`[ticketmaster_events keyword="comedy" classification="Arts & Theatre" show_filters="no"]`

Attributes:

* `location_type`: `city` or `postal`
* `city`
* `postal_code`
* `country`
* `radius`
* `unit`: `miles` or `km`
* `limit`: 1 to 50
* `columns`: 1 to 4
* `keyword`
* `classification`
* `show_filters`: yes or no
* `show_pagination`: yes or no
* `show_images`: yes or no

== Changelog ==

= 1.0.0 =
* Initial release.
