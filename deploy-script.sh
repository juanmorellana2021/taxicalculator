#!/bin/bash
set -eu

DEPLOY_ROOT="${DEPLOY_ROOT:-/tmp/project-deploy}"
APP_ROOT="${APP_ROOT:-/srv/laravel-backend}"

# Clean and setup
rm -rf "$DEPLOY_ROOT"
mkdir -p "$DEPLOY_ROOT" "$APP_ROOT"

# Receive tar from stdin and extract
cat | tar -xf - -C "$APP_ROOT"

# Update dependencies
cd "$APP_ROOT"
composer install --no-interaction 2>&1 | tail -5

# Clear caches
php artisan config:clear
php artisan route:clear
php artisan route:cache

# Verify deployment
echo "=== Deployment Verification ==="
echo -n "GOOGLE config entries: "
grep -c "^GOOGLE_" "$APP_ROOT/.env" || echo "0"
echo -n "GoogleAuthController: "
test -f "$APP_ROOT/app/Http/Controllers/GoogleAuthController.php" && echo "EXISTS" || echo "MISSING"
echo -n "Google auth routes: "
grep -c "auth/google" "$APP_ROOT/routes/web.php" || echo "0"
echo "=== Deployment Complete ==="
