=== Voltora Academy for Divi ===
Contributors: divipowertools
Tags: lms, courses, education, divi, learning
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight LMS built exclusively for Divi 5. Free courses, lessons, quizzes, and a student portal that follows your Divi design.

== Description ==

Voltora Academy for Divi is a lightweight Learning Management System built exclusively for Divi 5.

Create unlimited free courses, lessons, and quizzes, track student progress, and give learners a simple portal -- without WooCommerce or an external LMS account. SafeColor follows your Divi global colors and typography so the learning UI stays on-brand.

If you already use Divi 5, setup stays familiar: admin for curriculum; front end for catalog, course hub, lessons, and quizzes.

Demo: https://voltora-academy-lite.divi-power.com/

= Core Features =

* Unlimited courses, lessons, and quizzes
* Distraction-focused lesson view (video and PDF-friendly layout)
* Interactive quizzes (true/false, single choice, multiple choice, fill-in-the-blank) with auto-grading
* Course Hub with progress tracking
* Course catalog with category filter and title sort
* Native student registration
* Student portal
* Teacher-capable course and student management
* SafeColor integration with Divi colors and fonts
* Accessibility-minded UI. Full WCAG conformance depends on your content and theme.
* Custom tables, repository-style data access, and caching

= Why Voltora Academy for Divi? =

* Built for Divi 5 rather than retrofitted onto classic Divi
* Free courses, lessons, quizzes, and progress with no paid requirement
* Students register and enroll on your site
* Capability checks, on-site data, and uninstall cleanup of plugin tables
* Suited to free training, lead magnets, and internal academies

== Installation ==

1. Go to Plugins → Add New.
2. Search for Voltora Academy for Divi, or upload the .zip.
3. Install and activate.
4. Open the Voltora Academy menu to create your first course.

When Divi 5 is active, the plugin creates the Welcome, Courses, Register and My Account pages (at activation, or on the first admin page load after Divi 5 is turned on). Confirm they are published.

== Development ==

The Visual Builder scripts in includes/modules/dp-lms-course-catalog/visual-builder/build/ and includes/modules/dp-lms-welcome/visual-builder/build/ are webpack builds.

The uncompiled source for those scripts is included in this plugin:

* includes/modules/dp-lms-course-catalog/visual-builder/src/index.jsx
* includes/modules/dp-lms-welcome/visual-builder/src/index.jsx

Those files are the React module entry points. The src/index.jsx files are the uncompiled source; webpack config is used locally to regenerate build/.

== Frequently Asked Questions ==

= Does this require Divi 5? =

Yes. It is built for Divi 5.0+ only. You can activate it without Divi 5 (for example, on a Divi 4 site) without errors and use the admin dashboard to set up courses, but pages aren't created and the Divi modules don't load until Divi 5 is active. Administrators see a dismissible "requires Divi 5" notice until then. Once Divi 5 is active, the Welcome, Courses, Register and My Account pages are created on the next admin page load.

= Does it work with any Divi 5 site? =

SafeColor reads the active Divi's primary/accent colors and global fonts and applies them to the LMS UI. Change those globals and the LMS follows.

= Do I need WooCommerce? =

No. Free courses use built-in registration and enrollment.

If WooCommerce is already active, enrolled students can still use the normal account area; the learning portal is added alongside it. They do not need a second account.

= Can I offer only free courses? =

Yes. Unlimited free courses, lessons, and quizzes are included.

= Is there a paid version? =

Yes. An optional paid edition from the author adds extras such as certificates and paid-course checkout. It is not required. Everything listed on this page works in the free plugin.

= What happens when I delete the plugin? =

Delete (not just Deactivate) runs uninstall and removes this plugin's custom database tables. Deactivate leaves data in place.

If another Voltora Academy edition is installed, Delete keeps the shared courses, students, grades, roles and pages, so nothing is lost when you switch editions.

= Can two Voltora Academy plugins be active at the same time? =

No. Whichever copy WordPress loads later stays off and shows an administrator notice instead of a fatal error. The check does not depend on plugin names, so it also catches a renamed or duplicate copy. To switch editions, deactivate this plugin first. Your courses, students and grades are kept, and nothing is removed. Update this plugin to 1.0.3 or later before you delete it.

== Screenshots ==

1. Course catalog -- grid with category filter and title sort.
2. Course Hub -- progress ring, curriculum, resume path.
3. Lesson view -- focused reading layout and mark complete.
4. Quiz view -- questions and submit flow.
5. Student portal -- enrolled courses and progress.
6. Admin dashboard -- courses, curriculum, and enrollment.

== Changelog ==

= 1.0.4 =
* Security: editing or reordering modules and questions now checks that the user is allowed to manage the course that owns them. Reordering also confirms that every module belongs to that same course before anything is saved.
* Security: quiz grading and lesson progress now use the lesson being viewed. A quiz submission that names a different quiz, or a progress update for an item that is not part of that course, is rejected.
* Security: a few request values that were read without cleaning are now cleaned before use.
= 1.0.3 =
* Safer side-by-side installs: if another Voltora Academy edition is already active, whichever copy loads later stays off and shows an administrator notice instead of a fatal error. The check uses no plugin names.
* Deleting this plugin while another Voltora Academy edition is installed now keeps the shared courses, students, grades, roles and pages. With no other Voltora Academy edition installed, deleting still removes this plugin's data as before.
* Missing Voltora database tables are now recreated automatically on the next admin page load.

= 1.0.2 =
* Divi 4 compatibility: the plugin now activates without errors when Divi 4 is the active theme, or when Divi isn't installed. Its admin features work, but pages aren't created and the Divi modules don't load until Divi 5 is active, and administrators see a dismissible "requires Divi 5" notice. Divi 5 behavior is unchanged.
* Pages: Welcome, Courses, Register and My Account are created only when Divi 5 is active (at activation, or on the first admin page load after Divi 5 is turned on). Activation no longer deletes any page. Page setup finishes only when all four pages exist and retries on the next admin visit if a page could not be created.
* If a site already has its own Welcome or Courses page without the Voltora module, or an unpublished page using a Voltora page URL, it is kept and administrators see a dismissible notice to add the module, publish it, or change its URL.
* Fixed: course pages (/courses/<course>/) showed "no results found" after activation until Permalinks were re-saved. Voltora now refreshes its links on the next page load after activation, and once after each update, which also repairs sites already affected.
* Visual Builder: the Voltora modules now show their own icon, and the module placeholder styles load from the module stylesheet instead of inline styles.

= 1.0.1 =
* Requires Divi 5 (theme or Divi Builder plugin); shows a notice instead of loading on Divi 4.
* Fixed: quiz questions saved without answer options.
* Improved: proper error codes and safer admin checks.
* Removed unused files.

= 1.0.0 =
* Initial public release
* Courses, lessons, quizzes, progress, catalog, and portal
* Native registration and free enrollment
* Divi 5-oriented UI and SafeColor integration
* Accessibility-minded interface
* Repository and service architecture

== Upgrade Notice ==

= 1.0.4 =
Security update: curriculum editing and reordering now check course ownership, quiz grading and progress are tied to the lesson being viewed, and request values are cleaned before use.
= 1.0.3 =
Safer editions: no fatal error if another Voltora Academy edition is active (the copy that loads later stays off with a notice), and deleting this plugin keeps your data when another Voltora Academy edition is installed. Missing database tables are now recreated automatically.

= 1.0.2 =
Divi 4-safe activation: the plugin now activates without errors on Divi 4 or without Divi; pages and Divi modules wait for Divi 5. Also fixes course links that needed a Permalinks re-save.

= 1.0.1 =
Requires Divi 5. Fixes quiz questions saved without answer options.

= 1.0.0 =
Initial public release.