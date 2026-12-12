=== OGD Posts ===
Contributors: ogrodutit
Tags: frontend posting, frontend editor, user submitted posts, write from frontend
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Let members write and publish WordPress posts from the frontend — beautifully, and without ever seeing wp-admin.

== Description ==

OGD Posts is a very lightweight frontend post-writing plugin. If your site has writers, contributors or community members who add posts, they no longer need the WordPress dashboard at all.

Add the shortcode `[ogd-posts]` to any page and logged-in members whose role allows adding posts get a clean, modern writing form:

* Post title and a rich text editor
* Featured image upload with instant preview
* Category picker, create a new category from the form, and tags
* Optional excerpt field
* Publish, Submit for Review, or Save Draft — the buttons follow each user's real WordPress capabilities
* Contributors automatically submit for review; authors can publish directly (or make everyone wait for review — your choice in settings)

Add `[ogd_posts_my_posts]` and each writer sees their own posts with clear status badges: Published, Pending Review, Draft, Scheduled.

Everything is capability-based and nonce-protected, posts are created as normal WordPress posts, and the plugin loads its small CSS and JS only on pages that use the shortcodes.

== Installation ==

1. Upload the `ogd-posts` folder to `/wp-content/plugins/`, or upload the zip from Plugins → Add New.
2. Activate OGD Posts.
3. Create a page, add `[ogd-posts]` (and optionally `[ogd_posts_my_posts]`), and share that page with your writers.
4. Adjust who can post, which fields show, and the messages under OGD Posts in the admin menu.

== Frequently Asked Questions ==

= Do writers need wp-admin access? =
No. That is the point of the plugin. Writers only ever use your frontend page.

= Can I force every post to be reviewed first? =
Yes. Turn on "Review first" in OGD Posts settings and even authors' posts will wait as Pending Review.

= Does it work with custom post types? =
Version 1 focuses on regular WordPress posts, to stay as light as possible.

== Changelog ==

= 1.1.2 =
* Added: copyright line in the plugin header.

= 1.1.1 =
* Save feedback fixed: the settings page now shows the "Settings saved." notice, post submissions show a specific message for each failure (security check, permission, missing title, save failed), and a failed featured-image upload or new-category creation is now reported instead of staying silent.

= 1.1.0 =
* Writers can create a new category from the frontend form — it is added to the picker and selected at once. If the name is typed but Add is not clicked, the category is still created when the post is submitted.

= 1.0.0 =
* First release: frontend writing form, featured image, categories, tags, excerpt, capability-based publishing, review mode, my-posts list, editable messages.
