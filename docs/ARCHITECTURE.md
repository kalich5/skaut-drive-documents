# Architecture

## Bootstrapping

`skaut-drive-documents.php` defines `SGDD_VERSION`, `SGDD_FILE` and `SGDD_DIR`, loads `vendor/sgdd-autoload.php` and every plugin class explicitly, and calls `Plugin::init()`, which registers the hooks:

| Hook | Handler |
| --- | --- |
| activation | `Plugin::activate()` – checks the PHP extensions |
| `init` (0) | `Plugin::load_textdomain()` – the bundled translations |
| `init` (1) | `Options::init()` – creates the option objects |
| `init` | `Blocks::register()` – the blocks |
| `rest_api_init` | `Rest_Controller::register_routes()` |
| `admin_*` | `Admin::init()` – menu, settings pages, OAuth actions, notices |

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

The names are the same as in version 1, so an upgraded site stays connected.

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

Results are cached in **transients** named `sgdd_{generation}_{key}`, e.g. `sgdd_3_list_<md5>`, `sgdd_3_parents_<md5>` or `sgdd_3_content_v2_<md5>`. The lifetime is `sgdd_cache_minutes`. Instead of deleting transients one by one, **`Drive::clear_cache()` increments `sgdd_cache_generation`**, which makes every old key unreachable; old transients expire on their own. The cache is cleared after sharing, granting or revoking access, and by the *Clear the cache now* button.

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

## Blocks

`Blocks::register()` registers each block from `dist/build/<block>/block.json` (`apiVersion` 3) with a PHP `render_callback` (all blocks are dynamic, `save` returns `null`). It sets up the script translations and passes the plugin settings to the editor as `window.sgddEditor`. The frontend CSS is shared through the `sgdd-blocks` style handle.

| Block | PHP renderer | Notes |
| --- | --- | --- |
| `skaut-drive-documents/document` | `Document_Block` | One file as an embedded preview, embedded Google editor (`mode: edit`) or link card, with Open/Download/Edit buttons. Rendered from the attributes only, without any Drive request. |
| `skaut-drive-documents/folder` | `Folder_Block` | Files of a folder as a list or grid. `check_path()` + `list_folder()`. `view.ts` opens previews in a `<dialog>` and removes expired thumbnails; the editor does the same for thumbnails in its preview. |
| `skaut-drive-documents/content` | `Content_Block` | A Google Doc or Sheet rendered as HTML (`Drive::content()`), optionally one sheet, header row, colours, max height. Other files fall back to an embedded preview. |
| `skaut-google-drive-documents/block` | `Legacy_Block` | The version 1 block, hidden from the inserter. It maps the old attributes to the document or folder renderer. Its `idsPath` starts below the root folder; `Legacy_Block::path()` (and `legacyPath()` in the editor) also strips a leading part up to the current root folder. The editor offers a conversion to the new blocks. |

The editor UI (`src/blocks/*/index.tsx`) uses `ServerSideRender` for previews, `FileBrowser` (modal file/folder picker over `/browse`) and `SharingPanel` (over `/sharing`).
