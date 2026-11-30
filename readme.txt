=== CommonsBooking - Vehicles ===
Contributors: hansmorb
Tags: booking, bikes, cargobikes, vehicles, calendar
Requires at least: 5.9
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 0.1.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

An extension for CommonsBooking (>=2.11) to facilitate cargobike, bicycle, bicycle trailer and other vehicle rentals.

== Description ==

This plugin provides you with additional fields to manage your fleet of vehicles in CommonsBooking.
You can set the type of vehicle and add technical specifications. From these fields, you can
- automatically generate a beautiful frontend overview for the users
- provide the data using the GBFS API
- include them in your booking and e-mail templates

Includes support for trailer hitches, so you can find a suitable bike for your trailer and vice versa.
This plugin only works with the latest version of CommonsBooking (>=2.11) and is not compatible with older versions.

== Installation ==

Install this plugin from the WordPress plugin directory as usual.
In case you should only have a zip file of the plugin, proceed as follows:

### Uploading zip WordPress Dashboard

1. Navigate to the 'Add New' in the plugins dashboard
2. Navigate to the 'Upload' area
3. Select `cb-vehicles.zip` from your computer
4. Click 'Install Now'
5. Activate the plugin in the Plugin dashboard

== Screenshots ==

1. Example how the item information is displayed in the frontend (the technical information box is expandable)

2. This is how that same information is configured using the WP backend.

== Changelog ==

= 0.1.6 =
added German translations

= 0.1.5 =
ATTENTION: You need to re-configure the hitches on items in case you have set them
added: if enabled, item pages can recommend compatible trailers for bikes / cargo bikes according to the defined hitch
added: several filter hooks to item page
enhanced: now converts meters to km in range field

= 0.1.4 =
fix: vehicle_types.json override not applied because the route name was wrong

= 0.1.3 =
fix: future incoming compatiblity with CommonsBooking

= 0.1.2 =
fix: gbfs fix vehicle type disappearing from station_status feed when not available at station

= 0.1.1 =
fix: gbfs startday offset was not ignored for StationStatus route
fix: default options not set upon activation

= 0.1.0 =
Initial release: Support generating frontend templates and GBFS vehicle_types endpoints from metadata
