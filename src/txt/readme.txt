=== Skaut Drive Documents ===
Contributors: skaut, kalich5, marekdedic
Tags: google drive, documents, pdf, embed, block
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 2.1.0
License: MIT
License URI: https://github.com/skaut/skaut-google-drive-documents/blob/master/LICENSE

Show PDF, Word, Excel, PowerPoint and Google Docs, Sheets and Slides files from Google Drive on your website using blocks.

== Description ==

*Skaut Drive Documents* connects your website to Google Drive. Choose a file or a folder in the block editor and the plugin shows it on your website. The files stay in Google Drive, where you can keep them up to date without touching the website.

= Blocks =

* **Drive document** – embeds one file: a PDF, a Word, Excel or PowerPoint document, a Google Docs document, a Google Sheets spreadsheet, a Google Slides presentation, a Google Form, an image or a video. It can be shown as an embedded preview, as an embedded editor for people with edit access, or just as a link. Buttons for opening, downloading and editing the file in Google can be turned on and off.
* **Drive document content** – shows a Google Docs document or a Google Sheets spreadsheet directly in the page as text and tables in the style of the website, read-only. The content is loaded through the Google Drive API, so the document doesn't need to be shared publicly, and it is updated after the cache expires. Ideal for price lists, schedules or ticket tables kept in Google Sheets.
* **Drive folder** – lists the files in a folder as a list or a grid of cards with the date and size. Clicking a file shows a preview on the page, clicking a subfolder opens it on the page with breadcrumbs. Visitors can download the files.
* **Drive search** – a search field which finds documents by their name and content in a folder and all its subfolders.
* **Recently changed documents** – the documents changed lately in a folder and its subfolders, newest first.

= Documents for members only =

Every block can be shown only to logged-in users. Visitors see a link to log in instead. The files of such blocks are sent through the website, so they don't have to be shared publicly in Google Drive and their links work only for logged-in users.

= Administration =

The dashboard shows a widget with the recently changed documents, and the page Dashboard → Changed documents lists all the changes of the last week, month, quarter or year.

= Features =

* Works with My Drive and Shared drives.
* The plugin only touches the root folder chosen in the settings and its subfolders.
* Files can be shared with anyone with the link right from the block editor.
* The content of folders is cached, so the website stays fast.
* Modern design that adapts to the colours of your theme, including dark themes.
* The settings of version 1 of the plugin (Google Drive Documents) are kept after an upgrade. The block of version 1 is no longer supported; replace it with the new blocks.

= Editing documents =

Google only lets people edit a document when they are signed in to a Google account which has edit access to it. The embedded editor and the “Edit in Google” button are meant for members of your organization who have been given access to the documents in Google Drive. Everybody else sees the document read-only.

= Requirements =

* WordPress 7.0 or newer
* PHP 8.3 or newer
* A Google Cloud project with the Google Drive API enabled

= GitHub =

[https://github.com/skaut/skaut-google-drive-documents](https://github.com/skaut/skaut-google-drive-documents)

== Installation ==

1. Install the plugin from the WordPress plugin directory or from [GitHub](https://github.com/skaut/skaut-google-drive-documents/releases).
2. Create a Google Cloud project, enable the Google Drive API and create an OAuth client ID. The settings page of the plugin shows the values to use.
3. Fill in the client ID and secret in the plugin settings and grant the plugin access to Google Drive.
4. Choose the root folder with the documents for the website.
5. Add the Drive document or Drive folder block to a page.

== Frequently Asked Questions ==

= Visitors can't see a document =

Google only shows documents which are shared with the visitor. Use the “Sharing” panel of the block to share the file with anyone with the link.

= Why does the plugin need full access to Google Drive? =

The access is needed for sharing files from the block editor. The plugin never changes anything outside of the root folder chosen in the settings.

= Does it work on WordPress multisite? =

Yes. When the plugin is activated for the whole network, a super admin chooses in Network Admin → Settings → Google Drive documents how the sites connect to Google Drive:

* **Each site connects on its own** – every site has its own connection, root folder and cache, set up by the administrator of the site. The redirect URI differs for every site, so add the URI shown in the settings of each site to the Google OAuth client, or create a client for each site.
* **All sites share one connection** – a super admin sets up the connection and the root folder once, on the main site. The other sites use them and can't change them, e.g. a website of an organization with sub-sites of its units. The other settings stay separate for each site. When switching to this mode, the connection of the main site becomes the shared one.

When the plugin is activated on single sites only, each of them has its own settings. Blocks for logged-in users are shown only to the users of the site (and super admins), not to users of other sites of the network. Uninstalling the plugin removes its data from all sites.

== Screenshots ==

== Changelog ==

= 2.1.0 =
* Subfolders in the Drive folder block open right on the page, with breadcrumbs.
* New Drive search block for finding documents by name and content.
* New Recently changed documents block.
* Dashboard widget and page with the recently changed documents.
* Blocks can be shown only to logged-in users; their files are sent through the website without being shared publicly.
* Multisite: the network administrator can choose whether all sites share one connection to Google Drive, or each site connects on its own.
* Multisite: blocks for logged-in users are only for the users of the site, links signed on one site don't work on another, uninstalling cleans up all sites.

= 2.0.0 =
* New Drive document content block showing Google Docs and Sheets directly in the page.
* The plugin is now called Skaut Drive Documents.
* New Drive document and Drive folder blocks with a modern design.
* Embedded preview of PDF, Microsoft Office and Google Docs, Sheets, Slides and Forms files.
* Embedded editor and “Edit in Google” button for people with edit access.
* Preview of the files of a folder in a dialog on the page, download buttons, dates and sizes.
* Sharing files with anyone with the link from the block editor.
* Caching of folder content.
* Czech translation included.
* Fixed: folders with more than 1000 items were not listed completely.
* Fixed: file names were not escaped.
* Requires WordPress 7.0 and PHP 8.3.

= 1.0.0 =
* bug fixes
* code cleanup
