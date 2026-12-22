=== Relevanssi - A Better Search ===
Contributors: msaari
Donate link: https://www.relevanssi.com/buy-premium/
Tags: search, relevance, better search, product search, woocommerce search
Requires at least: 4.9
Tested up to: 7.2
Requires PHP: 7.1
Stable tag: 4.28.12
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Relevanssi replaces the default search with a partial-match search that sorts results by relevance. It also indexes comments and shortcode content.

== Description ==

Relevanssi replaces the standard WordPress search with a better search engine, with lots of features and configurable options. You'll get better results, better presentation of results - your users will thank you.

This is the free version of Relevanssi. There's also Relevanssi Premium, which has added features. For more information about Premium, see [Relevanssi.com](https://www.relevanssi.com/).

Do note that using Relevanssi may require large amounts (hundreds of megabytes) of database space (for a reasonable estimate, multiply the size of your `wp_posts` database table by three). If your hosting setup has a limited amount of space for database tables, using Relevanssi may cause problems. In those cases use of Relevanssi cannot be recommended.

= Key features =
* Search results sorted in the order of relevance, not by date.
* Fuzzy matching: match partial words, if complete words don't match.
* Find documents matching either just one search term (OR query) or require all words to appear (AND query).
* Search for phrases with quotes, for example "search phrase".
* Create custom excerpts that show where the hit was made, with the search terms highlighted.
* Highlight search terms in the documents when user clicks through search results.
* Search comments, tags, categories and custom fields.
* Multisite friendly.
* bbPress support.
* Gutenberg friendly.

= Advanced features =
* Adjust the weighting for titles, tags and comments.
* Log queries, show most popular queries and recent queries with no hits.
* Restrict searches to categories and tags using a hidden variable or plugin settings.
* Index custom post types and custom taxonomies.
* Index the contents of shortcodes.
* Google-style "Did you mean?" suggestions based on successful user searches.
* Support for [WPML multi-language plugin](http://wpml.org/) and [Polylang](https://wordpress.org/plugins/polylang/).
* Support for [s2member membership plugin](http://www.s2member.com/), [Members](https://wordpress.org/plugins/members/), [Groups](https://wordpress.org/plugins/groups/), [Simple Membership](https://wordpress.org/plugins/simple-membership/) and other membership plugins.
* Advanced filtering to help hacking the search results the way you want.
* Search result throttling to improve performance on large databases.
* Disable indexing of post content and post titles with a simple filter hook.

= Premium features (only in Relevanssi Premium) =
* Indexing attachment content (PDF, Office, Open Office).
* Improved spelling correction in "Did you mean?" suggestions.
* Searching across multiple sites in the same multisite installation.
* Search and index user profiles.
* Search and index taxonomy term pages (categories, tags, custom taxonomies).
* Search and index arbitrary columns in wp_posts MySQL table.
* Assign weights to any post types and taxonomies.
* Assign extra weight to new posts.
* Let the user choose between AND and OR searches, use + and - operator (AND and NOT).
* Export and import settings.
* [WP CLI commands](https://www.relevanssi.com/user-manual/wp-cli/).
* [Related posts](https://www.relevanssi.com/knowledge-base/related-posts/).
* [Redirects for searches](https://www.relevanssi.com/user-manual/redirects/).

== Screenshots ==

1. Overview page
2. Indexing settings
3. Searching settings
4. Logging settings
5. Excerpts and highlights
6. Synonym settings
7. Stopword settings

== Installation ==

1. Install the plugin from the WordPress plugin screen.
1. Activate the plugin.
1. Go to the plugin settings page and build the index following the instructions there.
1. That's it!

Relevanssi uses the standard search form and doesn't usually need any changes in the search results template.

If the search does not bring any results, your theme probably has a query_posts() call in the search results template. That throws Relevanssi off. For more information, see [The most important Relevanssi debugging trick](https://www.relevanssi.com/knowledge-base/query_posts/).

= Uninstalling =
To uninstall the plugin remove the plugin using the normal WordPress plugin management tools (from the Plugins page, first Deactivate, then Delete). If you remove the plugin files manually, the database tables and options will remain.

== Frequently Asked Questions ==

= Knowledge Base =
You can find solutions and answers at the [Relevanssi Knowledge Base](https://www.relevanssi.com/category/knowledge-base/).

= Contextual help =
Answers to many common problems can be found from the contextual menu. Just click "Help" in the top right corner of your WordPress admin dashboard on the Relevanssi settings page.

= Relevanssi doesn't work =
If you the results don't change after installing and activating Relevanssi, the most likely reason is that you have a call to `query_posts()` on your search results template. This confuses Relevanssi. Try removing the `query_posts()` call and see what happens.

= Searching for words with ampersands or hyphens doesn't work =
Please read [Words with punctuation can't be found](https://www.relevanssi.com/knowledge-base/words-ampersands-cant-found/). This is a Relevanssi feature, but you can fix it from Relevanssi indexing settings.

= Where are the user search logs? =
See the top of the admin menu. There's 'User searches'.

= Displaying the relevance score =
Relevanssi stores the relevance score it uses to sort results in the $post variable. Just add something like

`echo $post->relevance_score`

to your search results template inside a PHP code block to display the relevance score.

= Did you mean? suggestions =
Relevanssi offers Google-style "Did you mean?" suggestions. See ["Did you mean" suggestions](https://www.relevanssi.com/knowledge-base/did-you-mean-suggestions/) in the Knowledge Base for more details.

= What is tf * idf weighing? =

It's the basic weighing scheme used in information retrieval. Tf stands for *term frequency* while idf is *inverted document frequency*. Term frequency is simply the number of times the term appears in a document, while document frequency is the number of documents in the database where the term appears.

Thus, the weight of the word for a document increases the more often it appears in the document and the less often it appears in other documents.

= What are stop words? =

Each document database is full of useless words. All the little words that appear in just about every document are completely useless for information retrieval purposes. Basically, their inverted document frequency is really low, so they never have much power in matching. Also, removing those words helps to make the index smaller and searching faster.

== Thanks ==
* Cristian Damm for tag indexing, comment indexing, post/page exclusion and general helpfulness.
* Marcus Dalgren for UTF-8 fixing.
* Warren Tape for 2.5.5 fixes.
* Mohib Ebrahim for relentless bug hunting.
* John Calahan for extensive 4.0 beta testing.

== Changelog ==
= 4.28.12 =
* Security: A workaround for WordPress vulnerability related to shortcodes in search forms.

= 4.28.11 =
* Security: Relevanssi now has tighter controls for membership plugins; in some cases private posts or drafts could show up in the search results with some membership plugins.
* Security: Block unauthorized access to indexed custom field names.
* New feature: New filter hook `relevanssi_extract_words_content` filters the post content just before it's split into words when creating the word-based excerpts.
* New feature: New filter hook `relevanssi_count_matches_word_letters` controls which accented letters are considered included in words when counting word matches in excerpts.
* Minor fix: Many phrases in one search query no longer causes an out of memory error. Phrase highlighting also works better now, and only highlights the phrase words when they appear as a phrase.
* Minor fix: Word-based excerpts now try to keep the search term matches more in the middle of the excerpt.
* Minor fix: Excerpt generation now prioritizes excerpts that match more different words in the search query.
* Changed behavior: The `relevanssi_excerpt` hook has a third parameter, an array containing more information about the excerpt.

= 4.28.10 =
* Security: Even more effective block against meta query blind oracle attacks.
* Security: Block stored cross-site scripting attack through post tags and `relevanssi_the_tags()`.

= 4.28.9 =
* Security: Even more effective block against meta query blind oracle attacks.
* New feature: New filter hook `relevanssi_allow_meta_queries_in_admin_search` controls whether authors and contributors can use meta queries in the admin search. By default it is not allowed.
* Minor fix: Big reduction in the number of database queries made when searching.

= 4.28.8 =
* Fixes fatal errors from specific meta_queries.

= 4.28.7 =
* Security: Admin search gave users access to draft posts from other users.
* Security: More effective block against meta query REGEXP blind oracle attack.
* New feature: New filter hook `relevanssi_query_arg_allowlist` controls the query arguments allowed in the admin search.

= 4.28.6 =
* Security: Highlighting in comment text has been removed to prevent a XSS vulnerability.
* Minor fix: Better handling of one-letter search terms in Did you mean? suggestions.

= 4.28.5 =
* Security: Fixes an object injection vulnerability that happened in adding stopwords with Polylang.
* New feature: New filter hook `relevanssi_term_balance_power` lets you add a penalty for uneven search term distribution in documents.
* Minor fix: Search results breakdowns now calculate term counts correctly.

= 4.28.4 =
* Security: Fixes a XSS vulnerability based on indexing comments and showing comment content in excerpts.
* New feature: A Did You Mean? suggestion block.
* Minor fix: Indexing document count updates didn't work correctly.
* Minor fix: Fixes problems with WPML get_term filter state.
* Minor fix: No more complaints about missing post types in the index with just one post type selected.

= 4.28.3 =
* New feature: Relevanssi now provides a modal search form.
* New feature: More debugging information on the admin search page.
* Minor fix: The search results breakdown can now include categories again.
* Compatibility: The broken Document Library Pro compatibility features were removed.

= 4.28.2 =
* Security: Fix for a vulnerability in the debugging mode.

= 4.28.1 =
* Minor fix: Some setting values were not displayed correctly on the searching settings page.

= 4.28.0 =
* Completely new settings pages! All Relevanssi features are also consolidated under one sidebar menu item.
* Compatibility: Added built-in support for Document Library Pro above-documents search box.
* Compatibility: Added support for Slim SEO 'Hide from search results' feature.

== Upgrade notice ==
= 4.28.12 =
* Security: A workaround for WordPress vulnerability related to shortcodes in search forms.