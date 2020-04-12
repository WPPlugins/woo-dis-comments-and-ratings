=== WooCommerce Disqus Comments and Ratings ===

Author: Zachary A. Martz
Contributors: zamartz
Donate link: http://bt.zamartz.com/woodisext
Tags: woocommerce, disqus, comments, ratings, zamartz
Requires at least: 4.0.0
Tested up to: 5.4.0
Requires WooCommerce at least: 2.5.0
Tested WooCommerce up to: 4.0.1
Stable Tag: trunk

== Description ==

Allows the user to choose if they want Disqus to override ratings with the disqus comments or disable disqus on product pages. Fixes Issue when Disqus is enabled and breaks WooCommerce Product Reviews.

== Installation ==

* Maual Upload to Server - the entire ‘woocommerce-disqus-comments-and-ratings’ folder to the '/wp-content/plugins/' directory 
* Manual Upload throug Worpdress - Install by droping .zip throug Plugins -> Add New -> Upload Plugin -> Select File or
* Auto through Wordpress Plugin Directory

== Activation ==

1. Install and Activate Plugin through the 'Plugins' menu in WordPress
1. Goto Settings in  YourSiteDomain/wp-admin/admin.php?page=wc-settings&tab=products&section=disqus_comments_and_ratings
1. Free - Use Select Option and Save
1. Advanced - Add API Cridentials and Save
1. Advanced - Activate API
1. Advanced - Choose Setting for Both Reviews and Comments and Save

== Frequently Asked Questions ==

= I am not seeing how to activate my API Key in Settings =

Make sure that you have all 3 required fields filled out and that you have save the options.

= How do I find my API Key and/or Disable and/or Create a New Key? =

Login to your purchase at zamartz.com and goto the account settings.

= What if I save over my settings and cannot use the API key? =

Uninstall the plugin and Reinstall it. Then login to your purchase at zamartz.com and goto the account settings to Disable the old API Key and Create a New one.

= I am not seeing the comment tabs on my product page =

Make sure that a "Reviews" tab has been added to your WooCommerce Theme Template and that Comments for the specific product are not turned off. Option for product specific products are in product -> options -> advnaced

== Screenshots ==

1. Bumber screenshot- for WooCommerce Disqus Comments and Ratings `/assets/screenshot-1.png`
2. Admin - Default Free Version Option with API Settings Not Filled In `/assets/screenshot-2.png`
3. Admin - When API is active field for Option for Both Disqus Comments and Ratings Shown `/assets/screenshot-3.png`
4. Admin - API Activation Shown when all Fields are Filled In `/assets/screenshot-4.png`
5. Admin - API Debug View, Can be shown both when Active or Inactive `/assets/screenshot-5.png`
6. Product Page - Fix of Standard Ratings when Disqus is Active `/assets/screenshot-6.png`
7. Product Page - Fix of Disqus Ratings when Disqus is Active `/assets/screenshot-7.png`
8. Product Page - Advanced View when Purchased and Option for both Ratings and Disqus Comments Active `/assets/screenshot-8.png`

== Changelog ==

= 1.0 =

* Original Upload

= 1.0.1 =

* Dubug Erorr with URL query Fixed

= 1.0.2 =

* Upload Error Fix

= 1.0.3 =

* Upload Error Fix

= 1.0.4 =

* Upload Error Fix Working

= 1.0.5 =

* Compatabilty upgrade with new disqus js

= 1.0.6 =

* File Versioning Updates

= 1.0.7 =

* Plugin URL Correction

= 1.1.0 =

* Update to HTTP call to HTTPS when needed

= 1.1.1 =

* Update for free version hide toggel

= 1.1.2 =

* Removed douple call on post pages of discus primary JS

= 1.2.0 =

* updated insertion to stop Disqus native enque and detect comments via WP_Comment


== Upgrade Notice ==

Original Version No Upfrade Required

== Buy Updgrade ==

Purchase the Advanced option to allow both Commenting and Reviews on the Same Product = [WooCommerce Disqus Comments and Ratings](https://zamartz.com/product/woocommerce-disqus-comments-and-ratings)