#!/usr/bin/env bash
# SPDX-License-Identifier: GPL-2.0-or-later
set -euo pipefail
cd "$(dirname "$0")/.."
[[ "${GITHUB_ACTIONS:-}" == true && "${CI_DISPOSABLE_WORDPRESS:-}" == 1 ]] || { echo 'Use only the disposable GitHub WordPress job.'; exit 1; }
[[ "${CI_DB_HOST:-}" == 127.0.0.1:13306 && "${CI_DB_NAME:-}" == tamfi_ci ]] || { echo 'Unexpected test database target.'; exit 1; }
: "${RUNNER_TEMP:?}" "${CI_DB_PASSWORD:?}" "${WORDPRESS_VERSION:?}"
repo="$PWD"
site="$(mktemp -d "$RUNNER_TEMP/tamfi-wordpress.XXXXXX")"
chmod 700 "$site"
mkdir -p ci-results
wp --path="$site" core download --version="$WORDPRESS_VERSION" --quiet
wp --path="$site" core verify-checksums --version="$WORDPRESS_VERSION"
wp --path="$site" config create --dbname="$CI_DB_NAME" --dbuser=root --dbpass="$CI_DB_PASSWORD" --dbhost="$CI_DB_HOST" --skip-check --quiet --extra-php <<'PHP'
define('WP_ENVIRONMENT_TYPE', 'local');
define('DISABLE_WP_CRON', true);
define('DISALLOW_FILE_MODS', true);
define('AUTOMATIC_UPDATER_DISABLED', true);
define('WP_DEBUG', false);
PHP
chmod 600 "$site/wp-config.php"
mkdir -p "$site/wp-content/mu-plugins"
cp demo/demo-safety.php website/mu-plugins/tamfi-member-care.php "$site/wp-content/mu-plugins/"
cp -R website/plugins/appsvalle-memberos "$site/wp-content/plugins/"
cp -R website/themes/appsvalle-tamfi-v2 "$site/wp-content/themes/"
admin_password="$(python3 -c 'import secrets; print(secrets.token_urlsafe(32))')"
echo "::add-mask::$admin_password"
wp --path="$site" core install --url=http://127.0.0.1:8089 --title='Fictional TAMFI CI' --admin_user=demo_admin --admin_password="$admin_password" --admin_email=admin@example.invalid --skip-email --quiet
wp --path="$site" plugin activate appsvalle-memberos
wp --path="$site" theme activate appsvalle-tamfi-v2
wp --path="$site" eval-file "$repo/demo/seed-demo.php" --user=demo_admin
wp --path="$site" eval-file "$repo/demo/seed-demo.php" --user=demo_admin
wp --path="$site" eval-file "$repo/tests/wordpress-demo-guards.php" --user=demo_admin | tee ci-results/wordpress-demo-guards.json
wp --path="$site" eval-file "$repo/tests/wordpress-smoke.php" --user=demo_admin | tee ci-results/wordpress-smoke.json
wp --path="$site" eval 'echo MOS_Pages::url("directory");' > "$RUNNER_TEMP/tamfi-directory-url.txt"
python3 - <<'PY'
import json
from pathlib import Path
for name, minimum in [('wordpress-demo-guards', 6), ('wordpress-smoke', 35)]:
    result=json.loads(Path('ci-results', name+'.json').read_text())
    assert result['passed'] >= minimum, name
PY
php -S 127.0.0.1:8089 -t "$site" > "$RUNNER_TEMP/tamfi-php-server.log" 2>&1 &
server=$!
trap 'kill "$server" 2>/dev/null || true' EXIT
python3 ci/test-public-pages.py "$RUNNER_TEMP/tamfi-directory-url.txt"
