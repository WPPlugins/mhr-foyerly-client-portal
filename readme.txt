=== Mhr Foyerly - Client Portal ===
Contributors: mdhadid
Tags: client portal, project management, file sharing, messaging, tasks
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A private, branded client portal for freelancers and agencies: projects, milestones, files, messages and tasks in one clean place.

== Description ==

Mhr Foyerly - Client Portal gives every client a private place to follow their project, download files, chat with you and complete tasks. You manage everything from one modern dashboard inside WordPress. No external service, no monthly fee, no account to create.

**[Live preview](https://mhrtheme.luknoxdevelopers.com/foyerly/)** - try the team dashboard and the client portal in your browser, no sign-up needed.

= What you get =

* Clients with their own private sign-in. You create them, they cannot register themselves.
* Projects with milestones and automatic progress
* Private file storage: upload and download, stored outside the public media library
* Per-project messages with a simple chat view
* Tasks you can assign to your team or to the client
* Activity timeline for every project
* Your brand: name, logo and accent colour on the sign-in screen and portal
* Shortcode `[foyerly_portal]` and a Portal block
* Clients are kept out of wp-admin and the toolbar is hidden
* Translation ready, privacy export and erase tools included

= Pro version =

The Pro version adds the features agencies ask for most:

* Invoices with status tracking and an optional payment link
* File approvals: ask the client to approve, they approve or request changes
* Client onboarding questions
* Email notifications to clients and your team

[Get the Pro version](https://templatemonster.com/wordpress-plugins/586260.html) or [try the live preview](https://mhrtheme.luknoxdevelopers.com/foyerly/) first. Your projects, clients and settings are kept when you switch to the Pro version.

= Privacy =

This plugin does not contact any external service by default. If you turn on "Show profile pictures" in Mhr Foyerly > Settings, a hash of each person's email address is sent to the WordPress avatar service (Gravatar by default) to load their picture. This is off by default. Uploaded files are stored in a private folder and are only served to people who may access that project.

The plugin shows a dismissible card with a link to the Pro version on the team dashboard. It is only a link; nothing is loaded from another site. Two dismissible notices (Pro version and review request) appear on the WordPress Dashboard for site managers. Choosing "Don't show again" stores a browser cookie for one year so the notice stays hidden; no personal data is stored.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/` or install it from the Plugins screen, then activate it.
2. A "Client Portal" page is created automatically.
3. Open Mhr Foyerly > Clients to add a client, then Mhr Foyerly > Projects to start a project.
4. Send your client the portal address. They sign in and see only their own projects.

To move to the Pro version, deactivate this plugin and activate the Pro plugin. Both use the same data.

== Frequently Asked Questions ==

= Can clients register themselves? =

No. You add each client, so only people you invite can see anything.

= Where are uploaded files stored? =

In a private folder inside your uploads directory. They are not added to the media library and are only served after a permission check.

= Can I use the portal on any page? =

Yes. Add the `[foyerly_portal]` shortcode or the Portal block to any page.

= What happens to my data if I upgrade to the Pro version? =

Nothing is lost. This plugin and the Pro version use the same projects, clients and settings. Deactivate this plugin, then activate the Pro plugin.

= What happens to my data if I delete the plugin? =

Nothing, unless you turned on "Delete all Mhr Foyerly data when the plugin is deleted" in Mhr Foyerly > Settings.

== Screenshots ==

1. Team dashboard
2. Project workspace with milestones
3. Files
4. Messages
5. Client portal home

== Changelog ==

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.0 =
First release.
