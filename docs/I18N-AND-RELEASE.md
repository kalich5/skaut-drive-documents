# Translations and releases

## Translations

The text domain is `skaut-drive-documents`. The source files are in `languages/`:

- `skaut-drive-documents.pot` – the template, generated from the sources;
- `skaut-drive-documents-cs_CZ.po` – the bundled Czech translation.

The compiled files are created in `dist/languages/` by the build and are not committed.

### Extraction: `node scripts/i18n.mjs pot`

`pot()` collects the strings into the template:
- from `src/php/**/*.php` and `src/**/*.ts(x)`: calls of `__`, `_e`, `esc_html__`, `esc_html_e`, `esc_attr__`, `esc_attr_e` and `_n` (singular + plural, `msgid_plural`) with the text domain, with the `translators:` comments;
- from every `block.json`: the `title`, `description` and `keywords`, with the contexts WordPress uses for them (`block title`, `block description`, `block keyword`).

Only these functions are recognised. Don't use `_x`, `_nx` or a domain stored in a variable without extending the script.

### Updating a translation: `node scripts/i18n-init.mjs cs_CZ [new.json]`

`i18n-init.mjs` updates the `.po` from the template:
- strings that are already translated stay;
- strings that are no longer used are removed;
- the untranslated strings are listed.

An optional JSON file `{ "English": "Translation" }` fills in new strings.

`npm run i18n:update` runs both steps for Czech. Then translate the strings it lists in the `.po` file.

### Compilation: `node scripts/i18n.mjs compile`

`compile()` is run by `scripts/build-plugin.mjs` after the JS build. For each `.po` file, it writes:

- `dist/languages/skaut-drive-documents-<locale>.mo` – loaded by `Plugin::load_textdomain()` (`load_plugin_textdomain()` with `Domain Path: /languages`). This covers the PHP strings and the `block.json` fields.
- One **JSON file per built script**, named `skaut-drive-documents-<locale>-<md5>.json`. `<md5>` is the MD5 of the script path relative to the plugin, e.g. `build/document/index.js` or `build/admin/root-selection.js`. This is the name `wp_set_script_translations()` (see `Blocks::register()` and `Admin::enqueue()`) makes WordPress look for.

  The strings are found in the minified bundle by the text domain argument. Escapes and all quote types are decoded, so the file holds exactly the strings that script uses. Used strings without a translation are reported on stderr.

Translations from WordPress.org, if the plugin is published there, take precedence over the bundled ones.

## Releases

The version is in these places; update all of them:

| File | Field |
| --- | --- |
| `src/php/skaut-drive-documents.php` | `Version:` header and `define( 'SGDD_VERSION', … )` |
| `src/txt/readme.txt` | `Stable tag:` and a new `= x.y.z =` section in `== Changelog ==` |
| `package.json` (and `package-lock.json` via `npm install`) | `version` – also used in the name of the ZIP built by the CI |
| `src/blocks/document/block.json`, `folder/block.json`, `content/block.json` | `version` |
| `tests/phpstan-bootstrap.php` | `SGDD_VERSION` |

When raising the supported WordPress or PHP version, also update the `Requires at least` / `Tested up to` / `Requires PHP` headers in both the main PHP file and `readme.txt`, the test matrix in `.github/workflows/CI.yml`, `testVersion` in `phpcs.xml` and `config.platform.php` in `composer.json`.

### Building and publishing

- **On demand:** Actions → CI → *Run workflow* on the default branch uploads the artifact `skaut-drive-documents.<version>`. It is a ZIP with the plugin folder, which can be uploaded in WordPress, and is kept for 30 days. Only manual runs on the default branch create it, to save the repository's storage.
- **Release:** push a tag named after the version (e.g. `2.0.1`). `.github/workflows/release.yml` builds the plugin and creates a GitHub release. The release notes come from the matching changelog section of `readme.txt`, and the ZIP is attached.
- **WordPress.org:** the `wordpress-org` job of `release.yml` and `asset-update.yml` only run when the repository variable `WPORG_DEPLOY` is `true`. They also need the `SVN_USERNAME` and `SVN_PASSWORD` secrets. The SVN slug is `skaut-drive-documents`.
- `.wordpress-version-checker.json` points the WordPress version checker to `src/txt/readme.txt`. It opens an issue when a new WordPress version is released.
