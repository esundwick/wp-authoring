#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
mkdir -p .local/tools
if [ ! -f .local/tools/wp-cli.phar ]; then
 curl -fL https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar -o .local/tools/wp-cli.phar
fi
if [ ! -f wp-config-local.php ]; then
 cat > wp-config-local.php <<'PHP'
<?php
define('DB_DIR', __DIR__ . '/.local/database/');
define('DB_FILE', 'playground.sqlite');
define('WP_ENVIRONMENT_TYPE', 'local');
define('WP_HOME', 'http://127.0.0.1:8080');
define('WP_SITEURL', 'http://127.0.0.1:8080');
define('DISALLOW_FILE_EDIT', true);
PHP
fi
wp() { php -d error_reporting=22527 .local/tools/wp-cli.phar "$@"; }
if ! wp core is-installed >/dev/null 2>&1; then
 wp core install --url=http://127.0.0.1:8080 --title='Editorial AI Playground' --admin_user=editorial-admin --admin_email=editor@example.test --skip-email --prompt=admin_password
fi
wp plugin activate editorial-reviewer ai-provider-for-openrouter
wp theme activate twentytwentyfive
wp eval-file scripts/seed.php
printf '%s\n' 'Start with: sh scripts/dev.sh' 'Open http://127.0.0.1:8080/wp-admin/'
