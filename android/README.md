# Android companion source

SPDX-License-Identifier: Apache-2.0

A Java Android app containing a secure WebView and native file-picker/download flows. It shares the configured WordPress site's login and permissions; it is not a separate implementation of the membership backend.

## Build an unsigned demonstration

Install a JDK (17 or newer), Python 3, ZIP and Android SDK build-tools 37.0.0 plus platform `android-37.0`. The manifest targets API 36 and requires API 26 or newer. Set `JAVA_HOME` and `ANDROID_HOME` to your own local installations. Then run:

```sh
cd android
bash build.sh
```

The output is `dist/tamfi-demo-unsigned.apk`. Its default website is `https://example.invalid/`, so it intentionally does not load a live customer site. To test content, set `DEMO_SITE_URL=https://your-disposable-demo.example/` to a separately configured HTTPS WordPress demo before building. Invalid or insecure origins and the customer production origin are refused by this demonstration build.

The demo package ID is `com.appsvalle.tamfi.demo`, separate from the customer app. Branding uses a neutral vector mark. There are no binary releases, Gradle caches, credentials, keystores, signing passwords or store-upload instructions in this repository. Use Android's signing tools and a separate private **demo** key if you need to install it; the build never reads a production key. Do not upload this unsigned demo to a store.

`ANDROID_BUILD_TOOLS` and `ANDROID_PLATFORM` can override installed SDK versions. Read `LICENSE` and `NOTICE` before redistributing the Android source. Website source has its own GPL licence.

## Automated checks

The repository CI builds an unsigned demo and runs 13 actual-router origin checks on a disposable Android emulator. It also tests the Python demo-origin validator, including rejecting production-equivalent trailing-dot hosts. Tests use the reserved `example.invalid` origin and do not launch a WebView, log in or contact a customer website. The runner creates and removes a temporary test certificate; existing signing keys and APKs are not used.
