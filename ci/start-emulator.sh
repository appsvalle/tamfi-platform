#!/usr/bin/env bash
set -euo pipefail
[[ "${GITHUB_ACTIONS:-}" == true ]] || { echo 'This startup helper is only for disposable GitHub-hosted runners.'; exit 1; }
: "${ANDROID_HOME:?}" "${RUNNER_TEMP:?}" "${CI_AVD:?}"
export ANDROID_USER_HOME="$RUNNER_TEMP/android-user"
export ANDROID_EMULATOR_HOME="$ANDROID_USER_HOME"
export ANDROID_AVD_HOME="$ANDROID_USER_HOME/avd"
mkdir -p "$ANDROID_AVD_HOME"
test -e /dev/kvm
sudo chmod 666 /dev/kvm
echo no | avdmanager create avd --force --name "$CI_AVD" --package 'system-images;android-35;google_apis;x86_64' --device pixel_2
test -f "$ANDROID_AVD_HOME/$CI_AVD.ini"
adb start-server
"$ANDROID_HOME/emulator/emulator" -avd "$CI_AVD" -port 5554 -no-window -no-audio -no-boot-anim -no-snapshot -gpu swiftshader -feature -Vulkan -accel on > "$RUNNER_TEMP/emulator.log" 2>&1 &
pid=$!
for attempt in $(seq 1 120); do
  if ! kill -0 "$pid" 2>/dev/null; then
    echo 'Emulator process exited before Android started.'
    grep -Ei 'error|fatal|failed|missing|not found|cannot|unsupported' "$RUNNER_TEMP/emulator.log" | tail -30 || true
    exit 1
  fi
  boot="$(adb -s emulator-5554 shell getprop sys.boot_completed 2>/dev/null | tr -d '\r' || true)"
  if [[ "$boot" == 1 ]]; then
    adb -s emulator-5554 shell input keyevent 82
    adb -s emulator-5554 shell wm size 1080x1920
    adb -s emulator-5554 shell wm density 420
    exit 0
  fi
  sleep 2
done
echo 'Android did not finish starting within four minutes.'
grep -Ei 'error|fatal|failed|missing|not found|cannot|unsupported' "$RUNNER_TEMP/emulator.log" | tail -30 || true
exit 1
