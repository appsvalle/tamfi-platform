# Testing the source edition

1. Run `python3 tools/check_publication.py` from the repository root. It checks tracked files when a Git index is present and ignores local build outputs. It validates the seven reviewed screenshot hashes and rejects all other image uploads, backups, binary releases, credentials, real mailbox/phone patterns and private paths. It is a publication safeguard, not a comprehensive security certification.
2. Lint website, demo and test PHP files with `find website demo tests -name '*.php' -exec php -l {} \;`.
3. On a fresh disposable local WordPress installation, activate the source components and seed the fictional examples as described in `LOCAL-DEMO.md`.
4. Run `wp eval-file /path/to/repository/tests/wordpress-smoke.php --user=YOUR_LOCAL_ADMIN_ID`. The test refuses non-local environments, creates only its own fixtures and removes those fixtures afterwards. It checks preview, permission denial, expiry, concurrency, atomic rollback, replay protection, conditional undo and preservation of private fields and dates. Never run it against a customer clone, live site or database containing real member records.
5. From `android/`, run `bash build.sh` with the required SDK/JDK variables. The result is unsigned and ignored by Git. A `.invalid` default URL intentionally loads no customer site. Configure a separate HTTPS demo only when testing navigation and downloads on a device.

The local demo module blocks outgoing WordPress mail and HTTP requests. For deliberate external-service testing, create a separate controlled environment rather than weakening the public-data safeguards.

## Screenshot publication checks

Run `python3 -m unittest discover -s tests -p "test_publication_assets.py"`. Before staging a replacement screenshot, visually inspect it and compare its visible text against known private contact values in a private local review. Use only a fresh fictional database. Update the manifest after review, then stage the files before running the publication check, which reads the exact Git index. PNG metadata and unexpected chunks are rejected; automated checks do not replace visual privacy review.

## GitHub checks

`.github/workflows/checks.yml` runs on pushes to main, pull requests and manual dispatch:

- Exact indexed-source publication scan and 11 Python test methods covering screenshot validation and disposable Android origins (with additional origin subcases).
- JavaScript syntax checks.
- PHP lint and disposable WordPress 7.2 integration checks on PHP 8.3 and 8.4 with MySQL 8.4. The existing bulk-edit smoke suite is supplemented by six demo-safety guards and three loopback public-page checks.
- Unsigned Android app/test builds with JDK 17, compile API 36 and Build Tools 36.0.0.
- Thirteen same-origin checks against the actual Android router on an API 35 emulator, without launching a WebView or requesting a website.

`ci/test-wordpress.sh` deliberately refuses ordinary local execution: it requires the GitHub-only disposable-job flag, loopback database port 13306 and the `tamfi_ci` database. It creates a fresh WordPress directory under runner temporary storage. Its database password is a public fixture for that throwaway service, not a customer credential. The administrator password is randomly generated, masked and never uploaded.

`ci/test-android-device.sh` removes only previous demo/test packages on the explicitly selected disposable emulator. It generates a new temporary test certificate and never opens an existing keystore. GNU timeout is provided by the Ubuntu runner.

CI does not replace visual privacy review, complete mobile navigation/upload/download testing or a production release review. Core downloads and SDK setup require internet access; the WordPress application tests block remote HTTP and mail, and Android test inputs are fictional.
