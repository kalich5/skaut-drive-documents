# Skaut Drive Documents

A WordPress plugin for showing PDF, Microsoft Office and Google Docs, Sheets and Slides files from Google Drive on a website, using blocks.

Version 2 is a rewrite of the *Google Drive Documents* plugin (`skaut-google-drive-documents`). The connection to Google Drive and the settings are based on [Image and video gallery from Google Drive](https://github.com/skaut/skaut-google-drive-gallery). Because the original slug is closed on WordPress.org, the plugin uses the slug `skaut-drive-documents`. For now, it is released on GitHub only: pushing a tag creates a GitHub release with the plugin zip. The settings of version 1 are kept after the upgrade; the version 1 block is not supported.

## Features

- **Drive document block** – an embedded preview, an embedded editor (for people with edit access in Google) or a link card, with Open, Download and Edit in Google buttons.
- **Drive document content block** – a Google Docs document or a Google Sheets spreadsheet shown directly in the page as clean HTML in the style of the website, read-only, loaded through the Drive API and cached.
- **Drive folder block** – a list or a grid of the files in a folder with dates, sizes, download buttons and a preview dialog. Subfolders open right on the page, with breadcrumbs.
- **Drive search block** – a search field finding documents by name and content in a folder and its subfolders.
- **Recently changed documents block** – the newest changes in a folder and its subfolders.
- **Dashboard widget and page** – the recently changed documents in the administration, with links to Google Drive.
- **Only for logged-in users** – any block can be limited to logged-in users; their files are then sent through the website, so they don't need to be shared in Google Drive.
- Sharing files with anyone with the link from the block editor.
- My Drive and Shared drives, restricted to one root folder.
- Caching of folder content.

## Multisite

When the plugin is network-activated, a super admin chooses in *Network Admin → Settings → Google Drive documents* whether **each site connects on its own** (its own Google connection, root folder and cache; the OAuth redirect URI is per site, so each one must be added to the Google OAuth client) or **all sites share one connection** set by a super admin on the main site, which the other sites just use (e.g. an organization's website with sub-sites of its units). The block defaults and the cache lifetime stay per site. Blocks for logged-in users require membership in the site (or super admin), signatures include the site ID, and uninstalling cleans up every site.

## Building the plugin on GitHub

On the **Actions** tab, choose **CI** → **Run workflow** on the default branch. When the run finishes, the plugin ZIP (`skaut-drive-documents.<version>`) can be downloaded from the run's artifacts and uploaded in WordPress (Plugins → Add New → Upload Plugin). It is kept for 30 days. Runs on other branches and on pushes don't create the ZIP, to save the storage of the repository.

## Translations

The Czech translation is bundled with the plugin in [`languages/`](languages). After changing texts in the code, update the template and the translation, fill in the new strings in `languages/skaut-drive-documents-cs_CZ.po` and rebuild:

```sh
npm run i18n:update
npm run build
```

Translations from WordPress.org take precedence over the bundled ones once the plugin is published there.

## Requirements

- WordPress 7.0+
- PHP 8.3+

## Development

```sh
composer install
npm ci
npm run build        # builds the plugin into dist/
npm run lint         # ESLint, Stylelint, TypeScript, phpcs, PHPStan, PHPMD
```

The PHP tests use the WordPress test suite and run against `dist/`:

```sh
./bin/install-wp-tests.sh wordpress_test root '' 127.0.0.1 latest
npm run build
npm run test
```

Runtime PHP dependencies are prefixed with `Sgdd\Vendor` by [PHP-Scoper](https://github.com/humbug/php-scoper) during the build, so they can't clash with other plugins.

## Documentation

See the documentation in [English](https://napoveda.skaut.cz/dobryweb/en-skaut-google-drive-documents) or [Czech](https://napoveda.skaut.cz/dobryweb/cs-skaut-google-drive-documents).
