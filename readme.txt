=== Service Booking Pro ===
Contributors: mfreihat
Tags: booking, quote, services, multi-step form, pricing
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 8.0
Stable tag: 2.11.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Multi-step booking/quote form with service categories, bundles, extras, pricing periods, an admin panel and email notifications.

== Description ==

Service Booking Pro renders a multi-step booking / quote form via the `[service_booking_pro]` shortcode.

* Service categories with sub-categories, package groups and bundles
* Extra services with checkbox / quantity types and one-off, monthly or annual pricing
* Live selection sidebar and order summary
* Optional discount flow (quote vs. discount submissions)
* Admin panel: categories builder, form builder, design (colors/fonts), currencies, email templates, reCAPTCHA v2
* Submissions stored in a custom table with an admin list and detail view
* Client + admin HTML email notifications with merge tags
* Shadow-DOM frontend so theme CSS cannot break the form
* All prices are re-verified server-side on submission — client-sent totals are never trusted

== Installation ==

1. Upload the plugin zip via Plugins → Add New → Upload Plugin.
2. Activate it.
3. Open Service Booking Pro → Settings, configure categories (or load the demo data), then place `[service_booking_pro]` on any page.

== Changelog ==

= 2.11.5 =
* Security: server-side re-computation of all prices, totals and discounts from saved settings; client-sent amounts are ignored.
* Fix: double unslash corrupted submissions containing quotes.
* Fix: stale CSRF nonce on page-cached sites — a fresh nonce is now fetched with the live config.
* Security: settings tab include allowlist; strict hex validation for design colors; icon class whitelisting in the frontend renderer.
* Change: Font Awesome now served from the bundled copy instead of a third-party CDN.
* Added: uninstall.php (drops table, options and transients on delete), readme.txt, languages template.
* Fixed plugin header: requires PHP 8.0.

= 2.11.4 =
* Feature build: sub-categories, bundles, monthly/annual pricing, shadow-DOM frontend, unified tab save.
