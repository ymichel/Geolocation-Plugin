=== Geolocation ===
Contributors: ymichel, frsh, mdawaffe, automattic, alexterz
Tags: map, GPS, travel, location, journey
License: GPLv2+
Requires at least: 6.4
Requires PHP: 8.3
Tested up to: 7.2
Stable tag: 1.21.0

Put your posts on the map: locations, routes and GPX tracks with OpenStreetMap. Privacy-friendly and made for travel blogs.

== Description ==
**Put your stories on the map.** Geolocation adds a location to your posts and shows it to your readers: as a line of text, as a link that reveals a map, or as a map. Collect your posts on an overview map, connect them to a route and add the GPX tracks of your hikes and bike tours.

Made for travel blogs, and for everyone who wants to show where a story happened. Maintained by [Yann Michel](https://profiles.wordpress.org/ymichel/) since 2017.

= Highlights =

* **A location for every post** – search for an address, click on the map, drag the marker or use the position of your device. If a post has no location, the plugin reads it from the GPS data of the featured image.
* **Three ways to show it** – plain text, a link that reveals a map on hover, or a map. Before the post, after it, or exactly where you place the block.
* **Overview maps** – all posts of your blog, of a category, of a tag or of a year on one map. Popups show the featured image, the date and the excerpt; markers lying close together are grouped.
* **Routes and GPX tracks** – connect the posts of a trip in the order they were published, and show the recorded track of a hike or a bike tour with its length, ascent, descent and elevation profile.
* **Blocks** – two blocks with a live preview for the block editor: one for the location of a post, one for an overview map.
* **Privacy by design** – OpenStreetMap by default, map tiles from your own server, a strict mode that falls back to text, and GPX files that never leave your computer.
* **OpenStreetMap** – with an optional link that opens a location in the full map service.
* **Translated** – English, German, Spanish, French, Italian, Portuguese (Brazil) and Dutch.

= Privacy =

The plugin uses OpenStreetMap by default and delivers the map library itself. Together with the [proxy plugin for OSM](https://wordpress.org/plugins/osm-tiles-proxy/ "proxy plugin for OSM") the map tiles come from your own server, so the browsers of your visitors do not connect to an external map server.

* The **strict privacy mode** only shows maps if the tiles are delivered by the proxy. Otherwise visitors see the location as text.
* The strict privacy mode also covers the admin area: without the proxy the post editor and the settings page show no map, and addresses are looked up through your own server instead of by the browser of the author.
* The display mode **plain text** never loads a map for your visitors.
* Without the proxy, or with Google Maps, the tiles are loaded directly from the map service.
* The optional link to the external map requests nothing from the map service until a visitor follows it, and it does not tell the service which page the visitor comes from. A notice can be shown before the visitor leaves your website; in strict privacy mode it always is.
* With the proxy, the settings page can **pre-cache the tiles** of your maps, so the first visitor does not have to wait for them. It covers the first view of the map of every post and of every overview map, and works in small steps in the background; the tiles are also pre-cached automatically when a page or post is saved, unless you switch that off.

= Locations from your photos =

A post without a location takes it from the GPS data of its featured image. Two tips for photos taken with a phone:

* On an iPhone, take your photos as JPG. When a HEIC photo is converted for the upload, its GPS data is removed.
* In the WordPress app, enable the option to keep the metadata of uploaded files.

This also works for posts which are not created in the editor, e.g. by the WordPress app or through the REST API. Nobody has released such a location, so only logged-in users see it until you set it to public in the editor. With the setting "Featured image" these locations are public at once.

Posts which got their featured image before, without a location, can be caught up: in the settings, under "Featured image", start reading the locations of existing posts once. It runs in the background, skips posts whose location you removed in the editor, and shows how many locations it found.

= Google Maps =

The connection to Google Maps is no longer developed further: from version 1.19.0 on, new functions are made for OpenStreetMap only. New installations use OpenStreetMap; websites which already use Google Maps keep it with the functions it has today, as long as an API key is stored.

Google Maps needs an API key, which you get from the Google Cloud Platform. Activate the "Maps JavaScript API" and the "Geocoding API" for it.

= Support =

Questions, problems or ideas? Open a [support request](https://github.com/ymichel/Geolocation-Plugin/issues "support request") anytime, I am happy to help. If you like the plugin, a [review](https://wordpress.org/support/plugin/geolocation/reviews/ "review") is very welcome.

= Overview maps on pages =

Insert the block "Geolocation Map" into a page or a post to show a map with the locations of your posts. In the settings of the block you choose:

* the categories and tags whose posts are shown
* the period in which the posts were published: from a date to a date, this year, last year or the last days
* the width and the height of the map
* a fixed zoom level instead of fitting the map to the markers
* the route: a line which connects the locations in the order of the post dates. Combine it with a category to show the route of a single trip.

A page can contain several maps, and the editor shows each of them as a preview.

= Tracks (GPX) =

A post can carry the track of a GPX file, e.g. the recording of a hike or a bike tour. Choose the file in the Geolocation box of the post editor.

* The file is read in your browser. Only the simplified line of the track is stored with the post; the file itself, its times and elevations are not uploaded.
* With the display setting "Simple map" the map of the post shows the track; the map in the editor shows it as well.
* The post shows the key figures of the track: its length and, if the file contains elevations, ascent, descent and highest point. Below a map it also shows the elevation profile. Pointing at the profile, tapping it or moving along it with the arrow keys shows the distance and the elevation, and the map marks the same place of the track. Both can be switched off in the settings, and the block "Post Location" can show or hide them for a single post.
* An overview map with the option "route" draws the tracks as recorded and the gaps between them as dashed lines. The popup of a post shows the length of its track.
* A post without a location gets the end of its track as location.
* The setting "Shorten tracks" hides a distance at the start and at the end of every track, e.g. to keep your home address private.

= Block "Post Location" =

In a post the block "Post Location" shows the location of the post wherever you place it, as text, as link with a map on hover or as map with its own size. The editor shows a preview of the saved location. The automatic output before or after the post is omitted for posts using the block. The line above the location, "Posted from" and the address by default, can be replaced by your own text, by the address alone or, above a map, left out; in the settings for all posts and in the block for a single post.

With the position setting "Not automatically" a location is only shown in posts containing the block. Such a post still appears on overview maps if its location is enabled and public.

== Installation ==

1. Upload the `geolocation` directory to the `/wp-content/plugins/` directory. (or simply install it from the official package repo)
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Optionally: Install and activate the [OSM proxy](https://wordpress.org/plugins/osm-tiles-proxy/ "OSM tile proxy") to make use of local delivery without tracking options for the source to your visitors.
4. Modify the display settings as needed on the Settings > Geolocation page. The chosen settings can directly be seen in the OSM preview of the settings page.
5. Start posting with geolocation data.
6. Leave a rating on the plugin-page. :-)

== Screenshots ==

1. Editing a post: the Geolocation box with the location and the track of a GPX file
2. Viewing the location in a post; setting: plain text
3. Viewing the location in a post; setting: simple link w/hover
4. Viewing the location in a post; setting: simple map (static)
5. Overview map on a page showing all posts with a location
6. Overview map with the route between the posts
7. The block "Geolocation Map" with its settings in the block editor
8. The track of a GPX file on an overview map
9. The elevation profile of a track follows the pointer and the map marks the same place
10. The list of posts shows every location; the bulk edit form publishes several at once

== Upgrade Notice ==

= 1.19.0 =
Requires PHP 8.3 and WordPress 6.4. Google Maps is no longer developed further; websites which use it keep it.

== Changelog ==

= 1.21.0 =
* new: the block "Geolocation Map" can show the posts of a period only: from a date to a date, this year, last year or the last days.
* new: the line "Posted from" above a location can be replaced by your own text or by the address alone, or left out above a map; for all posts in the settings and for a single post in the block "Post Location".

= 1.20.0 =
* new: existing posts without a location can get the location of their featured image, read once in the background from the settings page.
* new: the settings page converts the shortcodes of existing pages and posts into the blocks, keeping their categories, tags, size, zoom and route.
* new: the elevation profile follows the pointer, a tap or the arrow keys, shows distance and elevation, and the map marks the same place of the track (OpenStreetMap).
* performance: overview maps load the featured images of their posts at once instead of one by one.

= 1.19.0 =
* PHP 8.3 and WordPress 6.4 or newer are required.
* Google Maps is no longer developed further and no longer offered to new installations. Websites which use it keep it, as long as an API key is stored, and see a notice about it in the admin area.
* fix: after "Remove location" the location is switched off and the editor no longer shows a marker at a default position.

= 1.18.0 =
* new: posts created by an app or through the API also get the location of their featured image; a setting decides whether such a location is public.
* new: the list of posts shows the location of every post, and editing several posts at once can publish their locations or take that back.
* fix: a location removed in the editor no longer comes back from the featured image when the post is saved again.

= 1.17.0 =
* performance: the map library (Leaflet or the Google Maps API) is only loaded once a map scrolls into view or a visitor points at a location link.
* performance: fewer database queries on websites whose settings have not been saved since an update.

= 1.16.0 =
* new: an optional link opens the location of a post in OpenStreetMap or Google Maps, depending on the selected provider.
* new: a notice can be shown before a visitor follows that link and leaves your website; in strict privacy mode it is always shown.
* fix: on narrow screens the map of a post is no longer wider than the screen with block themes.

= 1.15.1 =
* the strict privacy mode also covers the admin area: without the proxy the post editor and the settings page show no map, and addresses are looked up through your own server.

= 1.15.0 =
* new: with the OSM tiles proxy plugin the tiles of your maps can be pre-cached from the settings page, so the first visitor does not have to wait for them. This covers the maps of the posts and the overview maps.
* new: the tiles are pre-cached automatically when a page or post is saved; this can be switched off in the settings.

= 1.14.1 =
* new: the key figures and the elevation profile of a track can be switched off in the settings, or shown and hidden per post in the block "Post Location".

= 1.14.0 =
* new: a post can carry the track of a GPX file. The file is read in the browser, only the simplified line is stored.
* new: the map of a post shows its track; an overview map with route="1" draws the tracks as recorded and the gaps between them as dashed lines.
* new: a post shows the key figures of its track (length, ascent, descent, highest point) and, below a map, the elevation profile.
* new: the block "Post Location" shows the location of a post wherever it is placed, with its own display mode and map size.
* new: both blocks show a live preview in the block editor.
* new: the setting "Shorten tracks" hides the start and the end of every track, e.g. to keep a home address private.

= 1.13.0 =
* new: the block "Geolocation Map" shows the overview map in the block editor without typing a shortcode; posts, size, zoom and route are chosen in the settings of the block.

= 1.12.0 =
* new: the popups on the overview map show the featured image, the date and the excerpt of a post.
* new: markers lying close together on the overview map are grouped.
* new: the shortcode of an overview map accepts the attributes cat, tag, width, height and zoom, e.g. [geolocation cat="travel" height="400"].
* new: the attribute route="1" connects the locations of an overview map with a line, in the order of the post dates.
* new: a page can contain several overview maps.
* new: the attributes are explained in the "Help" tab of the settings page.
* the settings page explains which tiles URL is in use when the proxy plugin is active.

= 1.11.0 =
* new: set the location in the editor by clicking on the map or dragging the marker (OpenStreetMap; dragging also with Google Maps).
* new: "My location" button in the editor to use the position reported by your browser.

= 1.10.4 =
* new: strict privacy mode (GDPR) for OpenStreetMap. Maps are only shown if the tiles are delivered by the proxy plugin; otherwise only the location text is shown.
* maps keep working if the tiles proxy plugin does not provide a tiles URL.

= 1.10.3 =
* added the German variants (formal, Austria, Switzerland) and completed the German translation.
* added Spanish, French, Italian, Brazilian Portuguese and Dutch translations.

= 1.10.2 =
* the support links now point to the issues of the plugin's GitHub repository.

= 1.10.1 =
* the author link now points to the plugin's GitHub repository.

= 1.10.0 =
* new: a location can be removed from a post in the editor.
* new: the OSM tiles and Nominatim URLs can be changed in the settings.
* scripts and styles are only loaded where a location is shown and maps are created when they scroll into view.
* addresses are cached and "update all addresses" now runs in the background.
* updated Leaflet to 1.9.4.
* fixed the city derived by Google reverse geocoding and the hemisphere of locations read from a featured image.
* multiple fixes, security hardening and compliance with the WordPress coding standards.

= 1.9.9 =
* fixing visibility

= 1.9.7 =
* fixing javascript calls and settings initialization

= 1.9.6 =
* enhancing address attribute options for OSM display of locations.
* fixing nonce array verify in case not yet filled.

= 1.9.5 =
* fixing GPS location detection from featured image.

= 1.9.4 = 
* fixing unneeded call for location (thx @alexterz)

= 1.9.3 = 
* fixing issue with osm reverse geocode 

= 1.9.2 = 
* fixing issue with page display

= 1.9.1 = 
* fixing page display to also reflect 'public' flag accordingly: no logged in user --> only public locations; if logged in --> all locations

= 1.9.0 = 
* eliminating the presence of the geo-div on non-geo pages
* removing orphaned code elements
* fixing missing div-tag for geolocation-link
* fixing 'public' flag functionality: if geo is switched on, a location is always shown if the flag is enabled but when it is not enabled, the geoinformation is only shown to logged in users. 
* adding new display option: Simple map (static) that is always shown and not only when hovering over the link.

= 1.8.2 =
* fixing clean_coordinates

= 1.8.1 =
* fixing add_geo_support

= 1.8.0 = 
* conditional load for js-libs for page and posts display (only loaded if geo data is available).

= 1.7.6 = 
* extending reverse geocoding: if 'load' is used, the name of the location will be determinded automatically. One can overwrite the name however if updating the text-field and saving the post without re-applying the 'load' button.

= 1.7.5 =
* fix: skipping additional reverse geocode when saving if address is already available
* fix: lib/css usage at footer

= 1.7.4 =
* reverse geocode fixes

= 1.7.3 =
* sanitizing fixes

= 1.7.2 = 
* fixing save method 

= 1.7.1 =
* fixing timing for osm page display

= 1.7 = 
* enabling live preview of all settings in settings panel
* fixing custom image incl. shadow, i.e, WP-pin display
* enforcing WPCS rules for this plugin 

= 1.6 = 
* removal of jQuery usage (vanilla JavaScript)
* reducing calls for reverseGeocode in OpenStreetMap
* embedding leaflet js and css to ommit external request to 3rd parties
* adjusting google maps scripts to reflect latest API changes
* removing orphaned js-lib
* fixing several minor bugs including code cleanup

= 1.5.3 =
* bugfix for deriving the geodata from the featured image

= 1.5.2 =
* fixing typos :-(

= 1.5.1 =
* fixing reverseGeocode on empty address

= 1.5 =
* new function: when there is no geoinformation at a particular post, the plugin tries to receive it from the featured image gps data instead.
* code cleanup

= 1.4 =
* translations
* split funcitons by providers
* fixing zoom issue for osm when hovering over link

= 1.3 =
* code cleanup
* enhancing plugin options in install functionality

= 1.2 =
* introduce dynamic preview in settings page to directly see the effect instead of displaying fixed images

= 1.1.1  = 
* bugfix for OSM urls when searching for a location or the location is reverse geocoded from lat and lon

= 1.1 = 
* enabling the usage of the osm proxy [Tiles Proxy for OpenStreetMap](https://wordpress.org/plugins/osm-tiles-proxy/ "Tiles Proxy for OpenStreetMap")

= 1.0 = 
* introducing OSM as an alternative for google maps by using leaflet-api
* for new installations, OSM is the default
* preparing readyness for osm tile proxy plugin to overcome DSGVO/GDPR tracking

= 0.7.4 = 
* fixing issue with missing reset in subquery within THE_LOOP

= 0.7.3 = 
* disabling unfinished osm support

= 0.7.2 =
* settings bugfix

= 0.7.1 =
* various tiny bug fixes

= 0.7 =
* code reorganization
* preparation of variable SHORTCODE
* preparation of OSM usage within plugin
* on plugin deletion, options and addresses are removed
* jQuery refrerence was fixed for compatibility with WP_DEBUG switch

= 0.6.2 =
* fixed issue in admin panel where map was not displayed

= 0.6.1 =
* code cleanup minor things

= 0.6.2 =
* fixed issue in admin panel where map was not displayed

= 0.6 =
* optimizing 'update all Addresses'
* introducing 'page mode', i.e., usage of [geolocation] in a page to provide a map with multiple locations shown together

= 0.5.3 =
* fixing 'update all Addresses' to really process al posts providing geolocation information (and not just the first few entries).

= 0.5.2 =
* fixed bugs
* moved screenshots from plugin to asset folder (shown on description and thus not locally neccessary)
* added plugin icon ;-)

= 0.5.1 =
* fixed bugs

= 0.5 =
* improved "plain" option: google-apis are no longer loaded for a visiting user but only if a backend user is logged in.
* reverse geocoding now uses the website language for the texts being shown and locally stored (also to be seen in admin panel)
* added feature to "re-run" address determination, i.e., update all geodata posts with proper address information (also respecting the language of the given site)

= 0.4.2 = 
* fixing bug in saving geolocation to post_meta

= 0.4.1 = 
* starting GDPR/DSGVO compliant "show only" mode without accessing any external services
* fixing http to https accesses
* fixed reverse geocoding

= 0.4 =
* visualization enhanced: display geolocation either as plain text or as simple text incl. map w/mouse over (default till now)
* since Google changed their policy and an API key is required, the plugin will now show an error message if this key is missing. 

= 0.3.7 =
* re-enabled the usage without API key

= 0.3.6 =
* fixed reverse geocoding

= 0.3.5 =
* fixed default_settings

= 0.3.4 =
* fixed update hook

= 0.3.3 =
* fixed display by applying update hook

= 0.3.2 =
* fixed display 

= 0.3.1 =
* fixes Google Maps API key option
* fixed Google Link
* performance/code optimizations

= 0.3 = 
* introduced Google Maps API key option
* starting i18n for EN and DE

= 0.2.2 =
* code optimizations

= 0.2.1 =
* fixed some left overs from the previus release

= 0.2 =
* updated Google API calls to recent version
* taking over ownership for plugin :-)

= 0.1.1 =
* Added ability to turn geolocation on and off for individual posts.
* Admin Panel no longer shows up when editing a page.
* Removed display of latitude and longitude on mouse hover.
* Map link color now defaults to your theme.
* Clicking map link now (properly) does nothing.

= 0.1 =
* Initial release.
