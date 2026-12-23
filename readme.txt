=== Mindsp PDF Blog ===
Contributors: mindsp
Tags: pdf, journal, blog, magazine, pdf viewer
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.6
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Publish individual PDFs with covers, bylines, summaries, category archives and a locally hosted reader.

== Description ==
Turn a public PDF into a journal entry. Choose a custom image, generate a first-page JPEG in your browser, or use a typographic cover. Browse by category in grid or list view. PDF.js loads on demand. The reader renders pages on canvas without placing the full text in the HTML. A direct link remains available for native PDF applications. Sharing links are off by default. If enabled, a click opens X or Facebook with the public article URL.

Each article has its own permalink, publication date and related reading. Use the built-in archive or place a selection on any page with a shortcode. This plugin works independently and requires no account or paid service.

= Homepage =
Place [mspdb_home] in a Shortcode block to show up to three recent PDF articles with covers, titles, short summaries and a link to the journal. The layout adapts to its container. No PDF is loaded here. Only published articles without passwords are eligible.

Set the heading, number of articles (1 to 4), category and optional library URL in PDF Blog > Settings. Use [mspdb_home limit="2" category="essays" heading="Selected reading"] to override these settings on one page. To pin articles in order, use [mspdb_home ids="32,18,71"]. The limit and category still apply. With no matching articles the section stays hidden.

For themes with a front page HTML area that cannot run shortcodes, enable the optional placeholder in Settings and paste the HTML shown there into the front page. This method requires JavaScript and the theme footer. Use only one method per placement. No theme files or pages are modified.

= Compatibility =
The former pdf_blog tag in posts and widgets is converted at render time only when another plugin has not registered that name. Use [mspdb_blog] in templates and page builders that invoke do_shortcode directly. No posts are rewritten.

= External services =
The reader and fonts run locally. Optional share links send the public article URL to the selected service only when opened. That service receives the visitor's browser request, including IP address. No account or API key is required by this plugin.
X: https://x.com/en/tos and https://x.com/en/privacy
Facebook: https://www.facebook.com/terms.php and https://www.facebook.com/privacy/policy/

== Installation ==
1. Install the plugin ZIP and activate on a single site.
2. Under PDF Blog add a PDF article and wait for the cover. Use same-origin local uploads.
3. See PDF Blog > Settings for the archive. Optionally add [mspdb_blog], [mspdb_blog category="psychology"] or [mspdb_blog layout="list" limit="12"] to a page.

== Frequently Asked Questions ==
= Does this protect files? =
No. All uploads may be public, even for private or scheduled posts. The optional virtual robots.txt instructions require pretty permalinks and are advisory. They target journal paths only. Noindex does not restrict downloads. Hiding the button does not secure a URL.

= What if a PDF cannot be rendered? =
Try an unencrypted PDF with embedded fonts in a current browser. Choose a custom cover and use the original link. Check same-origin hosting and script/worker policies.

= What is removed on uninstall? =
By default nothing. Optional removal deletes PDF posts and their taxonomies, keeping media.

== Third-party source code ==
Mozilla PDF.js 6.5.438 (Apache-2.0), https://github.com/mozilla/pdf.js/tree/v6.5.438
Upstream build instructions in README and gulpfile.mjs. Use the matching Node version, npm ci and npx gulp generic-legacy. For exact distribution files use npm pack pdfjs-dist@6.5.438. Copy legacy/build/pdf.mjs and pdf.worker.mjs as .js modules, strip source map comments, include cmaps, standard_fonts, non-WASM JS fallbacks from wasm and their notices. No production requests to npm. See vendor/pdfjs/LICENSE.txt and bundled resource licenses.

The CMaps are Adobe resources under the bundled BSD conditions. Foxit standard fonts use PDFium BSD terms. Liberation Sans is a separate font resource under GPLv2 with the accompanying Red Hat font exception. The JS decoder fallbacks include OpenJPEG and PDFium JBIG2. See their original notices and the PDF.js wrapper licenses in vendor/pdfjs. The external service links above are not loaded by the viewer.

== Changelog ==
= 1.0.6 =
* Add a responsive homepage selection with category, custom order, automatic recent articles and a journal link.
* Support an optional HTML placeholder on the front page.

= 1.0.5 =
* Register only the prefixed mspdb_blog shortcode. Remove the admin promotion and bundled translations from the directory release.
* Use WordPress translations and tighten validation while retaining existing content.

= 1.0.1 =
* Make social sharing optional and keep the reader controls clear of the TCD FAKE menu.
* Add information about the optional companion plugin.

= 1.0.0 =
* Initial free edition.
