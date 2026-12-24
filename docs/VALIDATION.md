# Initial public-source validation

Date: 24 December 2026.

- A fresh disposable WordPress 7.2 database was installed separately from the customer databases. The public theme, MemberOS plugin and Member Care module activated successfully.
- The fictional three-record dataset was seeded twice without duplicate members or member account creation. No customer database was restored.
- All 38 WordPress smoke checks passed on the cleaned source, including failure rollback, permission denial, user-bound previews, conflict detection, replay protection, undo and retention of private contacts, titles and dates.
- The Android source compiled with Android SDK build-tools 37.0.0/platform 37 and a JDK. The unsigned output uses the separate demonstration application ID. No customer keystore was opened or used. This is a build check, not a new physical-phone or store-release certification.
- Publication checks include source allowlisting with four explicitly reviewed documentation screenshots, banned path/artifact checks, credential signatures, contact-pattern checks and a separate private comparison against known customer contact values. Only aggregate scan results belong in public documentation.
- Customer backups, signing materials, live files and databases were not modified. Publication creates a fresh history rather than copying private working history.

No scheduled workflow or paid build service is configured by this repository.

## Fictional screenshot review

Four browser screenshots were captured from a separate disposable local database: desktop homepage, desktop and mobile directories, and a bulk-edit preview. Every image was visually reviewed; the captured visible text had no matches against the privately held known customer contact values. The images contain no PNG metadata, and hashes and dimensions are pinned in the manifest. Posts and member metadata were unchanged by capture; the bulk preview was not applied. Six publication-asset tests cover approved PNGs, changed hashes, metadata, dimensions, malformed files and unlisted images.

## Android screenshot review

Three additional genuine Android emulator captures show the fictional homepage, member directory and native staff sign-in help. Capture used a private emulator-only loopback harness; public Android HTTPS protections were not modified. Images were visually reviewed, accessibility text contained no known customer contacts, and metadata was removed without changing pixels. All seven documentation images are hash-pinned. See `ANDROID-SCREENSHOTS.md` for the capture scope.
