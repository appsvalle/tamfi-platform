# Local WordPress demonstration

Requirements: a fresh local WordPress installation (PHP 8.0+, MySQL/MariaDB with InnoDB), WP-CLI and a local site URL such as `http://tamfi-demo.test`. Use a local installation tool of your choice. Do not restore a customer database to make this demo.

1. Configure `WP_ENVIRONMENT_TYPE` as `local` in your private `wp-config.php`. Keep that configuration outside this repository.
2. Copy `website/plugins/appsvalle-memberos` into `wp-content/plugins/`; copy the theme into `wp-content/themes/`; copy `website/mu-plugins/tamfi-member-care.php` directly into `wp-content/mu-plugins/`.
3. From the WordPress directory run `wp plugin activate appsvalle-memberos` and `wp theme activate appsvalle-tamfi-v2`.
4. Copy `demo/demo-safety.php` into the local site's `wp-content/mu-plugins/`. On a local environment this blocks outgoing WordPress mail and remote HTTP requests, and labels pages as a fictional demo.
5. Run `wp eval-file /path/to/this/repository/demo/seed-demo.php --user=YOUR_LOCAL_ADMIN_ID`. Replace the path and local administrator ID; no password belongs in Git.
6. Open the site and directory. There should be three fictional member records: two listed and one draft. Leader contact examples use `.invalid` email addresses and no real phone numbers. Re-running the seeder updates its own tagged examples only; it refuses any non-demo member records.
7. Open MemberOS → Safe bulk edit. Preview changes before applying. Use the isolated smoke tests in `docs/TESTING.md` to exercise rollback and undo.

Use a fresh, isolated environment. The seeder checks the environment, local hostname, administrator capability and record markers before it writes anything. It does not create accounts, payments or invitations. Demo settings and generic sample articles may be updated on repeated runs, so keep the installation disposable. Never install the demo-safety module on the live customer site.

No WordPress core files, database, real documents, photographs or production account are provided. The public source demo therefore does not reproduce the customer's private content or media library.

The demo-only presentation module labels the header, statistics and footer as fictional, hides the unbundled APK download button and keeps the fictional-data banner visible. The seeder links its navigation and calls to action to the local demo pages, including installations using plain permalinks. These presentation settings are confined to the local demo.
