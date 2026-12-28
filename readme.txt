=== Custom Checkout Fields for WooCommerce ===
Contributors: wpcodefactory, anbinder, karzin, omardabbas
Tags: woocommerce, checkout, ecommerce
Tested up to: 7.2
Stable tag: 2.0.1
License: GNU General Public License v3.0
License URI: http://www.gnu.org/licenses/gpl-3.0.html

Add custom fields to WooCommerce checkout page.

== Description ==

**Custom Checkout Fields for WooCommerce** plugin lets you add custom fields to WooCommerce checkout.

= &#9989; Field Types =

* Text
* Textarea
* Number
* Checkbox
* Color
* Datepicker
* Weekpicker
* Timepicker
* Select (including Select2)
* Multiselect (including Select2)
* Radio
* Password
* Country
* State
* Email
* Phone
* Search
* URL
* Range

= &#9989; General Options =

* Label
* Placeholder
* Default value
* Description
* Required
* Customer meta fields

= &#9989; Position Options =

* Section (billing/shipping/account/order)
* Priority (i.e., order)

= &#9989; Input Options =

* Max length
* Min value
* Max value
* Step
* Autofocus
* Autocomplete

= &#9989; Style Options =

* Class
* Label class
* Input class

= &#9989; Visibility Options =

* Product categories
* Product tags
* Products
* User roles
* Min cart amount
* Max cart amount
* Product shipping classes
* Virtual products
* Downloadable products
* Countries

= &#9989; Fee Options =

* Fee value
* Fee type (fixed; percent)
* Fee title
* Is fee taxable

= &#9989; Block Checkout =

* Text, email, phone, number, URL, search, select, radio and checkbox fields can be shown on the checkout block. Turn this on in "General > Block checkout". The page of each field says if the field can be shown there.
* Other field types, fees and most visibility options work on the classic checkout.

= &#9989; Pro Version =

With [Custom Checkout Fields for WooCommerce Pro](https://wpfactory.com/item/custom-checkout-fields-for-woocommerce/) you can add as many fields as you need, and use:

* Delivery and pickup dates: time slots, a maximum number of orders per day or slot, preparation days, a last time for orders of the same day, and prices by day.
* File uploads.
* Rules: show, hide or require a field by products, categories, tags, number of items, payment method, shipping method and other fields.
* A price for each option, prices per item, and discounts.
* Answers on the orders list, with filters and CSV export.
* Customers can change their answers in "My Account" until the order gets a status that you choose.
* More places on the checkout, and your own sections with a heading.
* Rules for the answers: letters only, digits only, an exact length, the same as another field, or your own pattern.

= &#9989; Feedback =

* We are open to your suggestions and feedback. Thank you for using or trying out one of our plugins!
* [Visit plugin site](https://wpfactory.com/item/custom-checkout-fields-for-woocommerce/).

= &#8505; More =

* The plugin is **"High-Performance Order Storage (HPOS)"** compatible.

== Installation ==

1. Upload the entire plugin folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the "Plugins" menu in WordPress.
3. Start by visiting plugin settings at "WPFactory > Custom Checkout Fields".

== Screenshots ==

1. Field options.

== Changelog ==

= 2.0.1 - 28/12/2026 =
* Fix - Order screen: an empty answer, or an answer typed by the customer, was replaced with the first option when the order was saved.
* Fix - "Shipping" section: fields were charged and saved when "Ship to a different address?" was not ticked.
* Fix - "By another field": the order total was not refreshed when a field with a fee was hidden or shown.
* Fix - "By another field": did not work together with "For each product in cart" and "For each product item in cart".
* Fix - Weekpicker: the whole week is saved, by the "First week day" option.
* Fix - "Select2" did not work on fields that are shown for each product.
* Fix - Pro: Rules ignore the fields of a closed shipping form.
* Fix - Pro: "Change your answers" in "My Account" keeps the answers typed by the customer.
* Dev - Pro: WPFactory Key Manager - Library updated (to v1.1.3).

= 2.0.0 - 27/12/2026 =
* Fix - "Min cart amount" and "Max cart amount" options stopped the cart and checkout pages from loading.
* Fix - A required field stopped every order on the block checkout.
* Fix - Fields are shown on the order screen, and changes made there are used in emails and on order pages.
* Fix - Fields that the customer can not see are not required, not saved and not charged.
* Fix - Date, week, time and "Select2" fields work after the checkout is refreshed.
* Fix - The timepicker addon is loaded from the plugin, not from another website.
* Dev - "Block checkout" option added: shows the fields on the checkout block.
* Dev - "Check answers" option added: checks numbers, dates, emails, web addresses and choices when the order is placed.
* Dev - "Fees with the same title" option added.
* Dev - Answers are included in the personal data export and erasure tools of WordPress.
* Dev - Pro: Delivery and pickup dates added: time slots, maximum number of orders, preparation days and prices by day.
* Dev - Pro: "File" type added.
* Dev - Pro: Rules added: show, hide or require a field by cart, payment method, shipping method and other fields.
* Dev - Pro: "Price per option" and "Charge per item" options added.
* Dev - Pro: Answers on the orders list, with filters and CSV export.
* Dev - Pro: Customers can change their answers in "My Account".
* Dev - Pro: "Place on the checkout" and "Heading above the field" options added.
* Dev - Pro: "Answer Rules" options added.
* Dev - Settings page restyled. All settings are kept.
* Dev - All new options are off for current stores.
* Requires at least: 5.3.

= 1.9.9 - 22/12/2026 =
* Fix - Missing field visibility checks added. Thanks to Kaito Takemura (toritake000) for reporting this issue.
* Fix - "Is fee taxable" option fixed.
* WC tested up to: 11.4.

= 1.9.8 - 11/12/2026 =
* Dev - Security - Unauthenticated Stored Cross-Site Scripting vulnerability fixed.
* Tested up to: 7.2.
* Requires PHP: 7.4.

= 1.9.7 - 23/11/2026 =
* WC tested up to: 11.3.
* Dev - WPFactory Admin Menu - Library updated (to v1.1.4).
* Dev - WPFactory Cross-Selling - Library updated (to v1.1.7).

= 1.9.6 - 05/10/2026 =
* WC tested up to: 11.1.
* Tested up to: 7.1.
* Updated cross-selling library to version 1.1.6.
* Updated admin-menu library to version 1.1.2.
* Updated key-manager library to version 1.1.1.
* Dev - Removed `load_plugin_textdomain()` call (translations are auto-loaded since WP 4.6).

= 1.9.5 - 23/05/2026 =
* Tested up to: 7.0.
* WC tested up to: 10.7.

= 1.9.4 - 16/10/2025 =
* Dev - WPFactory Recommendations - Library updated (to v1.0.6).
* Dev - Developers - `alg_wc_ccf_field_label` filter added.
* Dev - Developers - `alg_wc_ccf_order_field_label` filter added.
* Dev - Developers - `alg_wc_ccf_admin_order_field_label` filter added.
* WC tested up to: 10.2.

= 1.9.3 - 11/09/2025 =
* WC tested up to: 10.1.

= 1.9.2 - 09/07/2025 =
* Dev - WPFactory Admin Menu - Library updated.
* Dev - WPFactory Admin Menu - Icon added.
* WC tested up to: 9.9.

= 1.9.1 - 28/04/2025 =
* Description (readme.txt) updated.

= 1.9.0 - 26/04/2025 =
* Dev - Security - Sanitize input.
* Dev - Security - Escape output.
* Dev - Plugin settings moved to the "WPFactory" menu.
* Dev - "Recommendations" added.
* Dev - "Key Manager" added.
* Dev - Admin settings descriptions updated.
* Dev - Coding standards improved.
* WC tested up to: 9.8.
* Tested up to: 6.8.

= 1.8.3 - 02/08/2024 =
* Dev - Visibility Options - By another field - "Action" options added ("Check if not empty" and "Check for an exact value").

= 1.8.2 - 30/07/2024 =
* WC tested up to: 9.1.
* Tested up to: 6.6.
* WooCommerce added to the "Requires Plugins" (plugin header).

= 1.8.1 - 24/11/2023 =
* Dev - PHP 8.2 compatibility - "Creation of dynamic property is deprecated" notice fixed.
* WC tested up to: 8.3.
* Tested up to: 6.4.

= 1.8.0 - 02/11/2023 =
* Fix - Duplicate - Extra/unnecessary field removed.
* Dev - "High-Performance Order Storage (HPOS)" compatibility.
* WC tested up to: 8.2.

= 1.7.6 - 03/10/2023 =
* Plugin author updated.

= 1.7.5 - 24/09/2023 =
* WC tested up to: 8.1.
* Tested up to: 6.3.
* Plugin icon, banner updated.

= 1.7.4 - 18/06/2023 =
* WC tested up to: 7.8.
* Tested up to: 6.2.

= 1.7.3 - 08/09/2022 =
* Fix - Possible "Uncaught Error: Call to a member function get_cart() on null in class-alg-wc-ccf-frontend.php:596" fixed.
* Dev - Deploy script added.
* WC tested up to: 6.8.

= 1.7.2 - 16/07/2022 =
* Dev - Visibility Options - Min/Max cart amount - "Add shipping cost to cart total" option added.
* WC tested up to: 6.7.
* Tested up to: 6.0.

= 1.7.1 - 13/04/2022 =
* Tested up to: 5.9.
* WC tested up to: 6.4.

= 1.7.0 - 24/12/2021 =
* Dev - Type - "Multiselect" type added.
* WC tested up to: 6.0.

= 1.6.5 - 04/10/2021 =
* Dev - Visibility Options - Products - Product variations added.
* Dev - Visibility Options - Products - Now using AJAX product search in admin settings.
* Dev - Code refactoring.
* WC tested up to: 5.7.

= 1.6.4 - 06/09/2021 =
* Fix - "Account" and "Order notes" section fields were duplicated to other sections as well. This is fixed now.

= 1.6.3 - 02/09/2021 =
* Fix - Visibility Options - Checking for `is_visible()` in `default_address_fields()`. This fixes the issue with visibility options (e.g., "User roles") not functioning properly.
* Dev - Visibility Options - "By another field" option added.
* Dev - General - "Hide unrelated type options" option added (defaults to `no`).
* Dev - General - "Fields ID" option added (defaults to `alg_wc_checkout_field`).
* Dev - Admin settings rearranged - type related options moved up.

= 1.6.2 - 25/08/2021 =
* Fix - Visibility Options - Countries - Required/optional bug fixed.
* WC tested up to: 5.6.

= 1.6.1 - 30/07/2021 =
* Dev - Shortcodes are now applied in "Datepicker > Min date" and "Datepicker > Max date" options (and field types changed from number to text).
* Dev - `[alg_wc_ccf_if]` shortcode added.
* Dev - `[alg_wc_ccf_datetime]` shortcode added.
* WC tested up to: 5.5.
* Tested up to: 5.8.

= 1.6.0 - 30/06/2021 =
* Fix - Fees - JS script fixed.
* Dev - "Duplicate" option added.
* Dev - Admin order details - Stripping tags from field labels now.
* Dev - Position Options - Priority (i.e., order) - Default value updated to `200` (was `0`). Admin settings description updated.
* Dev - Developers - `alg_wc_ccf_field_visible` filter added.
* Dev - Plugin is initialized on `plugins_loaded` action now.
* Dev - Code refactoring.
* WC tested up to: 5.4.

= 1.5.1 - 25/03/2021 =
* Dev - "Prepopulate default value" option added.
* Dev - Admin settings restyled; descriptions updated; "Customer meta fields" option renamed to "User profile".
* WC tested up to: 5.1.
* Tested up to: 5.7.

= 1.5.0 - 06/01/2021 =
* Dev - Datepicker/Weekpicker Type Options - Datepicker: Timepicker addon - "Custom text" options added.
* Developers - `alg_wc_ccf_get_field_option` filter added.
* Dev - Localization - `load_plugin_textdomain` moved to the to `init` action.

= 1.4.9 - 16/12/2020 =
* Dev - Frontend - Order meta - Checking if field `is_visible()` before adding it to order meta. This solves the issue with hidden (e.g., via "Visibility Options > Products") "checkbox" type fields.
* Tested up to: 5.6.
* WC tested up to: 4.8.

= 1.4.8 - 05/11/2020 =
* Dev - `[alg_wc_ccf_translate]` shortcode added (for WPML / Polylang).
* Dev - Shortcodes are now processed in these options: Label, Placeholder, Default value, Description, Fee title, Value for ON, Value for OFF.

= 1.4.7 - 28/10/2020 =
* Dev - Select/Radio Type Options - Select2 - "Text input by user" option added.
* WC tested up to: 4.6.

= 1.4.6 - 07/10/2020 =
* Dev - Using another algorithm for JS minification now.
* WC tested up to: 4.5.

= 1.4.5 - 19/08/2020 =
* Dev - Datepicker/Weekpicker Type Options - Datepicker: Timepicker addon - "Time format" option added.
* Dev - JS files minified.
* WC tested up to: 4.4.

= 1.4.4 - 17/08/2020 =
* Fix - Datepicker/Weekpicker Type Options - Datepicker: Exclude months - Fixed for 2-digit months.
* Dev - Datepicker/Weekpicker Type Options - "Datepicker: Exclude dates" option added.
* Dev - Datepicker/Weekpicker Type Options - Datepicker: Timepicker addon - "Min time" and "Max time" options added.
* Dev - Timepicker Type Options - "Min time" and "Max time" options added.

= 1.4.3 - 14/08/2020 =
* Fix - Weekpicker - JS errors fixed.
* Dev - Datepicker/Weekpicker Type Options - "Datepicker: Timepicker addon" option added.
* Dev - Datepicker/Weekpicker Type Options - Settings titles updated for "Exclude days" and "Exclude months" options (titles start with "Datepicker: ..." now).

= 1.4.2 - 13/08/2020 =
* Dev - Datepicker/Weekpicker Type Options - "Exclude days" option added.
* Dev - Datepicker/Weekpicker Type Options - "Exclude months" option added.
* Tested up to: 5.5.

= 1.4.1 - 07/08/2020 =
* Fix - Advanced - Force fields sort by priority - Option fixed.
* Dev - Select/Radio Type Options - Select2 - "Custom text" options added.
* WC tested up to: 4.3.
* Tested up to: 5.4.

= 1.4.0 - 02/03/2020 =
* Dev - Visibility Options - "Countries" ("Hide" or "Show") options added.
* Dev - Admin settings descriptions updated.
* Dev - Code refactoring.
* WC tested up to: 3.9.

= 1.3.0 - 13/11/2019 =
* Dev - Admin settings restyled.
* Dev - Code refactoring.
* Langs - `es_ES` translation added.
* Tested up to: 5.3.
* WC tested up to: 3.8.

= 1.2.1 - 22/05/2019 =
* Dev - Visibility Options - "Virtual products" option added.
* Dev - Visibility Options - "Downloadable products" option added.
* Dev - Fee Options - "Percent fee: Cart total" option added.
* Dev - Fee Options - "Percent fee: Add shipping" option added.

= 1.2.0 - 20/05/2019 =
* Dev - "Fee Options" added.

= 1.1.0 - 09/05/2019 =
* Fix - Plugin URI fixed.
* Dev - Visibility Options - "Product shipping classes" option added.
* Dev - Code refactoring.
* Tested up to: 5.2.
* WC tested up to: 3.6.

= 1.0.0 - 04/05/2018 =
* Initial Release.

== Upgrade Notice ==

= 1.0.0 =
This is the first release of the plugin.
