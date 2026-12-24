# TAMFI Platform · AppsValle

[![TAMFI CI](https://github.com/appsvalle/tamfi-platform/actions/workflows/checks.yml/badge.svg)](https://github.com/appsvalle/tamfi-platform/actions/workflows/checks.yml)

**Membership websites, private member administration and an Android companion — built by AppsValle.**

This repository presents a carefully sanitised source edition of AppsValle's TAMFI work. It combines an editorial WordPress theme, the MemberOS plugin, a privacy and reversible bulk-edit module, and a Java Android companion. The included demonstration records are entirely fictional.

[Website licence: GPL-2.0-or-later](LICENSES/GPL-2.0-or-later.txt) · [Android licence: Apache-2.0](android/LICENSE) · [Security and privacy](SECURITY.md) · [Local setup](docs/LOCAL-DEMO.md)

## What the project demonstrates

- A responsive public website with articles, programme sections and an institutional directory.
- Staff-managed institution profiles and a distinction between public information and private leader contacts.
- Bulk member changes with a preview, a 100-record limit, permission checks, transactional saves, audit history and conditional undo that protects newer work.
- Member applications and profile-review workflows, with optional resource, event and reporting modules.
- An Android Java/WebView companion with native navigation, secure same-origin routing, file upload and document download support. Website content and WordPress permissions remain server-controlled.

The Android component is a native Java shell around the website, not a separate native implementation of every website screen. Optional payment, voting and reporting modules need their own deployment review; their presence here is not a claim that they are configured or certified for production.

## Screenshots

These browser captures show a disposable local installation with **fictional demo data only**. They contain no customer records, customer photographs or production administration screens.

### Public homepage

![Fictional membership homepage with demo banner and sample statistics](docs/screenshots/homepage-desktop.png)

### Public institution directory

Only the two fictional public institutions appear; the private draft stays hidden.

![Desktop directory with two fictional institutions](docs/screenshots/directory-desktop.png)

<details>
<summary>See the mobile directory</summary>

<img src="docs/screenshots/directory-mobile.png" width="390" alt="Mobile directory showing the same two fictional institutions in a single column">

</details>

### Safe bulk-edit preview

Staff can review a proposed change before applying it. This capture shows a proposal only: **no bulk changes were applied**.

![Bulk-edit preview for three explicitly fictional records](docs/screenshots/bulk-preview-desktop.png)

The seven reviewed PNGs are the only permitted documentation images. Their hashes, dimensions and licence are recorded in [the screenshot manifest](docs/screenshots/manifest.json); arbitrary uploads remain excluded.

### Android companion demo

Actual Android 16 emulator captures using the same fictional local dataset. The native app provides Home, Members and Staff sign-in navigation; the website supplies the content and permissions. No real staff account was used.

| Homepage | Member directory | Staff sign-in help |
| --- | --- | --- |
| <img src="docs/screenshots/android-homepage.png" width="260" alt="Android app with native navigation and fictional homepage"> | <img src="docs/screenshots/android-directory.png" width="260" alt="Android directory showing a clearly fictional institution"> | <img src="docs/screenshots/android-signin-help.png" width="260" alt="Native staff sign-in guidance without credentials"> |

For capture only, a private harness used emulator-loopback HTTP and a disposable demo signing key. Its APK, code changes and key are not published. The public Android source still requires HTTPS, rejects cleartext traffic and cancels invalid certificates. These images demonstrate the interface, not a store release or production sign-in test. See [capture notes](docs/ANDROID-SCREENSHOTS.md).

## Repository map

```text
website/
  themes/appsvalle-tamfi-v2/       Responsive WordPress theme
  plugins/appsvalle-memberos/      Member-management plugin
  mu-plugins/tamfi-member-care.php Privacy and safe bulk editing
android/                          Apache-licensed companion source
demo/                            Fictional records and guarded local seeder
docs/                            Setup, architecture, testing and privacy notes
tests/                           Publication checks and WordPress smoke tests
tools/                           Local validation tools
LICENSES/                        Website licence text
```

## Try it locally

Start with [the local-demo guide](docs/LOCAL-DEMO.md). Install a fresh WordPress site, copy the three website components into `wp-content`, activate MemberOS and the theme, then run the guarded demonstration seeder. The seeder refuses production environments and non-demo member datasets. It creates no member login accounts, sends no mail and records no payments.

The Android build is independent: see [android/README.md](android/README.md). It produces an **unsigned demo APK** under a separate package ID and defaults to `https://example.invalid/` until you explicitly configure a disposable HTTPS demo site. Never use a customer signing key for a public demonstration.

## Architecture

```mermaid
flowchart LR
  Visitor[Public visitor] --> Theme[WordPress theme]
  Staff[Authorised staff] --> Members[MemberOS]
  Members --> Private[(Private member records)]
  Theme --> Public[Filtered public directory]
  Bulk[Preview and conditional undo] --> Members
  Phone[Android Java companion] --> Theme
  Phone --> Members
```

## Validation

Run `python3 tools/check_publication.py` and lint PHP before publishing a change. [Testing instructions](docs/TESTING.md) explain the isolated WordPress checks. Results for this initial source edition are recorded in [docs/VALIDATION.md](docs/VALIDATION.md). No production records are used by the public tests.

## What is deliberately absent

Customer databases, exports, backups, media uploads, leaders' contact lists, internal audit reports, support correspondence, hosting details, passwords, API keys, signing materials and compiled releases are excluded. WordPress core, premium plugins, customer logos and third-party photographs are not bundled. This source edition is not a recovery archive and cannot recreate private customer content.

Some theme text reflects the original project's subject matter. The local-demo seeder supplies explicitly fictional presentation settings, and the demonstration banner identifies it as sample content. No partnership, regulatory status or endorsement should be inferred from a demo.

## Licence and attribution

Website code and accompanying repository material outside `android/` use **GPL-2.0-or-later**. The Android component uses **Apache-2.0**. See [LICENSE.md](LICENSE.md) and [third-party notes](docs/THIRD-PARTY.md). Customer branding and content are outside the software licence.

Built and maintained by [AppsValle](https://appsvalle.com) · [GitHub profile](https://github.com/appsvalle).

## Automatic build and test checks

Pushes to `main`, pull requests and manual runs execute [TAMFI CI](.github/workflows/checks.yml). It checks source privacy, reviewed screenshots, JavaScript/PHP syntax, demo-origin configuration, WordPress workflows on PHP 8.3 and 8.4, an unsigned Android build and Android origin routing on a disposable emulator.

WordPress tests install version 7.2 into a new temporary directory and an empty MySQL service, using fictional members only. They exercise safe bulk-edit permissions, concurrency, rollback, replay protection, conditional undo, public contact privacy, repeat seeding and outgoing-mail/HTTP isolation. Public demo pages are checked on loopback only.

The workflow has read-only repository permissions and no live-server or production signing secrets. A new temporary test certificate is used only for the demo emulator, then deleted. Only short fictional test reports are kept for five days; no site database, WordPress configuration, APK, keystore or release is uploaded. It cannot deploy the live site. See [the testing guide](docs/TESTING.md) for scope and limitations.
