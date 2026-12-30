=== RSNGeoBlock – Country & IP Blocker ===
Contributors: moydulhaque
Tags: country block, geoip, ip block, security, hardening
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Block or allow visitors by country and IP with the free MaxMind GeoLite2 database, plus one-click WordPress security hardening.

== Description ==

RSNGeoBlock blocks visitors by country and IP address. Lookups use a MaxMind database stored on your own server, so there are no per-visitor API calls and no lookup fees. Everything is free, with no paid upgrade.

= Country and IP blocking =

* Block selected countries, or allow only selected countries.
* Searchable country picker with flags.
* Choose what happens when a country is unknown.
* IP allowlist and blocklist with IPv4, IPv6 and CIDR ranges.
* Separate scopes: the whole site (frontend, REST API, XML-RPC) and the login and admin area.
* Show a 403 block message or redirect blocked visitors to another URL.
* Test any IP address against your saved rules.

= Built for real sites =

* MaxMind GeoLite2 (free) or GeoIP2 Country database, updated weekly.
* Finds the correct visitor IP behind Cloudflare and reverse proxies, without trusting spoofed headers.
* Cache-safe mode for sites with full-page caching.
* Cloudflare WAF rule generator for blocking at the edge.
* Secret bypass URL, bypass redirect, and an option to never block logged-in users.
* Lockout protection: settings that would block your own IP from the login page are refused.
* Emergency off switch in wp-config.php.

= Security hardening =

Ten optional switches, each off by default. They work even when country blocking is off.

* Limit login attempts, with your own failed-attempt count and lockout time.
* Generic login errors that do not reveal whether a username exists.
* Disable XML-RPC.
* Disable application passwords.
* Block user enumeration (`?author=` scans, the REST users endpoint and the users sitemap).
* Hide the WordPress version.
* Disable the theme and plugin file editor.
* Disable pingbacks and trackbacks.
* Security headers: X-Frame-Options, X-Content-Type-Options, Referrer-Policy and Permissions-Policy.
* HSTS (HTTPS only).

= Logs =

* Log of blocked requests and login lockouts, kept for 180 days.
* Blocked counts for 24 hours, 7 days and 30 days, and the top blocked countries.
* Paginated log, CSV export and a clear button.

This product includes GeoLite2 data created by MaxMind, available from [https://www.maxmind.com](https://www.maxmind.com). You need a free MaxMind account and license key. RSNGeoBlock is an independent plugin and is not affiliated with or endorsed by MaxMind or Cloudflare.

== Installation ==

1. Install the plugin from Plugins > Add New, or upload the zip, and activate it.
2. Create a free MaxMind account at [maxmind.com/en/geolite2/signup](https://www.maxmind.com/en/geolite2/signup) and generate a license key.
3. Open **RSNGeoBlock** in the admin menu, enter your Account ID and License Key, and save. The database downloads right away.
4. Pick the countries, add IP rules, and turn on **Blocking enabled**.

== Frequently Asked Questions ==

= Is it really free? =
Yes. All features are included, and there is no paid version.

= I locked myself out =
Add `define( 'RSNGEOBLOCK_DISABLE', true );` to wp-config.php, log in, fix the rules, then remove the line.

= Does it work with page caching? =
The login and admin area are never cached, so they are always protected. For cached frontend pages, turn on cache-safe mode, or copy the generated Cloudflare WAF rule into Cloudflare to block at the edge.

= Does it block search engines? =
Only if you block the country they crawl from. Blocking the United States also blocks Googlebot and most other crawlers.

= My site is behind Cloudflare or a proxy =
Choose the matching visitor IP source under Visitor IP detection. Cloudflare's IP ranges are built in. For other proxies, add their IPs as trusted proxies.

= What data does the plugin store? =
For each blocked request or login lockout it stores the IP address, country, URL, browser user agent and time, for up to 180 days. Suggested text for your privacy policy is added under Settings > Privacy.

== External services ==

This plugin connects to MaxMind to download the GeoIP country database. This is needed to find the country of each visitor.

* What is sent: your MaxMind Account ID and License Key, and the name of the database edition. No visitor data is ever sent.
* When: when you save a new license key, when you click Update now, and once a week by WP-Cron.
* Service: MaxMind, Inc. at download.maxmind.com. The file is then served from MaxMind's download storage.
* Terms: [GeoLite2 End User License Agreement](https://www.maxmind.com/en/geolite2/eula) and [MaxMind Terms of Use](https://www.maxmind.com/en/terms-of-use).
* Privacy policy: [https://www.maxmind.com/en/privacy-policy](https://www.maxmind.com/en/privacy-policy).

Visitor lookups are done locally against the downloaded file. The plugin makes no other external requests.

== Screenshots ==

1. The RSNGeoBlock dashboard: blocked counts, your IP and quick section links.
2. MaxMind database status and the IP test tool.
3. Country picker: block selected countries or allow only selected countries.
4. IP allowlist and blocklist with IPv4, IPv6 and CIDR support.
5. Scope and action: block message or redirect.
6. Secret bypass URL and bypass redirect.
7. Visitor IP detection for Cloudflare and reverse proxies.
8. Cache-safe mode and the Cloudflare WAF rule generator.
9. Security hardening switches.
10. Logs with top blocked countries, pagination, CSV export and clear button.
11. The page blocked visitors see.

== Changelog ==

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.0 =
First release.
