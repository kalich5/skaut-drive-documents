# Testing

## PHPUnit setup

The tests are WordPress integration tests based on the WordPress PHPUnit test suite (`WP_UnitTestCase`).

- `phpunit.xml` uses `tests/bootstrap.php`, runs `tests/unit/` and measures coverage of **`dist/`** (without `dist/vendor` and `dist/uninstall.php`). `forceCoversAnnotation` is on, so every test class or method needs `@covers`.
- `tests/bootstrap.php` loads the Yoast PHPUnit polyfills and the test suite from `WP_TESTS_DIR` (default `/tmp/wordpress-tests-lib`). It then loads **`dist/skaut-drive-documents.php`** as a must-use plugin.

Because the plugin is loaded from `dist/`, **build first**:

```sh
composer install
npm ci
./bin/install-wp-tests.sh wordpress_test root '' 127.0.0.1 latest   # once; needs MySQL and svn
npm run build
npm run test                                                         # = vendor/bin/phpunit
vendor/bin/phpunit --filter Folder_Block_Test                        # one class
```

`bin/install-wp-tests.sh` downloads WordPress and the test suite for a version. A version like `7.0` is resolved to its newest point release and the `branches/7.0` test suite.

The CI (`.github/workflows/CI.yml`) builds once and passes `dist/` as an artifact to these jobs:
- the tests, on PHP 8.3 + WordPress 7.0 and on PHP 8.4 and 8.5 + the latest WordPress, against MySQL;
- lint;
- Plugin Check.

One test job runs as a multisite network (`WP_MULTISITE=1`); tests which need it skip otherwise (`is_multisite()`), e.g. `Network_Test` (shared and separate connections), the membership checks in `Visibility_Test` and `Uninstall_Test`. Locally: `WP_MULTISITE=1 vendor/bin/phpunit`.

## Testing without Google: `Drive_Fixtures`

The tests never call the Google API. `tests/class-drive-fixtures.php` (`Sgdd\Tests\Drive_Fixtures`) fills the plugin's own cache, so `Drive` finds the answers there:

| Method | What it prepares |
| --- | --- |
| `authorize()` | A fake OAuth token, so the plugin counts as connected, and a 60-minute cache |
| `folder( $id, $files )` | The content of a folder, for every ordering |
| `parents( $id, $parents )` | The parents of a file, used by `Drive::check_path()` |
| `my_drive( $id )` | The real ID behind the `root` alias of My Drive |
| `content( $id, $kind, $parts )` | The converted content of a Doc (`gdoc`) or Sheet (`gsheet`) |
| `file( $file )` | The metadata of one file, used by `Drive::get_file()` and the file proxy |
| `search( $folder, $text, $limit, $files )` | The results of `Drive_Search::search()` |
| `recent( $folder, $days, $limit, $files )` | The results of `Drive_Search::recent()` (the key uses the time rounded to the hour) |
| `files()` | Sample `Drive_File` objects (a folder, a PDF, a Google Doc) |

The transient names must match the ones in `Drive` (`sgdd_{generation}_{key}`). When you change a cache key in `Drive` (e.g. `content_v2_`), change it in `Drive_Fixtures` too.

A request that isn't in the cache would reach `Google_Client`. With the fake token, it fails with `Not_Authorized_Exception`: a block then renders nothing for visitors and an error for editors. Tests use this to check failures, e.g. `Rest_Controller_Test::test_not_authorized()`.

## Adding a test

1. Create `tests/unit/<Name>_Test.php` with a `final class <Name>_Test extends WP_UnitTestCase`, a file docblock with `@package skaut-drive-documents` and `@covers \Sgdd\…` on the class.
2. In `set_up()`, call `parent::set_up()` and prepare the data with `Drive_Fixtures`. Options can be set with `update_option()`; WordPress rolls the database back after each test.
3. Render blocks with `do_blocks( '<!-- wp:skaut-drive-documents/folder {…} /-->' )` and assert on the HTML. Call REST routes with `rest_get_server()->dispatch( new WP_REST_Request( … ) )`. Pure functions can be called directly, e.g. `Document_Content::from_document()`, with fixtures in the format Google exports.
4. Switch users with `wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) )` to test permissions and editor-only errors.
5. Run `npm run build && npm run test`. Also run `npm run lint`: phpcs, PHPStan and PHPMD check the tests too.
