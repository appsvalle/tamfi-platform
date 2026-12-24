#!/usr/bin/env bash
# SPDX-License-Identifier: Apache-2.0
set -euo pipefail
cd "$(dirname "$0")"
SDK="${ANDROID_HOME:-${ANDROID_SDK_ROOT:-$HOME/Android/Sdk}}"
TOOLS="$SDK/build-tools/${ANDROID_BUILD_TOOLS:-37.0.0}"
ANDROID_JAR="$SDK/platforms/${ANDROID_PLATFORM:-android-37.0}/android.jar"
if [[ -n "${JAVA_HOME:-}" ]]; then JAVAC="$JAVA_HOME/bin/javac"; JAR="$JAVA_HOME/bin/jar"; else JAVAC=javac; JAR=jar; fi
mkdir -p build/classes build/dex build/generated/com/appsvalle/tamfi/demo dist
python3 - "${DEMO_SITE_URL:-https://example.invalid/}" <<'PY'
import sys,json,pathlib,urllib.parse
u=urllib.parse.urlsplit(sys.argv[1])
if u.scheme!='https' or not u.hostname or u.username or u.password or u.query or u.fragment or u.path not in ('','/') or u.port not in (None,443):raise SystemExit('Use a plain HTTPS demo origin, without credentials, path or query.')
if u.hostname.lower() in ('tamfi.com','www.tamfi.com'):raise SystemExit('Use a separate disposable demo origin, not the customer site.')
url=urllib.parse.urlunsplit(('https',u.netloc,'/','',''))
p=pathlib.Path('build/generated/com/appsvalle/tamfi/demo/BuildConfig.java');p.write_text('package com.appsvalle.tamfi.demo; final class BuildConfig { static final String HOME='+json.dumps(url)+'; }\n')
PY
"$TOOLS/aapt2" compile --dir res -o build/resources.zip
"$TOOLS/aapt2" link -I "$ANDROID_JAR" --manifest AndroidManifest.xml --java build/generated -o build/resources.apk build/resources.zip
sources=(); while IFS= read -r -d '' file; do sources+=("$file"); done < <(find src build/generated -name '*.java' -print0)
"$JAVAC" --release 8 -encoding UTF-8 -classpath "$ANDROID_JAR" -d build/classes "${sources[@]}"
"$JAR" cf build/app.jar -C build/classes .
"$TOOLS/d8" --min-api 26 --lib "$ANDROID_JAR" --output build/dex build/app.jar
cp build/resources.apk build/unsigned.apk
(cd build/dex && zip -q ../unsigned.apk classes.dex)
"$TOOLS/zipalign" -f 4 build/unsigned.apk dist/tamfi-demo-unsigned.apk
printf '%s\n' 'Built dist/tamfi-demo-unsigned.apk. No signing key was read or used.'
