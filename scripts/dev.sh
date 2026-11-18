#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
exec php -d error_reporting=22527 -S 127.0.0.1:8080 scripts/dev-router.php
