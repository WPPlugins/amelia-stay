=== Amelia Stay - Hotel Booking & Vacation Rentals ===
Contributors: melograno, ameliabooking, jelenicdanijela
Tags: hotel booking, vacation rental, booking engine, bed and breakfast, accommodation
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Take direct bookings for your hotel, B&B, guesthouse or vacation rental. Rooms, seasonal rates, taxes, deposits and a booking form for any theme.

== Description ==

Take direct bookings on your own website, without paying a commission per booking.

[Amelia Stay](https://stay.wpamelia.com/?utm_source=wp_org&utm_medium=wp_org&utm_content=link&utm_campaign=wp_org) is a free WordPress hotel booking plugin for B&Bs, guesthouses, hotels and vacation rentals. Guests see which rooms are available, check the full price and book on your site. You manage rooms, prices and bookings in your WordPress admin, with one calendar for all bookings.

It is made by the team behind [Amelia](https://wordpress.org/plugins/ameliabooking/), the booking plugin for appointments and events.

### Who is Amelia Stay for?

Bed and breakfasts, guesthouses, hotels, boutique hotels and vacation rentals that rent rooms or whole homes by the night and want guests to book on their own website.

### Useful links

**[Website](https://stay.wpamelia.com/?utm_source=wp_org&utm_medium=wp_org&utm_content=link&utm_campaign=wp_org) || [Documentation](https://stay.wpamelia.com/docs?utm_source=wp_org&utm_medium=wp_org&utm_content=link&utm_campaign=wp_org) || [Support forum](https://wordpress.org/support/plugin/amelia-stay/)**

### Free hotel booking features

**The booking form your guests use**

* Search by dates and number of guests, and see which rooms are available
* Room details with photos, amenities and price options (rate plans)
* The full price before they book, including taxes and fees
* A confirmation email with the details of the reservation

**Rooms, prices and rules**

* Unlimited accommodation types, rooms and amenities
* Different prices for seasons and days of the week
* As many price options as you need, for example non-refundable or with breakfast
* Minimum and maximum number of nights
* Days with no check-in or no check-out, and dates closed for sale, also on derived price options
* Guest limits per room for adults and children
* Taxes and fees as a percentage or a fixed amount: VAT, city tax and a cleaning fee
* A deposit rule: a percentage, the first night or the full amount

**Payments**

* Pay at the property and bank transfer
* Card payments, Apple Pay and Google Pay with Square, including refunds
* Payments and refunds you record by hand

**Your front desk**

* Today's arrivals and departures, a booking calendar and a list of all bookings
* Bookings that come by phone or email, added by you; the price updates if you change the dates or room
* Cancellations and no-shows
* Booking emails to you and your guests
* A guest list with booking history
* ID document details of your guests, when local authorities ask for them

**Your website**

* Works with any theme: Gutenberg block, Elementor widget, Divi module or shortcode
* Ready for translation
* An MCP server for AI assistants, on for users with an Amelia Stay permission. It needs the WordPress Abilities API (WordPress 6.9 or newer)

### Amelia Stay Pro

Amelia Stay Pro is a paid add-on, installed next to this plugin. Everything listed above works without it. You need Pro if you:

* **List your rooms on Booking.com or Airbnb** - Pro syncs your calendars with them (iCal), shows the sync status and warns you about conflicts.
* **Want more payment options** - Stripe, PayPal and WooCommerce payments, with refunds through them.
* **Want more control over prices** - change prices on chosen weekdays of a season in one step from the rate calendar, see the history of price changes, and give discounts for longer stays.
* **Sell extras** - breakfast, transfers, parking and other paid add-ons that guests add while booking.
* **Offer discounts** - coupon codes with a percentage or fixed amount, validity dates and usage limits.
* **Need reports and documents** - occupancy on the dashboard, CSV exports of bookings, guests and transactions, and invoices.
* **Want scheduled emails** - a reminder before arrival and a thank-you after the stay.
* **Need faster help** - priority support from our team.

### Good to know

* The setup wizard and the admin screens are made for one property.
* Bookings and guest data stay in your WordPress database. See "External services" for the services it can connect to.

== External services ==

Amelia Stay needs no external service. Nothing is sent to those below until the condition stated for each is met.

**Square** (card, Google Pay and Apple Pay payments), by Block, Inc.
Only after you connect your Square account in Settings > Payments.
* At payment, the guest's browser loads Square's payment SDK from `web.squarecdn.com` and sends card details straight to Square, with the guest's name and email for verification.
* Your site sends `connect.squareup.com` the amount, currency, booking reference and card token, refunds, and checks on pending payments and refunds. It also reads your locations, registers your domain for Apple Pay and gets its verification file from `app.squareup.com`.
* The plugin connects live Square accounts only. Square's sandbox (`sandbox.web.squarecdn.com`, `connect.squareupsandbox.com`) is used only on development sites that set their own connection service in `wp-config.php`.

[Terms](https://squareup.com/us/en/legal/general/ua) | [Privacy notice](https://squareup.com/us/en/legal/general/privacy)

**Amelia payment connection** (`middleware.wpamelia.com`), by Touch Me Soft doo (Melograno Ventures)
Connects your Square account. Only from your click on "Connect with Square" until you disconnect. Sent: a site identifier and secret, your admin-ajax address and a one-time ID, then your Square tokens to decrypt, renew and revoke them. No guest or booking data.
[Terms](https://wpamelia.com/terms-and-conditions/) | [Privacy policy](https://wpamelia.com/privacy-policy/)

**Melograno AI setup** (`ai.melograno.io`, hosted on Cloudflare), by Touch Me Soft doo (Melograno Ventures)
The AI assistant is a remote service with a fair-use limit for each site. It prepares your property, accommodation types, prices and policy; "Set up manually" does the same on your site, without it. Only if you choose "Set up with AI" and accept its terms. Before you agree, nothing is sent. After it: a random installation ID, your site address and environment, plugin version, an identifier of the installed plugin edition (with or without Amelia Stay Pro), which terms you accepted and when, site title, time zone (your browser's if the site has none set) and country, the language of your WordPress admin, whether a property exists, the messages and setup details entered by you or other people who can change the plugin's settings, and when and how much was created, with any errors. Names and emails of WordPress accounts, and stored guests, bookings, payments and passwords are not sent.
[Terms](https://wpamelia.com/terms-and-conditions/) | [Privacy policy](https://wpamelia.com/privacy-policy/)

**Usage data** (`bi.melograno.io`), by Touch Me Soft doo (Melograno Ventures)
Optional usage statistics to improve the plugin. Off by default, also with Amelia Stay Pro; sent only after you agree (admin notice, setup wizard or Settings > General, where you can turn it off). The first send follows soon after you agree, then one each week. Contents: a one-way hash of your site address, WordPress and PHP versions, language, time zone, multisite, active plugin count, theme, plugin version, Amelia Stay Pro license type and whether it is activated, whether you set up with AI or by hand, counts of properties, accommodation types and accommodations, property types, which features are used, and the number of successful Square payments (no amounts). No names, emails, guest or booking data.
[What we collect](https://wpamelia.com/usage-data-privacy/) | [Terms](https://wpamelia.com/terms-and-conditions/) | [Privacy policy](https://wpamelia.com/privacy-policy/)

== Source code ==

The PHP in `src/` is readable source, converted by Rector from PHP 8.1 to PHP 7.4 syntax; third-party PHP libraries are in `vendor/`, with their namespaces prefixed with `AmeliaStayVendor`.

The minified JavaScript and CSS in `packages/admin/dist` (admin app, Vue), `packages/booking/dist` (booking form) and `packages/blocks/dist` (Gutenberg, Elementor and Divi blocks) are built with Vite from the source and build tools in the plugin's `src-js/` folder. In `amelia-stay/src-js/`, with Node.js 24 and pnpm, run `pnpm install --frozen-lockfile` and then `pnpm run build`; the output is written to `src-js/packages/admin/dist`, `src-js/packages/booking/dist` and `src-js/packages/blocks/dist`. `src-js/README.md` explains the steps and lists the files, the bundled libraries and the resources with their licences. Source of the bundled `amelia-booking-ui`: [amelia-ui, tag v0.0.585](https://github.com/melogranoventures/amelia-ui/tree/v0.0.585).

== Installation ==

1. In your WordPress admin, go to Plugins > Add Plugin and search for "Amelia Stay".
2. Install and activate the plugin.
3. Activation also publishes your booking page, "Book your stay". Follow the setup wizard to add your property, rooms and prices.

Need help? Step-by-step guides are in the [documentation](https://stay.wpamelia.com/docs?utm_source=wp_org&utm_medium=wp_org&utm_content=link&utm_campaign=wp_org).

== Frequently Asked Questions ==

= Do I pay a commission per booking? =

No. Amelia Stay does not take a commission on your bookings. If guests pay by card, the payment provider charges its usual fees.

= Can guests pay online? =

Yes, by card, Apple Pay or Google Pay if you connect a Square account. Guests can also pay at the property or by bank transfer, and you can ask for a deposit. Stripe, PayPal and WooCommerce payments are in Amelia Stay Pro.

= Can a room be booked twice if I also use Booking.com or Airbnb? =

This plugin only knows about bookings made on your website and in the admin. If you also sell rooms on Booking.com or Airbnb, Amelia Stay Pro syncs the calendars. Without Pro, block those dates by hand.

= Is Amelia Stay a channel manager? =

No. Amelia Stay Pro syncs calendars through iCal, which updates on a schedule, not instantly. If you need instant two-way sync of prices and availability, you need a channel manager.

= How is Amelia Stay different from Amelia? =

Amelia is for appointments and events booked by the hour. Amelia Stay is for rooms and rentals booked by the night.

= Which filters can developers use? =

* `ameliastay_mcp_enabled` turns the MCP server off, `ameliastay_mcp_readonly_mode` makes it read-only.
* `ameliastay_encrypt_guest_data` encrypts guest personal data when a guest is saved (default off). Back up the option `ameliastay_pii_encryption_key`.
* `ameliastay_email_queue_batch_size` sets how many emails one run sends (default 20).

== Screenshots ==

1. Guest search by dates and guests
2. Room details with rate plans
3. Checkout with taxes and fees
4. Setup wizard
5. Booking calendar
6. Add or edit a booking
7. Rate calendar with seasonal prices
8. Taxes and fees, including city tax

== Changelog ==

= 1.3.1 =
* New: Check-in, check-out and stop-sell rules are part of the free plugin. Create, edit and delete them in the rate calendar, also with "Close with parent plan" on derived price options.
* New: Block dates in the calendar for one accommodation or for any accommodation of a type, and edit or delete the blocks later. Dates imported earlier from other calendars are now ordinary blocks too.
* New: Guest emails show the logo and contact details you save in Property > General.
* Fixed: blocked dates of an accommodation that you turn off no longer close another one of the same type.
* The MCP server moved to /wp-json/ameliastay/mcp. Update the URL in your MCP clients; the old /wp-json/mcp/... address no longer answers.
* If Amelia Stay Pro is installed, update it to version 1.3.1 or later.

= 1.3.0 =
* New: Guest registration. Collect the ID document type, number and issuing country that local authorities require, in the booking form or at check-in. Turn it on in Property > General.
* Fixed: a price such as "1,000" in the setup wizard was saved as 1.00.
* If Amelia Stay Pro is installed, it must be version 1.2.1 or later. Paid extras come with Amelia Stay Pro 1.3.0.

== Upgrade Notice ==

= 1.3.1 =
If Amelia Stay Pro is installed, update it to version 1.3.1 or later. If you use the MCP server, change its URL in your clients to /wp-json/ameliastay/mcp.
