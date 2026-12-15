#!/usr/bin/env bash
# AutoSwap Render Build Script
# Runs during deployment on Render (native build, no Docker)
# Usage: chmod +x render-build.sh && ./render-build.sh

set -euo pipefail

echo "🔨 AutoSwap Render Build Starting..."
echo "=================================="

# 1. PHP Dependencies
echo "📦 Installing PHP dependencies..."
composer install --no-dev --optimize-autoloader --no-interaction --no-progress --prefer-dist

# 2. Node.js Dependencies & Build
echo "📦 Installing Node dependencies..."
npm ci --prefer-offline --no-audit --no-fund

echo "🏗️  Building frontend assets..."
npm run build

# 3. Laravel Optimization
echo "⚡ Optimizing Laravel..."
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# 4. Storage Link
echo "🔗 Creating storage link..."
php artisan storage:link

# 5. Permissions (Render runs as non-root)
echo "🔐 Setting permissions..."
chmod -R 775 storage bootstrap/cache 2>/dev/null || true

echo "=================================="
echo "✅ Build completed successfully!"