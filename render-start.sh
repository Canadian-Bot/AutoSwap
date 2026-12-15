#!/usr/bin/env bash
# AutoSwap Render Start Script
# Runs when the web service starts on Render (native build)
# Usage: chmod +x render-start.sh && ./render-start.sh

set -euo pipefail

echo "🚀 AutoSwap Render Start..."
echo "=========================="

# 1. Generate APP_KEY if not set (first deploy)
if [ -z "${APP_KEY:-}" ]; then
    echo "🔑 Generating APP_KEY..."
    php artisan key:generate --force
fi

# 2. Run migrations (isolated to avoid conflicts)
echo "🗄️  Running migrations..."
php artisan migrate --force --isolated

# 3. Seed initial data (only if tables empty)
echo "🌱 Checking for initial data..."
if [ "$(php artisan tinker --execute='echo App\Models\User::count();' 2>/dev/null | tail -1)" = "0" ]; then
    echo "📊 Seeding initial data..."
    php artisan db:seed --class=AdminUserSeeder --force
    php artisan db:seed --class=CarMakeSeeder --force
    php artisan db:seed --class=StateSeeder --force
    php artisan db:seed --class=HeroSlideSeeder --force
else
    echo "✅ Data already exists, skipping seed"
fi

# 4. Clear any stale caches
echo "🧹 Clearing caches..."
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# 5. Re-optimize
echo "⚡ Re-optimizing..."
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
php artisan optimize

# 6. Start PHP built-in server (Render expects this on PORT)
# Render sets PORT environment variable (default 10000)
PORT=${PORT:-10000}
echo "🌐 Starting server on port $PORT..."
echo "=========================="

# Use PHP built-in server with Laravel's public directory
# For production, Render recommends using a proper server like nginx + php-fpm
# But for free tier testing, built-in server works
exec php artisan serve --host=0.0.0.0 --port="$PORT"