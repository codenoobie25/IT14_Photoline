#!/usr/bin/env bash
set -e

# Automatically run any pending database migrations on container startup (e.g., Render deploys)
if [ -n "${DB_URL:-}" ] || [ -n "${DB_HOST:-}" ]; then
    php artisan migrate --force
fi

exec apache2-foreground
