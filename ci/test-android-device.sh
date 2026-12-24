#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
: "${ANDROID_SERIAL:?Set ANDROID_SERIAL to a disposable emulator}"
[[ "$ANDROID_SERIAL" == emulator-* ]] || { echo 'Only a disposable emulator is supported.'; exit 1; }
SDK="${ANDROID_HOME:-$HOME/Library/Android/sdk}"
JDK="${JAVA_HOME:-/Applications/Android Studio.app/Contents/jbr/Contents/Home}"
export JAVA_HOME="$JDK"
TOOLS="$SDK/build-tools/${ANDROID_BUILD_TOOLS:-37.0.0}"
ADB="$SDK/platform-tools/adb"
bash android/tests/build-instrumentation.sh
mkdir -p ci-results
work="$(mktemp -d)"
chmod 700 "$work"
trap 'rm -rf "$work"' EXIT
# A new throwaway test certificate, unrelated to the preview and production keys.
export CI_TEST_PASSWORD="$(python3 -c 'import secrets; print(secrets.token_urlsafe(32))')"
if [[ "${GITHUB_ACTIONS:-}" == true ]]; then echo "::add-mask::$CI_TEST_PASSWORD"; fi
"$JDK/bin/keytool" -genkeypair -keystore "$work/test.jks" -storepass:env CI_TEST_PASSWORD -keypass:env CI_TEST_PASSWORD -alias ci -keyalg RSA -keysize 2048 -validity 2 -dname 'CN=Ephemeral CI, O=AppsValle' >/dev/null 2>&1
demo="$(find android/dist -maxdepth 1 -name 'tamfi-demo-unsigned.apk' -print -quit)"
test -n "$demo"
for item in demo tests; do
  input="$demo"
  if [[ "$item" == tests ]]; then input=android/dist/tamfi-tests-unsigned.apk; fi
  "$TOOLS/apksigner" sign --ks "$work/test.jks" --ks-key-alias ci --ks-pass env:CI_TEST_PASSWORD --key-pass env:CI_TEST_PASSWORD --out "$work/$item.apk" "$input"
  "$TOOLS/apksigner" verify "$work/$item.apk"
done
# CI owns only the fictional demo packages on this disposable emulator.
"$ADB" -s "$ANDROID_SERIAL" uninstall com.appsvalle.tamfi.demoqa >/dev/null 2>&1 || true
"$ADB" -s "$ANDROID_SERIAL" uninstall com.appsvalle.tamfi.demo >/dev/null 2>&1 || true
"$ADB" -s "$ANDROID_SERIAL" install "$work/demo.apk"
"$ADB" -s "$ANDROID_SERIAL" install "$work/tests.apk"
for suite in OriginInstrumentation; do
  timeout 120 "$ADB" -s "$ANDROID_SERIAL" shell am instrument -w "com.appsvalle.tamfi.demoqa/com.appsvalle.tamfi.demo.$suite" | tee "ci-results/$suite.txt"
  grep -q '^INSTRUMENTATION_CODE: 0' "ci-results/$suite.txt"
  if grep -q '^INSTRUMENTATION_RESULT: error=' "ci-results/$suite.txt"; then exit 1; fi
done
grep -q '13 Android origin checks passed' ci-results/OriginInstrumentation.txt
