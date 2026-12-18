# Testing the plugin in a real instance

The unit tests (`composer test`, `npm test`) only cover code which calculates. Whether maps appear, the editor works and settings take effect can only be seen in a running WordPress. This file describes how to start such an instance on your computer, fill it with demo content and run the browser checks in `tests/browser/` against it.

## Requirements

- Node.js 22 or newer and an internet connection: the instance downloads WordPress, and the maps load tiles.
- Nothing has to be installed in WordPress by hand and no database is needed.

## Set up

```bash
npm ci
npm run wp:browser   # once: downloads a headless Chromium for the checks
npm run wp:start     # starts WordPress on http://127.0.0.1:9400 and keeps running
```

In a second terminal, as soon as the first one reports that WordPress is running:

```bash
npm run wp:seed      # creates the demo content and resets the settings of the plugin
```

What you get:

- [WordPress Playground](https://wordpress.github.io/wordpress-playground/) with the latest WordPress. You are logged in as administrator automatically.
- This checkout is mounted as the plugin "geolocation", so every change to a file takes effect at once.
- The plugin [osm-tiles-proxy](https://wordpress.org/plugins/osm-tiles-proxy/) is installed and active, and "Use Proxy" is switched on.
- Demo content: nine posts with locations ("Trip to Berlin", "Trip to Hamburg", ...), three of them with a track, and pages with overview maps ("Map", "Germany Tour", "Our route", "Munich to Venice", ...). It is defined in `tests/browser/mu-plugins/geolocation-test-content.json`.
- The WordPress files and the database are kept in `tests/browser/.instance/`, which Git ignores. The instance survives a restart; delete the folder to start from scratch.

`npm run wp:seed` can be repeated at any time. It overwrites the posts and pages of the demo content and the settings of the plugin, and keeps a stored Google Maps API key.

## Run the checks

```bash
npm run wp:check                       # the checks which also run in CI, one after another
npm run wp:check -- test-track test-route
node tests/browser/test-map-link.js    # a single check with its full output
node tests/browser/test-overview-map.js --google
```

- A check prints what it measured as JSON. An empty list `"errors"` means that the pages raised no JavaScript error. Checks with expectations also list in `"failed"` the expectations which are not met and then end with exit code 1. Control images are written to `tests/browser/out/`.
- `npm run wp:check` (`tests/browser/run.js`) runs the checks and says for each whether it passed: it fails when the check ends with an error, reports JavaScript errors or expectations not met. A failed check is repeated once after `npm run wp:seed`, as the instance and the external servers sometimes stumble. The output of each check goes to `tests/browser/out/<check>.log`, a summary to `tests/browser/out/summary.md`. The list in `run.js` leaves out the checks for Google Maps, the pre-caching checks and the screenshots.
- Most checks change settings or a post and restore them at the end. If one is interrupted, `npm run wp:seed` brings the instance back to the starting point.
- **Map providers:** new functions are made for OpenStreetMap only, but websites which use Google Maps keep it. A change to code which both share has to be checked with Google Maps as well. Checks which know the option `--google` repeat their steps with Google Maps; the others switch the provider themselves or are independent of it.
- **Google Maps needs your own API key.** Enter it yourself under Settings > Geolocation in the instance. It is stored in the database of the instance only; never put a key into a file of the repository.
- The plugin only offers Google Maps to websites which use it, so a fresh instance shows neither the provider nor the field for the key. Open `http://127.0.0.1:9400/wp-admin/admin-ajax.php?action=geolocation_test&do=use_google` once: the helper stores a placeholder as key and selects Google Maps, and the settings page then shows the field, where you replace the placeholder by your key. Without a key the checks run with OpenStreetMap only.
- The checks for pre-caching request tiles from the OpenStreetMap servers. Run them sparingly.

Another instance can be used with `GEOLOCATION_TEST_URL` (its address) and `GEOLOCATION_TEST_DIR` (the folder of its WordPress files, needed by the pre-caching checks). It needs the test helper as must-use plugin and the demo content. `npm run wp:start -- --port=9401` starts the instance on another port.

## In CI

The workflow "Browser checks" (`.github/workflows/browser.yml`) does the same for every pull request on GitHub: it starts WordPress Playground with the latest WordPress, runs `npm run wp:seed` and `npm run wp:check`, with OpenStreetMap only, as CI has no Google Maps API key. The summary of the run lists every check with its result, and the artifact "browser-checks" holds the logs and the control images. The run takes about half an hour.

For the time being the workflow is advisory: a failed run has to be looked at, but it does not block a merge by itself, as Playground and the external servers it uses (map tiles, Nominatim, Wikimedia) sometimes fail.

## What to put into a pull request

Every pull request needs proof of a successful test in a real instance. A passed run of the workflow "Browser checks" is such proof for OpenStreetMap, as long as a check covers the change: link the run. Otherwise add the output of the checks you ran, or a control image from `tests/browser/out/`, and name the WordPress version, the map provider and the browser (the checks use headless Chromium). Changes to code which Google Maps shares need a run with `--google` in your own instance. List what you did not test.

## Writing a check

- A check is a Node.js script which opens pages with Playwright, collects what it measures in an object and ends with `report( out, { ... } )` from `lib.js`. Each expectation is a label and a condition: `'the map is drawn with Leaflet': out.map.leaflet === true`. Write the conditions so that they hold in a fresh instance with the demo content and in an instance which has seen other checks before.
- Collect JavaScript errors of the pages in `out.errors` (`page.on( 'pageerror', ... )`).
- Restore at the end what the check changed, also when it fails (`try` / `finally`).
- A check which covers both providers loops over `await providers( page )`: without an API key in the instance that is OpenStreetMap only.
- Add the check to the list in `run.js` unless it needs Google Maps or requests many new tiles from the OpenStreetMap servers.

## The checks

| Script | Purpose |
|---|---|
| `test-api-location.js` | Checks that a post which is not saved in the editor gets the location of its featured image: created through the REST API with the image, the image added later, an image without a position, a post which has a location already, a location removed in the editor, and the setting which makes such locations public. Runs with both providers, creates photos with GPS data itself and deletes its posts and photos at the end. |
| `test-block-period.js` | Checks the period of the block "Geolocation Map": the posts shown for this year, last year, the last days and fixed dates, on the first view and from the cache, the fields in the editor with the preview, and pre-caching. Creates or updates the page "Period test"; moves the dates of four demo posts and restores them. |
| `test-block-preview.js` | Checks the preview of both blocks in the editor: map, empty message, wide alignment and reload after a change for "Geolocation Map"; map with track, key figures and elevation profile, plain text and link for "Post Location"; the preview page refuses a wrong nonce. With `--google` the previews are checked with Google Maps. |
| `test-block.js` | Checks the block "Geolocation Map": rendering on the website and through the REST API, registration and the controls in the editor. Creates or updates the page "Block test". |
| `test-bulk-location.js` | Checks the list of posts: the column "Location" and the field of the bulk edit form which publishes locations or takes that back, including "No change", a post without a location and what a logged-out visitor then sees on the overview map. Runs with both providers and sets the locations of "Trip to Berlin" and "Trip to Dresden" to public again. |
| `test-classic-editor.js` | Checks the Geolocation box in the classic editor (post "Trip to Dresden"): choosing a GPX file, saving, the output on the website, removing. Switches the block editor off through the test helper. With `--google` also with Google Maps. |
| `test-convert-shortcodes.js` | Checks converting the shortcode into blocks: creates pages with different shortcodes (attributes, typographic quotes, shortcode block, classic content, unknown category, shortcode within text) and a post, compares what a logged-out visitor sees before and after, and checks that the shortcodes which cannot be converted stay. Saves and writes back the content of every page and post with the shortcode, as the conversion covers all of them. With `--google` the same with Google Maps. |
| `test-derive-locations.js` | Checks reading the locations of existing posts from their featured images, started on the settings page: posts with photos of Leipzig and Rome get their locations, a photo without a position and a location removed in the editor are left alone, a post with a location keeps it, and a second run only checks what is left. With `--google` the addresses come from Google. Deletes its posts and photos. |
| `test-editor-location.js` | Checks picking a location in the post editor: click on the map, dragging the marker, "My location" (with a simulated browser position and with the permission denied) and the "Off" state. With `--google` it repeats the checks for Google Maps. Restores the demo location of "Trip to Hamburg" afterwards. |
| `test-google-offer.js` | Checks that Google Maps is only offered to websites which use it. In an instance without an API key it expects the settings page of a new website (no select, no key field, no request to Google) and that Google Maps cannot be stored; then it stores a placeholder as key and checks the choice, the notice for administrators with its link to hide it, and that removing the key switches to OpenStreetMap. In an instance with a key it expects the select and the hint, and the key field following the select. Needs OpenStreetMap selected; never reads or changes the API key. |
| `test-google.js` | Checks the Google Maps provider. Needs an API key stored in the test instance. Covers the overview map (clusters, popup), the map of a single post and the editor (click, dragging the marker, address lookup). Switches the provider to Google and back to OSM. |
| `test-elevation-follow.js` | Checks that the elevation profile of "Trip to Potsdam" follows the pointer, a tap and the arrow keys and that the map shows the same place of the track (first and last position at the ends of the profile), and that a shortened track shows no place at its hidden ends. With `--google` the profile follows without a place on the map. Restores the provider and "Shorten tracks". |
| `test-help-tab.js` | Opens the help of the settings page in English and in German and prints its two tabs: "Maps", which explains the blocks and does not mention the shortcode, and "Shortcode" for existing content. Switches the site language to German and back. |
| `test-languages.js` | Checks the translated texts of all ten languages in the browser (settings, help tab, Geolocation box, both blocks, output of a post, preview page) and reports texts which are still English or show HTML entities. Uses the test helper to switch the language. |
| `test-lazy-library.js` | Checks with both providers that the map library (Leaflet or the Google Maps API) is only loaded when it is needed: not before a map is about to scroll into view, not before the visitor points at a location link, clustering only on overview maps, and nothing on a page without a location. Restores the provider and the display mode. |
| `test-location-block.js` | Checks the block "Post Location" in the post "Trip to Berlin": map with its own size, plain text, the display of the settings, no second automatic output, rendering through the REST API and the controls in the editor. Restores the content of the post afterwards. |
| `test-location-line.js` | Checks the line with the location ("Posted from …"): own text, only the address and no line in the settings and in the block "Post Location", on the website, in the preview and in the editor. Restores the default setting. |
| `test-map-link-align.js` | Checks with both providers, on a desktop and on a phone, that the map of a post is not wider than the screen and that the link to the external map starts at the same edge as the map and the track details. The link has to be switched on; the settings stay as they are. |
| `test-map-link.js` | Checks the link to the external map with both providers: off by default, the plain link, the notice before leaving (chosen and forced by the strict privacy mode), no link without JavaScript, the three display modes, the option of the block "Post Location" and the checkboxes of the settings page. The link is not followed. Restores the settings and the post "Trip to Berlin". |
| `test-osm-proxy-fallback.js` | Checks the tile URL when the proxy's cache or REST delivery is switched off. Writes a temporary file into the must-use plugins of the instance (`tests/browser/mu-plugins`), which it removes again. |
| `test-osm-proxy.js` | Activates the plugin `osm-tiles-proxy`, enables "Use Proxy" and checks that settings preview, post map, page map, editor and hover map load tiles and Leaflet through the proxy. The proxy plugin must be installed in the test instance. |
| `test-overview-map.js` | Checks the overview map of a page: marker clustering and the popup with image, title, date and excerpt. Adds two demo posts (Luebeck, Potsdam) and a featured image plus excerpt for "Trip to Hamburg" if they are missing, and writes control screenshots to `out/`. With `--google` it also loads the map with Google Maps. |
| `test-precache-on-save.js` | Checks that the tiles of a post are pre-cached when it is saved: on by default, the tiles arrive on the disk of the host, nothing is scheduled when switched off. Uses "Trip to Dresden" with zoom level 18 and a larger map (`node test-precache-on-save.js 1100x700` for a rerun with new tiles); settings are restored afterwards. |
| `test-precache-overview.js` | Checks the tiles the plugin calculates for overview maps (shortcodes and blocks on seven pages) against the tiles Leaflet really requests, on a desktop and on a phone. Every requested tile has to be among the calculated ones. |
| `test-precache-progress.js` | Checks the detailed progress of pre-caching on the settings page: the status refreshes itself without reloading the page, posts are processed from new to old, and with the argument `cancel` a run is cancelled and stays cancelled. `node test-precache-progress.js <zoom> <width>x<height> [cancel]` - choose a view whose tiles are not cached yet. |
| `test-precache-row.js` | Checks that the row "Pre-cache tiles" of the settings page follows the checkbox "Use Proxy" at once, shows a hint instead of the status while the proxy is not saved as used, and stays shown or hidden after saving. |
| `test-precache-run.js` | Checks a pre-cache run with tiles never requested before: `node test-precache-run.js 18` changes the default zoom level for the test, `node test-precache-run.js 9 1000x600` also the map size, so the run needs several batches. WordPress runs the batches itself; the files are checked on the disk of the host. Settings are restored afterwards. |
| `test-precache-switch.js` | Checks that the switch "pre-cache when saved" survives saving the settings while its row is not shown (proxy off, Google Maps), in both positions. |
| `test-precache.js` | Checks pre-caching of tiles: the tiles the plugin calculates for four posts against the tiles Leaflet really requests, the row on the settings page, pre-caching when a post is saved, and that nothing is offered without the proxy or with Google Maps. It deletes tile files on the host, which the PHP workers of WordPress Playground do not notice reliably, so its numbers of stored tiles are not trustworthy; use `test-precache-run.js` for the run itself. |
| `test-proxy-fields.js` | Checks the fields which follow the checkbox "Use Proxy" on the settings page: the address of the proxy, the explanation of the own tiles URL, and that this URL is read-only while the proxy is used but keeps its value. |
| `test-query-loop.js` | Checks the block "Post Location" inside a query loop (page "Loop test"): every post shows its own location, on the website and in the previews of the editor. With `--google` also with Google Maps. |
| `test-remove-location.js` | Checks "Remove location" in the block editor with the post "Trip to Munich": afterwards the post has no location, the location is switched off, the map shows no marker, and nothing comes back when the post is saved again; then a new location is chosen. With `--google` the same with Google Maps. Restores the location of the post. |
| `test-route.js` | Checks the route line of an overview map (`route="1"`). Gives the demo posts times in the order of a round trip and creates the page "Route test" if missing; writes control screenshots to `out/`. With `--google` it also loads the map with Google Maps. |
| `test-shortcode-attributes.js` | Checks the attributes of the overview map shortcode (`cat`, `tag`, `width`, `height`, `zoom`) and several maps on one page. Creates the category "North", the tag "capital" and the page "Shortcode test" if they are missing. |
| `test-strict-admin.js` | Checks the strict privacy mode in the admin area: which hosts the browser of an author contacts in the editor and on the settings page with and without the proxy, that the address search works through the site, that the preview follows the checkboxes, and the unchanged behaviour without the strict mode and with Google Maps. Nothing is saved to the post. |
| `test-strict-hint.js` | Checks the hint below the strict privacy mode: shown at once when the mode is on without the proxy, before and after saving, and that visitors then get the location text only. |
| `test-strict-privacy.js` | Checks the strict privacy mode: working proxy, deactivated proxy plugin (text only, no external requests, admin notice), and the mode switched off. Ends with the proxy active, "Use Proxy" on and the strict mode off. |
| `test-tiles-field.js` | Shows how the settings page explains the tiles URL with the proxy in use and with "Use Proxy" switched off; restores "Use Proxy" afterwards. |
| `test-track-switches.js` | Checks the switches for the key figures and the elevation profile of a track: both settings in all combinations, the popup of the overview map, the options of the block "Post Location" overruling the settings, and the options in the editor. Restores the settings and the post "Trip to Potsdam" afterwards. With `--google` everything runs with Google Maps. |
| `test-track.js` | Checks the GPX track of a post: reading a file in the editor (also one without a track), saving, the map of the post, the overview map with a route, shortening and removing. Writes its GPX files to `out/` and leaves "Trip to Hamburg" and "Trip to Potsdam" with a track. With `--google` the maps are also loaded with Google Maps. |
| `test-upgrade-uninstall.js` | Checks the upgrade from the state of version 1.9.9 and the uninstall routine through the test helper, which backs up the plugin's options and geo data in the database and compares the restored data with it. |
| `screenshot-1.js` | Takes screenshot 1 (editing a post) into `out/`, using the post "Munich to Venice by bike" with its track. Also checks that the track is drawn on the editor map, removed and drawn again. With `--google` it writes control images of the editor with Google Maps instead. |
| `screenshots-profile-list.js` | Takes the screenshots 9 (the elevation profile of "Trip to Potsdam" following the pointer, with the place on the map) and 10 (the list of posts with the column "Location" and the bulk edit form) into `out/`. Nothing is saved. |
| `screenshots-route.js` | Takes the screenshots 7 (overview map with a route), 8 ("Shortcode" help tab of the settings page) 9 (the block in the editor, not saved) and 10 (overview map with the track of the page "Munich to Venice") into `out/`. Since the demo posts have tracks, a new screenshot 7 shows the gaps as dashed lines. Creates or updates the page "Our route". |
| `screenshots.js` | Takes the wordpress.org screenshots 2 to 6 into `out/` (PNG, 2732 px wide). It waits until all map tiles are loaded and switches the display mode (plain, link, map) through the settings page; the instance ends on "map". |

`lib.js` holds what all checks share: the address of the instance and the lookup of posts by their slug, as ids differ between instances.

## The test helper

`tests/browser/mu-plugins/geolocation-test-helper.php` is a must-use plugin of the test instance and not part of the released plugin. It offers `admin-ajax.php?action=geolocation_test&do=...` for administrators: `seed`, `meta&post=...`, `forget_location&post=...`, `classic_on`/`classic_off`, `use_google`, `show_notice`, `language&locale=...`, `tiles&post=...`, `run_cron` (optionally `&hook=...`), `state`, `backup`, `restore`, `simulate_old` and `uninstall_test`.

## Things to know

- Never uninstall or delete the plugin through the WordPress screens of the instance: its folder is your checkout. `test-upgrade-uninstall.js` runs the uninstall routine through the helper, which keeps a verified backup in the database and restores it.
- Playground logs every visitor of the browser in. To see what a logged-out visitor gets, request the page without login but with the cookie `playground_auto_login_already_happened=1`, as `test-bulk-location.js` does.
- Playground answers a request without cookies by a redirect which logs in. The helper adds the cookie to the requests the site sends to itself, so pre-caching works.
- Do not delete tile files by hand to test pre-caching: the PHP workers of Playground do not notice that reliably. Use a zoom level or map size whose tiles have never been requested.
- Playground sometimes answers the request for a tile which has just been stored with "500 Internal Server Error". Pre-caching then reports these tiles as failed, which is correct; it is not an error of the plugin or the proxy.
- The posts of the demo content load photos from Wikimedia Commons, so the checks for the strict privacy mode list `upload.wikimedia.org` among the external requests.

## Screenshots for wordpress.org

`screenshots.js`, `screenshot-1.js`, `screenshots-route.js` and `screenshots-profile-list.js` write the screenshots as PNG, 2732 pixels wide, to `tests/browser/out/`. The two images which show the shortcode (5 and 8 of `screenshots.js` and `screenshots-route.js`) are not published any more: their images 6, 7, 9 and 10 are the published screenshots 5, 6, 7 and 8. `screenshots-profile-list.js` writes the screenshots 9 and 10 under their published numbers. On macOS they are converted with:

```bash
cd tests/browser && for pair in 1:1 2:2 3:3 4:4 6:5 7:6 9:7 10:8; do sips -s format jpeg -s formatOptions 85 out/screenshot-${pair%:*}.png --out ../../.wordpress-org/screenshot-${pair#*:}.jpg; done
# after screenshots-profile-list.js, which overwrites out/screenshot-9.png and -10.png:
for i in 9 10; do sips -s format jpeg -s formatOptions 85 out/screenshot-$i.png --out ../../.wordpress-org/screenshot-$i.jpg; done
```
