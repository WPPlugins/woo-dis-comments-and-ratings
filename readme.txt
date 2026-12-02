=== Comments and Ratings for eCommerce ===
Contributors: zamartz
Tags: disqus, comments, woocommerce, product reviews, ratings
Requires at least: 7.0
Tested up to: 7.1
Requires PHP: 7.4
WC requires at least: 11.3
WC tested up to: 11.3
Stable tag: 4.1.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Shows the Disqus comment thread on WooCommerce product pages, in its own product tab, next to your WooCommerce reviews.

== Description ==

When the Disqus plugin is active it replaces the comment form everywhere, including WooCommerce product reviews, and loads its scripts on product list and product pages where they cause errors. Comments and Ratings for eCommerce puts Disqus where it belongs on a shop:

* The Disqus comment thread in a "Comments" tab on each product page, beside the WooCommerce "Reviews" tab, so both work.
* The Disqus plugin's own comments and scripts kept off product pages, so they do not clash with this plugin's thread.
* Each product's thread is linked to Disqus by the product's WordPress post ID.
* A "Product comments" block for block themes: put it in the single product template (Appearance > Editor) to show the thread exactly there, with an optional heading, in place of the Comments tab. It takes the theme's colours, spacing, typography, borders and width.

Everything above is free and complete. Nothing in this plugin is locked or needs a license.

The settings are under ZAMARTZ > Settings > Plugins > Comments and Ratings for eCommerce, and the same settings are under WooCommerce > Settings > Products > Disqus Comments. Administrators and WooCommerce Shop Managers can change them.

= Paid add-on =

A separate paid add-on, sold on zamartz.com, adds more. It is a second plugin that you install beside this one; its settings appear in the same places as the free ones. [Comments and Ratings for eCommerce: Paid Add-On](https://zamartz.com/product/woocommerce-disqus-comments-and-ratings/) adds:

* More places for the comment thread: in place of the Reviews tab, under the product tabs, under the product summary, or inside any element you choose with a CSS selector.
* Comment counts on product pages (below the title, below the SKU, below the price, or a CSS selector) and on the shop and category pages (above or below each product title, or a CSS selector).
* Other identifiers for linking products to Disqus: the parent SKU, the variant SKU or the product slug, for the whole shop or per product, or one typed per product.
* A "Disqus Comments" box on each product's edit screen, with "Turn Disqus off on this product" and the product's own identifier.
* "Use the Disqus plugin's shortname" to fill the shortname in for you.
* Import of the setting from the older Woo Disqus Comments and Ratings plugin.
* A network admin screen on multisite.

= What this plugin sends elsewhere =

* Disqus (an external service, disqus.com): on product pages with the thread switched on, the visitor's browser loads Disqus's script your-shortname.disqus.com/embed.js, which draws the comment thread. With the paid add-on's comment counts switched on, it also loads your-shortname.disqus.com/count.js on the pages that show a count. The plugin hands Disqus the product page's address, its title and the product's thread identifier (your shortname and the product's ID, or the identifier the add-on is set to use). Disqus itself also collects what its scripts read from the visitor's browser (such as the IP address, browser details and its own cookies) and what commenters post. Nothing is sent to Disqus on pages without the thread or a count. See the [Disqus Terms of Service](https://help.disqus.com/en/articles/1717102-terms-of-service) and the [Disqus privacy policy](https://help.disqus.com/en/articles/1717103-disqus-privacy-policy).
* zamartz.com: only if a site administrator says yes to "Share anonymous events" in the ZAMARTZ admin (asked once, changeable under ZAMARTZ > Settings > General). The events are activate, deactivate (with the reason chosen, if any), delete, and a click on "Review Now". Each sends the plugin's name, the event, and a one-way hash of the site address; never the address itself, an email, a user or order details. Saying no sends nothing. See the [Zamartz privacy policy](https://zamartz.com/privacy-policy/).
* The ZAMARTZ dashboard shows news from zamartz.com only after the same yes, or when you click "Load them now".

== Installation ==

1. Install and activate WooCommerce and the Disqus plugin (Disqus Comment System), and set Disqus up for your site.
2. Install this plugin from Plugins > Add New, and activate it.
3. Go to WooCommerce > Settings > Products > Disqus Comments (or ZAMARTZ > Settings > Plugins).
4. Enter your Disqus shortname, switch on "Use Disqus on product pages" and "Show the comment thread", and save.

== Frequently Asked Questions ==

= I do not see the Comments tab on my product page =

Check that the product's comments are open (the product's Advanced tab, "Enable reviews") and that your theme shows WooCommerce product tabs. With the paid add-on, also check that the product's "Turn Disqus off on this product" switch is off.

= Where is my paid license? =

From version 4.0.0 the paid features are in a separate paid add-on. Your license and settings are kept on your site. Download the add-on from your account on zamartz.com, install it beside this plugin, and the paid features come back with no need to enter the license again.

= Not supported / not tested =

* One comment thread per product page. A Product comments block inside a product list (a query loop, related products, a Product Collection) shows nothing.
* Not tested with a screen reader.
* Not tested in a real WP-CLI session or on a real multisite network. Activation, network activation and deleting both plugins in one go are covered by the plugin's automated tests only.
* A classic theme with the Product comments block in a product's description is covered by automated tests only.

== Screenshots ==

1. The settings under WooCommerce > Settings > Products > Disqus Comments.
2. The Disqus comment thread in its own tab beside the WooCommerce reviews.

== Changelog ==

= 4.1.3 =

* Improved: a comment thread placement chosen with the paid add-on is shown by its name, not as a code, while the add-on is not active, and it is kept.
* Maintenance and compatibility improvements.

= 4.1.2 =

* Improved: product comment threads follow your Disqus shortname exactly as you entered it, capital letters included, as in version 3. If comments from before version 4.0 are not showing, re-enter your shortname with its capital letters under ZAMARTZ > Settings > Plugins. Comments added on such a site while it ran 4.0.0 to 4.1.1 stay in your Disqus account under the lower-case shortname.
* Improved: the Product comments block shows its thread reliably alongside SEO and reading-time plugins.
* Improved: settings chosen with the paid add-on are kept when the add-on is not active.
* Improved: removing the plugin keeps its settings while another copy is installed.
* Maintenance and compatibility improvements.

Older versions: see changelog.txt in the plugin's folder.

== Upgrade Notice ==

= 4.1.3 =
Maintenance and compatibility improvements. No action needed.

= 4.1.2 =
Comment threads follow your Disqus shortname exactly as entered, as in version 3. If comments from before 4.0 are not showing, re-enter your shortname with its capital letters under ZAMARTZ > Settings > Plugins.

= 4.1.1 =
Maintenance and compatibility improvements. No action needed.

= 4.1.0 =
New Product comments block: on a block theme, put the Disqus thread exactly where you want it in the single product template. Also new plugin images, and the thread beside the Product Details block lines up with its width. No action needed.

= 4.0.1 =
Improvements to the paid add-on's license screen, and maintenance improvements. No action needed.

= 4.0.0 =
Major update. Paid features now come from a separate paid add-on on zamartz.com; your license and settings are kept. Paid users: install the add-on (from your zamartz.com account) to keep the paid features. Free features keep working with no action.
