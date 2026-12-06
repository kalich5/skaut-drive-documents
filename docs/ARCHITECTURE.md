# Architecture

## Bootstrapping

`skaut-drive-documents.php` defines `SGDD_VERSION`, `SGDD_FILE` and `SGDD_DIR`, loads `vendor/sgdd-autoload.php` and every plugin class explicitly, and calls `Plugin::init()`, which registers the hooks:

| Hook | Handler |
| --- | --- |
| activation | `Plugin::activate()` – checks the PHP extensions |
| `init` (0) | `Plugin::load_textdomain()` – the bundled translations |
| `init` (1) | `Options::init()` – creates the option objects |
| `init` | `Blocks::register()` – the blocks |
| `rest_api_init` | `Rest_Controller::register_routes()`, `Public_Rest_Controller::register_routes()` |
| `template_redirect` (1) | `File_Proxy::handle()` – files of blocks for logged-in users |
| `admin_*` | `Admin::init()` – menu, settings pages, OAuth actions, notices |
| `wp_dashboard_setup`, `admin_menu` | `Dashboard::init()` – widget and page with recently changed documents |
| option filters, `network_admin_*` | `Network::init()`, `Network_Settings_Page::init()` – multisite network settings |

## Dependencies and the autoloader

The runtime Composer dependencies (the Google API client, Guzzle, google/auth, Monolog, PSR packages, …) are copied into `dist/vendor/` by **PHP-Scoper** (`scoper.inc.php`) with the namespace prefix **`Sgdd\Vendor`**, so they can't clash with other plugins that bundle the same libraries.

- The packages are read from `vendor/composer/installed.json`, leaving out `dev-package-names`.
- From `google/apiclient-services` (hundreds of APIs), only the Drive service is copied.
- `scripts/build-plugin.mjs` runs `composer dump-autoload --classmap-authoritative` in the scoped copy and writes **`dist/vendor/sgdd-autoload.php`**:
  - it registers its own `spl_autoload_register()` for `Sgdd\Vendor\…` classes from `autoload_classmap.php`;
  - it requires the `autoload_files.php` entries, except the global class aliases of the Google client.

  Composer's own autoloader isn't used, so it can't clash either.
- The build fails if `dist/vendor` grows over 10 MB (it is about 4.5 MB).

## Options (`Sgdd\Options`)

`Options::init()` creates static option objects (`includes/options/`): `Text_Option`, `Integer_Option`, `Select_Option`, `Root_Path_Option` (stored values) and `Readonly_Option` (values shown for copying, e.g. the redirect URI). Each one registers itself with the Settings API (`add_field()`), sanitizes the submitted value and returns a typed value from `get()`.

| Option | Meaning |
| --- | --- |
| `sgdd_client_id`, `sgdd_client_secret` | The Google OAuth app |
| `sgdd_access_token` | The OAuth token (`Google_Client::TOKEN_OPTION`) |
| `sgdd_root_path` | Path to the root folder: `['root', …]` for My Drive or `[driveId, …]` for a shared drive |
| `sgdd_embed_height`, `sgdd_folder_type`, `sgdd_order_by` | Block defaults (Advanced options) |
| `sgdd_cache_minutes` | Cache lifetime, 0 = no cache |
| `sgdd_cache_generation` | Cache generation counter, see below |

The names are the same as in version 1, so an upgraded site stays connected. The version 1 block (`skaut-google-drive-documents/block`) is not supported any more.

## OAuth (`Sgdd\Admin\OAuth`)

1. The Basic options page (`Basic_Settings_Page`) shows the values for registering a Google OAuth client and the *Grant access* button.
2. `admin.php?page=sgdd_basic&action=oauth_grant` (nonce checked in `Admin::handle_action()`) → `OAuth::grant_redirect()` sends the user to Google with a **`state` nonce** against CSRF. The scope is `Drive::DRIVE`, needed for sharing files.
3. Google redirects back to `action=oauth_redirect` → `OAuth::grant_return()` verifies the state, exchanges the code, requires a refresh token, tests the Drive API and stores the token.
4. `Google_Client::drive()` refreshes the token when it expires. If Google refuses the refresh, the token is deleted and the plugin shows as not authorized.
5. `action=oauth_revoke` revokes and deletes the token.

`Google_Client::call()` wraps every API call and converts errors to the plugin's exceptions (`includes/exceptions/`): `Not_Authorized_Exception` (503), `Not_Found_Exception` (404), `Outside_Root_Exception` (403) and `API_Exception` (502, or 429 for rate limits). Their messages are translated and shown to editors; visitors see nothing (`Markup::error()`).

## Google Drive access and caching (`Sgdd\Drive`)

All Drive operations go through `Drive`:

- `list_folder()` – paginated, folders first, shortcuts resolved;
- `get_file()` and `get_name()`;
- `list_drives()`;
- `content()` – Docs/Sheets exported and converted;
- `is_public()` and `share_publicly()`;
- `check_path()` – the root folder check, see `CLAUDE.md`.

`Drive_Search` finds files in a folder **and its subfolders**: `search()` (full text) and `recent()` (`modifiedTime`, newest first). Google can only search a whole drive (`corpora` `user`, or `drive` with the drive ID of the root path), so results are filtered by `is_inside()`, which walks up the parents (cached, seeded from the search results, at most 30 levels). At most 500 candidates are read per query. `is_inside()` is also the access check of the file proxy.

Results are cached in **transients** named `sgdd_{generation}_{key}`, e.g. `sgdd_3_list_<md5>`, `sgdd_3_parents_<md5>`, `sgdd_3_search_<md5>`, `sgdd_3_recent_<md5>` (the time is rounded to the hour) or `sgdd_3_content_v2_<md5>`. The lifetime is `sgdd_cache_minutes`. Instead of deleting transients one by one, **`Drive::clear_cache()` increments `sgdd_cache_generation`**, which makes every old key unreachable; old transients expire on their own. The cache is cleared after sharing, granting or revoking access, and by the *Clear the cache now* button.

## Converting Google Docs and Sheets to HTML

Used by the Drive document content block:

- **`Html_Cleaner`** (abstract) – loads the exported HTML into `DOMDocument` and rebuilds it from a whitelist of elements:
  - headings are shifted one level down (`h1` → `h2`);
  - `google.com/url?q=` link redirects are removed;
  - images allow `http(s)` sources or base64 `data:image/(png|jpeg|gif|webp)` URIs, other images are dropped;
  - the result goes through `kses()`.
- **`Css_Style`** – reads the formatting from the `<style>` classes and inline styles Google generates: bold, italic, underline, alignment, and background and text colours (the defaults white/black are ignored).
- **`Document_Content::from_document()`** – a Google Docs document exported as `text/html` → clean HTML. Bold, italic and underline become `strong`, `em` and `u`, and empty spacing paragraphs are removed.
- **`Spreadsheet_Content::from_spreadsheet()`** – a spreadsheet exported as `application/zip` (one HTML file per sheet) → a list of `{name, html}` tables:
  - Google's row numbers, column letters and freeze-bar cells are removed;
  - empty trailing rows and columns are trimmed (merged cells are counted);
  - cell colours are kept as inline styles.

`Drive::content()` caches the converted result (key `content_v2_…`); bump the version in the key when the conversion output changes.

## REST API (`skaut-drive-documents/v1`, `Sgdd\Rest\Rest_Controller`)

| Route | Method | Capability | Purpose |
| --- | --- | --- | --- |
| `/browse?path[]=…` | GET | `edit_posts` | Folder content for the block file picker, with breadcrumbs. The path starts at the root folder and is checked with `check_path()`. |
| `/sharing?path[]=…` | GET | `edit_posts` | Whether a file/folder is shared with anyone with the link |
| `/sharing` | POST | `publish_posts` | Share a file, or a folder and the files in it |
| `/sheets?path[]=…` | GET | `edit_posts` | Sheet names of a spreadsheet |
| `/root-selection?path[]=…` | GET | `manage_options` | Drives and folders for choosing the root folder in the settings |

Errors are returned as `WP_Error` with the exception's HTTP status. The editor scripts call the API with `@wordpress/api-fetch` (`src/ts/editor/api.ts`).

### Public routes (`Sgdd\Rest\Public_Rest_Controller`)

The frontend scripts of the blocks use two routes open to visitors (`permission_callback` `__return_true`):

| Route | Purpose |
| --- | --- |
| `/folder?base[]=…&signature=…&options=…&path[]=…` | The HTML of a subfolder for the folder navigation, with breadcrumbs |
| `/search?base[]=…&signature=…&options=…&query=…` | The HTML of the search results (at most 50) |

A visitor must not be able to list arbitrary folders, so the block renders its **base path signed** with `Signature::sign_path( $path, $visibility )` (HMAC-SHA256 with `wp_salt( 'auth' )`). The route verifies the signature, then `check_path()` checks `base + path`. The visibility is part of the signature: a block for logged-in users requires `is_user_logged_in()` (the block passes a `wp_rest` nonce as `X-WP-Nonce`). `options` is the JSON of the display options (`List_Options`).

## Visibility and the file proxy

Every block has a `visibility` attribute: `public` (default) or `logged-in` (`Blocks\Access`). A `logged-in` block renders a login link for visitors (`Access::login_message()`), and its files are linked through **`File_Proxy`** instead of Google (`Blocks\Links` decides which URL to use; Google Forms always link to Google):

- URL `/?sgdd_file=<id>&sgdd_sig=<Signature::sign( 'file', id )>&sgdd_inline=1`;
- the proxy requires a valid signature, a logged-in user (otherwise `auth_redirect()`), the file inside the root folder (`Drive_Search::is_inside()`), not a folder and at most 100 MB;
- Google files are exported as PDF, other files are downloaded (`alt=media`) and streamed in 64 KB chunks;
- only PDFs and raster images are sent inline (preview); everything else as an attachment. Headers: `X-Content-Type-Options: nosniff`, `Content-Security-Policy: sandbox`, `Cache-Control: private, no-store`.

### Multisite network settings (`Sgdd\Network`, `Admin\Network_Settings_Page`)

When the plugin is network-activated, the network option `sgdd_network_mode` chooses the mode (page *Network Admin → Settings → Google Drive documents*, `settings.php?page=sgdd_network`, saved through `network_admin_edit_sgdd_network`):

- `site` (default) – every site has its own options, as without multisite.
- `shared` – the options in `Network::SHARED_OPTIONS` (`sgdd_client_id`, `sgdd_client_secret`, `sgdd_access_token`, `sgdd_root_path`, `sgdd_cache_generation`) are stored as **network options**. `Network::init()` adds `pre_option_*` / `option_*` / `pre_update_option_*` filters, so `get_option()` and `update_option()` work with the shared values on every site (also the token refresh in `Google_Client`). `delete_option()` can't be redirected by a filter, so the token is deleted with `Network::delete_option()`.
  - The connection is edited on the main site's Basic options page by super admins only: `Network::can_edit_connection()` guards the page, the OAuth actions and the `/root-selection` route, and `option_page_capability_sgdd_basic` requires `manage_network_options`. Other sites show the state of the shared connection instead of the form.
  - Switching to `shared` for the first time copies the main site's connection (`Network::set_mode()`), so a network which used the plugin on the main site stays connected.
  - Transients get an `n` in their name (`sgdd_n{generation}_…`, `Drive::transient_name()`), so the cache of the site's own connection is never used for the shared one. Clearing the cache on any site clears it for all.
  - Advanced options (block defaults, cache lifetime) stay per site.

In a multisite network, users are logged in on every site, so `Access::is_member()` also requires `is_user_member_of_blog()` (or a super admin). `Signature::sign()` includes `get_current_blog_id()`, because the sites share the salts. Options and transients are per site (except the shared mode above); `uninstall.php` deletes the network options and cleans up every site with `switch_to_blog()`.

Thumbnails come from Google and would reveal private files, so they are only shown in public blocks.

## Blocks

`Blocks::register()` registers each block from `dist/build/<block>/block.json` (`apiVersion` 3) with a PHP `render_callback` (all blocks are dynamic, `save` returns `null`). It sets up the script translations and passes the plugin settings to the editor as `window.sgddEditor`. The frontend CSS is shared through the `sgdd-blocks` style handle.

| Block | PHP renderer | Notes |
| --- | --- | --- |
| `skaut-drive-documents/document` | `Document_Block` | One file as an embedded preview, embedded Google editor (`mode: edit`) or link card, with Open/Download/Edit buttons. Rendered from the attributes only, without any Drive request. |
| `skaut-drive-documents/folder` | `Folder_Block` | Files of a folder as a list or grid. `check_path()` + `list_folder()`. With `navigateSubfolders`, `view.ts` opens subfolders on the page over `/folder` with breadcrumbs. Previews open in a `<dialog>` (`src/ts/frontend/preview.ts`). |
| `skaut-drive-documents/search` | `Search_Block` | A search form; `view.ts` calls `/search`. Searches the root folder or a chosen folder. |
| `skaut-drive-documents/recent` | `Recent_Block` | Files changed in the last `days` (1–365) in a folder and its subfolders, at most `count` (1–50). |
| `skaut-drive-documents/content` | `Content_Block` | A Google Doc or Sheet rendered as HTML (`Drive::content()`), optionally one sheet, header row, colours, max height. Other files fall back to an embedded preview. |

The folder, search and recent blocks share the list rendering: `List_Options` (display attributes) and `File_List` (items, preview data, folder links, download buttons). The frontend scripts share `src/ts/frontend/api.ts` (request with the signed base) and `preview.ts`.

## Administration: recently changed documents (`Sgdd\Admin\Dashboard`)

For users with `edit_posts` when the plugin is connected: a dashboard widget (8 documents from the last 30 days, with a link to the page) and the page *Dashboard → Changed documents* (`index.php?page=sgdd_recent&days=7|30|90|365`, a table of up to 50 documents). Both use `Drive_Search::recent()` on the root folder and link to Google Drive.

The editor UI (`src/blocks/*/index.tsx`) uses `ServerSideRender` for previews, `FileBrowser` (modal file/folder picker over `/browse`) and `SharingPanel` (over `/sharing`).
