<?php
/**
 * Main plugin file
 *
 * @package skaut-drive-documents
 */

/*
Plugin Name:       Skaut Drive Documents
Plugin URI:        https://github.com/skaut/skaut-google-drive-documents
Description:       Display PDF, Microsoft Office and Google Docs, Sheets and Slides files from Google Drive on your website using blocks.
Version:           2.1.0
Requires at least: 7.0
Requires PHP:      8.3
Author:            Junák - český skaut
Author URI:        https://github.com/skaut
License:           MIT
License URI:       https://github.com/skaut/skaut-google-drive-documents/blob/master/LICENSE
Text Domain:       skaut-drive-documents
Domain Path:       /languages

MIT License

Copyright (c) Junák – český skaut, z. s.

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
*/

declare( strict_types = 1 );

namespace Sgdd;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SGDD_VERSION', '2.1.0' );
define( 'SGDD_FILE', __FILE__ );
define( 'SGDD_DIR', __DIR__ );

require_once __DIR__ . '/vendor/sgdd-autoload.php';

require_once __DIR__ . '/includes/exceptions/class-sgdd-exception.php';
require_once __DIR__ . '/includes/exceptions/class-not-authorized-exception.php';
require_once __DIR__ . '/includes/exceptions/class-not-found-exception.php';
require_once __DIR__ . '/includes/exceptions/class-outside-root-exception.php';
require_once __DIR__ . '/includes/exceptions/class-api-exception.php';

require_once __DIR__ . '/includes/options/class-option.php';
require_once __DIR__ . '/includes/options/class-text-option.php';
require_once __DIR__ . '/includes/options/class-integer-option.php';
require_once __DIR__ . '/includes/options/class-select-option.php';
require_once __DIR__ . '/includes/options/class-readonly-option.php';
require_once __DIR__ . '/includes/options/class-root-path-option.php';
require_once __DIR__ . '/includes/class-options.php';
require_once __DIR__ . '/includes/class-network.php';

require_once __DIR__ . '/includes/class-google-client.php';
require_once __DIR__ . '/includes/class-drive-file.php';
require_once __DIR__ . '/includes/class-css-style.php';
require_once __DIR__ . '/includes/class-html-cleaner.php';
require_once __DIR__ . '/includes/class-document-content.php';
require_once __DIR__ . '/includes/class-spreadsheet-content.php';
require_once __DIR__ . '/includes/class-drive.php';
require_once __DIR__ . '/includes/class-drive-search.php';
require_once __DIR__ . '/includes/class-signature.php';
require_once __DIR__ . '/includes/class-file-proxy.php';

require_once __DIR__ . '/includes/admin/class-oauth.php';
require_once __DIR__ . '/includes/admin/class-basic-settings-page.php';
require_once __DIR__ . '/includes/admin/class-advanced-settings-page.php';
require_once __DIR__ . '/includes/admin/class-admin.php';
require_once __DIR__ . '/includes/admin/class-dashboard.php';
require_once __DIR__ . '/includes/admin/class-network-settings-page.php';

require_once __DIR__ . '/includes/rest/class-rest-controller.php';
require_once __DIR__ . '/includes/rest/class-public-rest-controller.php';

require_once __DIR__ . '/includes/blocks/class-markup.php';
require_once __DIR__ . '/includes/blocks/class-access.php';
require_once __DIR__ . '/includes/blocks/class-links.php';
require_once __DIR__ . '/includes/blocks/class-list-options.php';
require_once __DIR__ . '/includes/blocks/class-file-list.php';
require_once __DIR__ . '/includes/blocks/class-document-block.php';
require_once __DIR__ . '/includes/blocks/class-folder-block.php';
require_once __DIR__ . '/includes/blocks/class-content-block.php';
require_once __DIR__ . '/includes/blocks/class-search-block.php';
require_once __DIR__ . '/includes/blocks/class-recent-block.php';
require_once __DIR__ . '/includes/blocks/class-blocks.php';

require_once __DIR__ . '/includes/class-plugin.php';

Plugin::init();
