# Testing the source edition

1. Run `python3 tools/check_publication.py` from the repository root. It checks tracked files when a Git index is present and ignores local build outputs. It validates the seven reviewed screenshot hashes and rejects all other image uploads, backups, binary releases, credentials, real mailbox/phone patterns and private paths. It is a publication safeguard, not a comprehensive security certification.
2. Lint website, demo and test PHP files with `find website demo tests -name '*.php' -exec php -l {} \;`.
3. On a fresh disposable local WordPress installation, activate the source components and seed the fictional examples as described in `LOCAL-DEMO.md`.
4. Run `wp eval-file /path/to/repository/tests/wordpress-smoke.php --user=YOUR_LOCAL_ADMIN_ID`. The test refuses non-local environments, creates only its own fixtures and removes those fixtures afterwards. It checks preview, permission denial, expiry, concurrency, atomic rollback, replay protection, conditional undo and preservation of private fields and dates. Never run it against a customer clone, live site or database containing real member records.
5. From `android/`, run `bash build.sh` with the required SDK/JDK variables. The result is unsigned and ignored by Git. A `.invalid` default URL intentionally loads no customer site. Configure a separate HTTPS demo only when testing navigation and downloads on a device.

The local demo module blocks outgoing WordPress mail and HTTP requests. For deliberate external-service testing, create a separate controlled environment rather than weakening the public-data safeguards.

## Screenshot publication checks

Run `python3 -m unittest discover -s tests -p "test_publication_assets.py"`. Before staging a replacement screenshot, visually inspect it and compare its visible text against known private contact values in a private local review. Use only a fresh fictional database. Update the manifest after review, then stage the files before running the publication check, which reads the exact Git index. PNG metadata and unexpected chunks are rejected; automated checks do not replace visual privacy review.
