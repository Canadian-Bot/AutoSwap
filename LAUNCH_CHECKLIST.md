# AutoSwap Launch Checklist

**Date**: 2026-12-12
**Status**: Pre-launch preparation
**Test Suite**: 361 tests passing ✅

---

## ✅ Completed (Steps 1-8)

| Step | Description | Status |
|------|-------------|--------|
| 1 | Foundation (Laravel 12, Livewire 4, Flux UI, SQLite/DB) | ✅ |
| 2 | Core marketplace (Cars, Listings, Sellers, KYC) | ✅ |
| 3 | Payments & KYC (Paystack, Deposits, Webhooks) | ✅ |
| 4 | Admin dashboard (Listings, Sellers, Users, Reports, Activity) | ✅ |
| 5 | Search & discovery (Browse, Filters, Valuation, Suggestions) | ✅ |
| 6 | Messages & Offers (Chat, Swaps, Negotiation) | ✅ |
| 7 | PWA & SEO (Service Worker, Manifest, Sitemap, Robots) | ✅ |
| 8 | **Security Audit** (361 tests, zero critical vulnerabilities) | ✅ |

---

## 🚀 Step 9: Final Launch Preparation

### 9.1 Production Environment Configuration

#### Environment Variables (`.env.production`)
- [ ] `APP_ENV=production`
- [ ] `APP_DEBUG=false`
- [ ] `APP_KEY=` (generate with `php artisan key:generate`)
- [ ] `APP_URL=https://autoswap.ng` (or your domain)
- [ ] `DB_CONNECTION=mysql` (or pgsql)
- [ ] `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- [ ] `SESSION_DRIVER=database` (or redis)
- [ ] `CACHE_STORE=database` (or redis)
- [ ] `QUEUE_CONNECTION=database` (or redis)
- [ ] `MAIL_MAILER=smtp` + credentials
- [ ] `FILESYSTEM_DISK=s3` (or local with proper permissions)
- [ ] `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_BUCKET`, `AWS_DEFAULT_REGION`
- [ ] `PAYSTACK_PUBLIC_KEY`, `PAYSTACK_SECRET_KEY` (live keys)
- [ ] `PAYSTACK_BASE_URL=https://api.paystack.co`
- [ ] `AUTOSWAP_WHATSAPP=2348012345678`
- [ ] `AUTOSWAP_SUPPORT_EMAIL=support@autoswap.ng`
- [ ] `AUTOSWAP_SUPPORT_PHONE=+2348012345678`
- [ ] `AUTOSWAP_FEATURED_PRICE=50000`
- [ ] `AUTOSWAP_AD_COST_PER_CLICK=100`
- [ ] `LOG_CHANNEL=stack`, `LOG_LEVEL=error` (production)
- [ ] `BCRYPT_ROUNDS=12`

#### Laravel Optimizations
- [ ] `php artisan config:cache`
- [ ] `php artisan route:cache`
- [ ] `php artisan view:cache`
- [ ] `php artisan event:cache`
- [ ] `php artisan optimize`
- [ ] `composer install --no-dev --optimize-autoloader`

### 9.2 Database & Migrations

- [ ] Run migrations on production DB: `php artisan migrate --force`
- [ ] Verify seeders for initial data (admin user, states, makes, etc.)
- [ ] Set up database backups (daily automated)
- [ ] Configure read replicas if needed

### 9.3 Queue Workers & Scheduler

- [ ] Supervisor config for queue workers:
  ```ini
  [program:autoswap-queue]
  command=php artisan queue:work database --sleep=3 --tries=3 --max-time=3600
  numprocs=2
  autostart=true
  autorestart=true
  user=www-data
  redirect_stderr=true
  stdout_logfile=/var/log/autoswap/queue.log
  ```
- [ ] Cron for scheduler:
  ```bash
  * * * * * www-data cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
  ```
- [ ] Verify scheduled jobs: `php artisan schedule:list`

### 9.4 Web Server (Nginx/Apache)

#### Nginx Example
```nginx
server {
    listen 80;
    server_name autoswap.ng www.autoswap.ng;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    server_name autoswap.ng www.autoswap.ng;
    root /var/www/autoswap/public;

    ssl_certificate /etc/letsencrypt/live/autoswap.ng/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/autoswap.ng/privkey.pem;

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }
    location = /sitemap.xml { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }

    # Security headers
    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";
    add_header X-XSS-Protection "1; mode=block";
    add_header Referrer-Policy "strict-origin-when-cross-origin";
    add_header Content-Security-Policy "default-src 'self'; script-src 'self' 'unsafe-inline' https://js.paystack.co; style-src 'self' 'unsafe-inline' https://fonts.bunny.net; font-src 'self' https://fonts.bunny.net; img-src 'self' data: https:; connect-src 'self' https://api.paystack.co; frame-src https://js.paystack.co;";

    gzip on;
    gzip_types text/css application/javascript application/json image/svg+xml;

    # Cache static assets
    location ~* \.(js|css|png|jpg|jpeg|gif|ico|svg|woff|woff2)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }
}
```

### 9.5 SSL/TLS Certificate

- [ ] Obtain Let's Encrypt certificate: `certbot --nginx -d autoswap.ng -d www.autoswap.ng`
- [ ] Verify auto-renewal: `certbot renew --dry-run`
- [ ] Test SSL grade: https://www.ssllabs.com/ssltest/

### 9.6 Frontend Build

- [ ] `npm ci`
- [ ] `npm run build`
- [ ] Verify `public/build/manifest.json` exists
- [ ] Check Vite manifest loads correctly in production

### 9.7 Storage & File Permissions

- [ ] `php artisan storage:link`
- [ ] Ensure `storage/` and `bootstrap/cache/` writable by web user
- [ ] Private disk (`storage/app/private/`) not web-accessible
- [ ] Public disk (`storage/app/public/`) linked to `public/storage/`

### 9.8 Paystack Production Setup

- [ ] Live Paystack account activated
- [ ] Webhook URL configured: `https://autoswap.ng/payment/webhook`
- [ ] Featured payment webhook: `https://autoswap.ng/payment/featured/webhook`
- [ ] Ad payment webhook: `https://autoswap.ng/payment/ad/webhook`
- [ ] Test webhook delivery in Paystack dashboard
- [ ] Verify transaction flow: deposit → full → callback → webhook

### 9.9 Email & Notifications

- [ ] SMTP credentials tested (Mailtrap → production)
- [ ] Verify email templates render correctly
- [ ] Test: verification, password reset, offer notifications, payment receipts, admin alerts
- [ ] Configure queue for email sending (already using database queue)

### 9.10 Monitoring & Error Tracking

- [ ] Laravel Telescope (dev only) or Laravel Pulse (production)
- [ ] Error tracking: Sentry / Flare / Bugsnag
- [ ] Uptime monitoring: Pingdom / UptimeRobot / BetterStack
- [ ] Log aggregation: Papertrail / Datadog / Loki
- [ ] Queue monitoring: Horizon (if Redis) or custom health checks

### 9.11 DNS & Domain

- [ ] A record: `autoswap.ng` → server IP
- [ ] CNAME: `www.autoswap.ng` → `autoswap.ng`
- [ ] CAA record for Let's Encrypt (optional)
- [ ] DNSSEC enabled (recommended)

### 9.12 Pre-Launch Testing

- [ ] Full regression test on staging
- [ ] Payment flow test with Paystack test keys
- [ ] KYC upload/download as admin
- [ ] Admin suspension/unsuspension flow
- [ ] Report → takedown/suspend flow
- [ ] PWA install prompt works
- [ ] Service worker offline page
- [ ] Sitemap.xml and robots.txt accessible
- [ ] All admin pages require auth + admin role
- [ ] Rate limits working (throttle middleware)

### 9.13 Go-Live Checklist

- [ ] Switch `.env` to production values
- [ ] Run `php artisan optimize`
- [ ] Clear caches: `php artisan cache:clear && php artisan config:clear && php artisan route:clear && php artisan view:clear`
- [ ] Deploy code
- [ ] Run migrations: `php artisan migrate --force`
- [ ] Restart queue workers: `php artisan queue:restart`
- [ ] Verify scheduler running
- [ ] Test critical paths:
  - [ ] Homepage loads
  - [ ] Car browse + search
  - [ ] User registration + email verification
  - [ ] Seller application + KYC upload
  - [ ] Admin approval flow
  - [ ] Create listing → pending → approved
  - [ ] Make offer → accept → pay deposit
  - [ ] Payment webhook → car reserved
  - [ ] Messages between buyer/seller
  - [ ] Report → admin action
- [ ] Monitor logs for 30 minutes
- [ ] Announce launch 🎉

---

## 🔒 Security Post-Launch

- [ ] Rotate APP_KEY after first deploy (if new)
- [ ] Review Laravel security advisories monthly
- [ ] Update dependencies monthly: `composer update`
- [ ] Monitor failed login attempts
- [ ] Review admin activity log weekly
- [ ] Paystack webhook signature verification (already implemented)
- [ ] Regular penetration testing (quarterly)

---

## 📊 Performance Baselines (Post-Launch)

| Metric | Target |
|--------|--------|
| Homepage TTFB | < 200ms |
| Car browse (paginated) | < 300ms |
| Payment initialization | < 500ms |
| Webhook processing | < 1s |
| Queue job processing | < 5s |
| DB query count (homepage) | < 30 |

---

## 📝 Notes

- All 361 tests pass (2798 assertions)
- Security audit complete: zero critical vulnerabilities
- Service worker excludes all private routes
- KYC documents on private disk, admin-only access
- Payments idempotent with row locking
- Admin actions audited
- Suspended users logged out immediately on next request

---

**Ready for launch when all items above are ✅**