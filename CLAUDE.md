# CLAUDE.md

Guidance for coding agents and developers working in this repository.

## Project

**Skaut Drive Documents** (slug `skaut-drive-documents`, version 2) is a WordPress plugin which shows files from Google Drive on a website using Gutenberg blocks: PDF, Microsoft Office and Google Docs, Sheets and Slides files, folders, and the content of Google Docs and Sheets rendered directly as HTML.

- PHP **8.3+**, WordPress **7.0+**, text domain `skaut-drive-documents`, global prefix `Sgdd` / `sgdd_`.
- The block editor UI is written in **TypeScript and React** and built with `@wordpress/scripts`.
- Version 2 is a rewrite of the closed *Google Drive Documents* plugin (`skaut-google-drive-documents`). The option names (`sgdd_*`) are kept, so the settings survive an upgrade; the version 1 block is not supported.
- It is released on GitHub only for now; WordPress.org deployment is switched off (see [docs/I18N-AND-RELEASE.md](docs/I18N-AND-RELEASE.md)).

More detail: [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md), [docs/TESTING.md](docs/TESTING.md), [docs/I18N-AND-RELEASE.md](docs/I18N-AND-RELEASE.md).

## Layout

| Path | Contents |
| --- | --- |
| `src/php/` | The plugin's PHP: `skaut-drive-documents.php` (entry, explicit `require_once` list), `uninstall.php`, `includes/` (classes: `admin/`, `blocks/`, `exceptions/`, `options/`, `rest/` and the Drive and HTML conversion classes) |
| `src/blocks/` | One directory per block (`document`, `folder`, `content`, `search`, `recent`) with `block.json`, `index.tsx` and editor CSS; `view.ts` files are the frontend scripts |
| `src/ts/` | Shared editor code (`editor/`: file picker, sharing panel, visibility and list controls, REST client), frontend code (`frontend/`: preview dialog, public REST client) and the settings page script (`admin/root-selection.ts`) |
| `src/css/style.css` | Frontend styles shared by all blocks (registered as the `sgdd-blocks` handle) |
| `src/txt/readme.txt` | The WordPress.org readme |
| `languages/` | `.pot` template and `.po` translations (Czech is bundled) |
| `scripts/` | `build-plugin.mjs` (assembles `dist/`), `i18n.mjs`, `i18n-init.mjs` |
| `tests/` | PHPUnit tests (`unit/`), `bootstrap.php`, `class-drive-fixtures.php`, `phpstan-bootstrap.php` |
| `dist/` | **Build output** – the installable plugin. Never edit, never commit (it is in `.gitignore`). |

## The `dist/` rule

`dist/` is a build artifact, and the PHP tools depend on it:

- `dist/vendor/` holds the runtime Composer dependencies **prefixed with `Sgdd\Vendor`** by PHP-Scoper, plus the plugin's own autoloader `dist/vendor/sgdd-autoload.php`.
- **PHPUnit loads the plugin from `dist/`**, not from `src/`.
- **PHPStan scans `dist/vendor`** to know the prefixed Google API classes.

So **run `npm run build` before `npm run test` or `npm run lint`**, and again after every change to `src/`, otherwise the tests run against stale code.

## Commands

```sh
composer install            # PHP dependencies and dev tools
npm ci                      # JS dependencies
npm run build               # clean, build the JS/CSS into dist/build, then dist/ (PHP, scoped vendor, translations)
npm run lint                # ESLint, Stylelint, tsc, phpcs, PHPStan, PHPMD
npm run test                # PHPUnit against dist/ (needs the WordPress test suite, see docs/TESTING.md)
npm run i18n:update         # update languages/*.pot and the Czech .po from the sources
npm run start               # rebuild the blocks on change (dist/build only)
```

Single tools: `npm run lint:php:phpcs`, `npm run lint:php:phpstan`, `npm run lint:php:phpmd`, `npm run lint:js`, `npm run lint:css`, `npm run lint:ts`, `vendor/bin/phpcbf` (auto-fix PHP style), `vendor/bin/phpunit --filter Folder_Block_Test`.

## Conventions and constraints

- Every PHP file starts with `declare( strict_types = 1 );`; use native type declarations everywhere.
- **phpcs** (`phpcs.xml`): WordPress Coding Standards, PHPCompatibilityWP for PHP 8.3+, selected Slevomat rules (sorted and used `use` statements, early exit, class structure, …). **Cognitive complexity of a function is at most 12** – split long functions instead of suppressing it.
- **PHPStan level 8** (`phpstan.neon`) and **PHPMD** (`phpmd.xml`, cyclomatic complexity 10, class complexity 50) must pass. Fix the cause rather than adding ignores or baselines.
- PHPUnit tests need a **`@covers`** annotation (`forceCoversAnnotation` is on).
- Third-party PHP classes are always referenced with the prefix, e.g. `use Sgdd\Vendor\Google\Service\Drive;` – **never `Google\…` or `GuzzleHttp\…` directly**, those classes don't exist in the built plugin.
- Public REST routes and the file proxy may only reach what a block rendered: sign it with **`Signature`** (path + visibility, or file ID) and verify it before `check_path()`; blocks for logged-in users also require `is_user_logged_in()`.
- Every file or folder ID coming from a block attribute or a request must be checked with **`Drive::check_path()`** before the plugin lists or exports it with its own Google access: the path must start at the root folder from the settings and each item must be a child of the previous one. This is what keeps editors from reaching files outside the root folder.
- Options of the Google connection (`Network::SHARED_OPTIONS`) can be network-wide in a multisite network: read and write them with `get_option()` / `update_option()` (filtered by `Network`), delete them with `Network::delete_option()`, and check `Network::can_edit_connection()` instead of `manage_options` where the connection or the root folder is changed.
- New PHP files must be added to the `require_once` list in `src/php/skaut-drive-documents.php`.
- All output is escaped (`esc_html`, `esc_attr`, `esc_url`); HTML converted from Google goes through `Html_Cleaner::kses()`.
- User-facing strings use the `skaut-drive-documents` text domain; after adding or changing strings run `npm run i18n:update` and translate the new entries in `languages/skaut-drive-documents-cs_CZ.po`.
- JS/TS follows the `@wordpress/eslint-plugin` rules (Prettier formatting, no `console`); CSS follows `@wordpress/stylelint-config`.
