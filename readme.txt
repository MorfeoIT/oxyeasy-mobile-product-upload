=== OxyEasy Mobile Product Upload ===
Contributors: oxysoft
Tags: woocommerce, mobile product upload, add products, product photos, inventory
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.5.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Mobile product upload for WooCommerce: add products from your phone, with photos shrunk before they are sent.

== Description ==

OxyEasy Mobile Product Upload gives the shop a dedicated address (usually `yourshop.com/carica`) built
for the phone: take the photo, type title, description, price and quantity, and
the product is on the site.

It is meant for people who add stock every day — second hand, warehouse, market
stall — and for whom the WordPress dashboard on a six inch screen costs more
time than it saves.

* Full screen, without the site theme and without wp-admin.
* Photos are resized and compressed **on the phone** before they are sent: a
  5 MB shot leaves as roughly 300 KB.
* Portrait photos keep their orientation.
* Progress bar while sending.
* List of the products you already added, linked to the page on the site.
* Can be added to the phone home screen and opens like an app.

It can be used by anyone who can already manage products (administrator and shop
manager). Users who cannot publish save drafts instead.

== Installation ==

1. Upload the `oxyeasy-mobile-product-upload` folder to `/wp-content/plugins/`,
   or install the zip from Plugins → Add New → Upload Plugin.
2. Activate the plugin.
3. Go to WooCommerce → OxyEasy for the screen address and the settings.
4. Open that address on the phone and add it to the home screen.

== Frequently Asked Questions ==

= Do I need WooCommerce API keys? =

No. The plugin runs inside WordPress and uses the current session: no keys to
generate, no secrets to store.

= Who can add products? =

Anyone with the `edit_products` capability: administrator and shop manager. Use
the `oxyeasy_capability` filter to hand it to a different role.

= The /carica address returns a 404 =

Go to Settings → Permalinks and save: WordPress rebuilds the rewrite rules. This
happens when another plugin overwrites them.

= Are photos uploaded at full resolution? =

No, on purpose: they are resized to 1600 px on the long side and compressed as
JPEG. Both values can be changed in the settings.

= Which languages are included? =

English (source), Italian, Spanish, French, German and Brazilian Portuguese. The
`languages/oxyeasy-mobile-product-upload.pot` file is included for further translations.

== Screenshots ==

1. The upload screen on the phone: photos, title, price, quantity, and one button.
2. The settings, under WooCommerce: the screen address, whether products start as drafts, and how much the photos are shrunk.

== External services ==

This plugin is not in the WordPress.org directory, so it asks the site it is distributed from, oxywp.com, whether a newer version exists.

* What is requested: one small file, https://oxywp.com/downloads/oxyeasy-mobile-product-upload.json, when WordPress checks for updates (about twice a day) and when you open the Updates screen. When you choose to update, the new package is downloaded from the same site and compared with its published checksum before it is installed.
* What is sent: the plugin's name and version, in the User-Agent of the request. Nothing about your site: no address, no email, no usage data. As with any request, the server sees the IP address it comes from.
* How to switch it off: add `define( 'OXYWP_DISABLE_UPDATE_CHECKS', true );` to wp-config.php. The plugin then asks nothing at all, and new versions are installed by hand.

oxywp.com is run by Oxysoft. Privacy policy: https://oxywp.com/privacy.html

== Changelog ==

= 1.5.2 =
* For developers: the plugin's hooks are now called `oxyeasy_*` instead of `wp_easy_*`, because the `wp_` prefix belongs to WordPress itself. The old names still work, and WordPress reports them as deprecated when `WP_DEBUG` is on. Nothing changes for a shop that does not hook into the plugin, and OxyEasy Pro keeps working with either.

= 1.5.1 =
* Updates arrive on their own. This plugin is not in the WordPress.org directory, so until now a site was never told that a new version existed: from this one on WordPress shows it on the Plugins screen like any other update, and the package is checked against its published checksum before it is installed. "External services" below says exactly what is asked and how to switch it off.
* Tested with WordPress 7.2 and WooCommerce 11.4.

= 1.5.0 =
* Renamed to OxyEasy Mobile Product Upload, so the plugin sits with the rest of the Oxy family. Same plugin: your settings and your products are untouched.

= 1.3.2 =
* On a desktop screen the form is no longer a narrow column stranded in the middle of the page.

= 1.3.1 =
* The screen now takes its blue from the plugin icon.

= 1.3.0 =
* Renamed for the WordPress plugin directory.
* New icon, and a real PNG for the iOS home screen: the previous SVG was ignored by Safari, so the icon came out wrong on iPhone.
* Two extension points for add-ons: `wp_easy_footer` and the `wp-easy:photos-rendered` event.
* Fixed the `wp_easy_app_data` filter, which sat after a return and never ran.

= 1.2.0 =
* Extension points so a separate add-on can add its own fields, touch the product before it is saved and react once it is created. Nothing is locked behind them: the plugin does the same job as before on its own.

= 1.1.1 =
* A "Add a product" entry under the WooCommerce menu and a WP Easy node in the admin bar, both pointing straight at the upload screen.
* User manual (docs/manuale-utente.md).

= 1.1.0 =
* Full internationalisation: source strings in English, translations for Italian, Spanish, French, German and Brazilian Portuguese.
* Fixed the currency symbol showing as an HTML entity in the price label.

= 1.0.0 =
* First release: upload screen, photo compression in the browser, history, settings.
