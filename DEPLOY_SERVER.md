# AutoSwap Server Deployment Script & Checklist

**Target**: Ubuntu 22.04+ / 24.04 LTS server
**Domain**: autoswap.ng (replace with your domain)
**Path**: `/var/www/autoswap`

---

## 📋 Pre-Deployment Checklist (Run Locally First)

```bash
# 1. Verify local build is clean
cd /c/xampp/htdocs/e-commerce
php artisan test --parallel          # All 361 tests pass
npm run build                        # Manifest generated

# 2. Create deploy archive (excludes .git, node_modules, storage, vendor)
tar -czf autoswap-deploy.tar.gz \
  --exclude='.git' \
  --exclude='node_modules' \
  --exclude='vendor' \
  --exclude='storage/*' \
  --exclude='bootstrap/cache/*' \
  --exclude='.env' \
  --exclude='*.log' \
  --exclude='phpunit.xml' \
  --exclude='DEPLOY_SERVER.md' \
  --exclude='*.sqlite*' \
  .

# 3. Copy .env.production to server separately (never commit secrets)
scp .env.production user@server:/tmp/.env.production
scp autoswap-deploy.tar.gz user@server:/tmp/
```

---

## 🖥️ Server Provisioning (Run as root on fresh Ubuntu)

### 1. System Updates & Essentials

```bash
apt update && apt upgrade -y
apt install -y \
  software-properties-common \
  curl \
  wget \
  git \
  unzip \
  supervisor \
  certbot \
  python3-certbot-nginx \
  ufw \
  htop \
  ncdu
```

### 2. PHP 8.3 + Extensions

```bash
add-apt-repository -y ppa:ondrej/php
apt update
apt install -y php8.3 php8.3-fpm php8.3-cli php8.3-common \
  php8.3-mysql php8.3-pgsql php8.3-sqlite3 \
  php8.3-gd php8.3-curl php8.3-mbstring php8.3-xml \
  php8.3-zip php8.3-bcmath php8.3-intl php8.3-redis \
  php8.3-imagick php8.3-opcache
```

**Verify**: `php -v` → PHP 8.3.x

### 3. Composer (Global)

```bash
curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
composer --version
```

### 4. Node.js 20 LTS + npm

```bash
curl -fsSL https://deb.nodesource.com/setup_20.x | bash -
apt install -y nodejs
npm --version
```

### 5. MySQL 8.0

```bash
apt install -y mysql-server
mysql_secure_installation  # Set root password, remove anon users, disable remote root
```

**Create database & user**:
```sql
CREATE DATABASE autoswap CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'autoswap'@'localhost' IDENTIFIED BY 'STRONG_RANDOM_PASSWORD_HERE';
GRANT ALL PRIVILEGES ON autoswap.* TO 'autoswap'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### 6. Nginx

```bash
apt install -y nginx
systemctl enable nginx
systemctl start nginx
```

### 7. Redis (Optional - for cache/queue upgrade later)

```bash
apt install -y redis-server
systemctl enable redis-server
systemctl start redis-server
# Verify: redis-cli ping → PONG
```

### 8. Firewall

```bash
ufw allow OpenSSH
ufw allow 'Nginx Full'
ufw --force enable
ufw status
```

---

## 📦 Application Deployment (Run as deploy user)

### 1. Create Deploy User

```bash
adduser --disabled-password --gecos "" deploy
usermod -aG www-data deploy
# Add SSH key for deploy user
mkdir -p /home/deploy/.ssh
cp /root/.ssh/authorized_keys /home/deploy/.ssh/
chown -R deploy:deploy /home/deploy/.ssh
```

### 2. Deploy Code

```bash
# Switch to deploy user
su - deploy

# Create app directory
mkdir -p /var/www/autoswap
cd /var/www/autoswap

# Extract archive
tar -xzf /tmp/autoswap-deploy.tar.gz

# Copy production env
cp /tmp/.env.production .env
# EDIT .env with real values (see below)
nano .env
```

### 3. Configure `.env` (Critical - Fill All Values)

```bash
# Required changes in .env:
APP_KEY=                    # Run: php artisan key:generate
APP_URL=https://autoswap.ng
DB_DATABASE=autoswap
DB_USERNAME=autoswap
DB_PASSWORD=STRONG_RANDOM_PASSWORD_HERE
MAIL_PASSWORD=SENDGRID_API_KEY
AWS_ACCESS_KEY_ID=YOUR_AWS_KEY
AWS_SECRET_ACCESS_KEY=YOUR_AWS_SECRET
AWS_BUCKET=autoswap-production
PAYSTACK_PUBLIC_KEY=pk_live_XXXX
PAYSTACK_SECRET_KEY=sk_live_XXXX
AUTOSWAP_WHATSAPP=2348012345678
AUTOSWAP_SUPPORT_EMAIL=support@autoswap.ng
AUTOSWAP_FEATURED_PRICE=50000
AUTOSWAP_AD_COST_PER_CLICK=100
```

### 4. Install Dependencies & Optimize

```bash
# PHP dependencies
composer install --no-dev --optimize-autoloader

# Node dependencies & build
npm ci
npm run build

# Laravel setup
php artisan key:generate --force
php artisan storage:link

# Set permissions
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

# Run migrations
php artisan migrate --force

# Seed initial data (admin user, states, makes)
php artisan db:seed --class=AdminUserSeeder
php artisan db:seed --class=CarMakeSeeder
php artisan db:seed --class=StateSeeder

# Optimize for production
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
php artisan optimize
```

---

## ⚙️ Service Configuration

### 1. PHP-FPM Pool (Create `/etc/php/8.3/fpm/pool.d/autoswap.conf`)

```ini
[autoswap]
user = www-data
group = www-data
listen = /var/run/php/php8.3-fpm-autoswap.sock
listen.owner = www-data
listen.group = www-data
pm = dynamic
pm.max_children = 20
pm.start_servers = 4
pm.min_spare_servers = 2
pm.max_spare_servers = 6
pm.max_requests = 500
php_admin_value[memory_limit] = 256M
php_admin_value[upload_max_filesize] = 50M
php_admin_value[post_max_size] = 50M
request_terminate_timeout = 60s
```

```bash
systemctl restart php8.3-fpm
```

### 2. Nginx Site Config (`/etc/nginx/sites-available/autoswap`)

```nginx
# HTTP → HTTPS redirect
server {
    listen 80;
    listen [::]:80;
    server_name autoswap.ng www.autoswap.ng;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name autoswap.ng www.autoswap.ng;
    root /var/www/autoswap/public;

    # SSL (filled by certbot)
    ssl_certificate /etc/letsencrypt/live/autoswap.ng/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/autoswap.ng/privkey.pem;
    include /etc/letsencrypt/options-ssl-nginx.conf;
    ssl_dhparam /etc/letsencrypt/ssl-dhparams.pem;

    index index.php;
    charset utf-8;

    # Security headers
    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";
    add_header X-XSS-Protection "1; mode=block";
    add_header Referrer-Policy "strict-origin-when-cross-origin";
    add_header Content-Security-Policy "default-src 'self'; script-src 'self' 'unsafe-inline' https://js.paystack.co; style-src 'self' 'unsafe-inline' https://fonts.bunny.net; font-src 'self' https://fonts.bunny.net; img-src 'self' data: https:; connect-src 'self' https://api.paystack.co; frame-src https://js.paystack.co;";

    # Gzip
    gzip on;
    gzip_vary on;
    gzip_min_length 1024;
    gzip_types text/plain text/css text/xml text/javascript application/javascript application/xml application/json image/svg+xml;

    # Static assets caching
    location ~* \.(js|css|png|jpg|jpeg|gif|ico|svg|woff|woff2|webp|avif)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
        access_log off;
    }

    # Main location
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # PHP handling
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm-autoswap.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_read_timeout 60s;
        fastcgi_buffer_size 128k;
        fastcgi_buffers 4 256k;
        fastcgi_busy_buffers_size 256k;
    }

    # Deny hidden files (except well-known)
    location ~ /\.(?!well-known).* {
        deny all;
        access_log off;
        log_not_found off;
    }

    # Robots & sitemap (served dynamically by Laravel)
    location = /robots.txt { access_log off; log_not_found off; }
    location = /sitemap.xml { access_log off; log_not_found off; }

    # Error pages
    error_page 404 /index.php;
    error_page 500 502 503 504 /50x.html;
    location = /50x.html { root /usr/share/nginx/html; }

    # Logging
    access_log /var/log/nginx/autoswap-access.log;
    error_log /var/log/nginx/autoswap-error.log;
}
```

```bash
# Enable site
ln -s /etc/nginx/sites-available/autoswap /etc/nginx/sites-enabled/
rm /etc/nginx/sites-enabled/default
nginx -t && systemctl reload nginx
```

### 3. SSL Certificate (Let's Encrypt)

```bash
certbot --nginx -d autoswap.ng -d www.autoswap.ng --non-interactive --agree-tos -m admin@autoswap.ng

# Test auto-renewal
certbot renew --dry-run

# Add auto-renewal cron (certbot installs systemd timer by default)
systemctl status certbot.timer
```

### 4. Supervisor Queue Workers (`/etc/supervisor/conf.d/autoswap-queue.conf`)

```ini
[program:autoswap-queue]
command=php artisan queue:work database --sleep=3 --tries=3 --max-time=3600 --memory=256
process_name=%(program_name)s_%(process_num)02d
numprocs=2
autostart=true
autorestart=true
user=www-data
directory=/var/www/autoswap
redirect_stderr=true
stdout_logfile=/var/log/autoswap/queue.log
stdout_logfile_maxbytes=10MB
stdout_logfile_backups=5
stopwaitsecs=3600
```

```bash
mkdir -p /var/log/autoswap
chown www-data:www-data /var/log/autoswap

supervisorctl reread
supervisorctl update
supervisorctl status autoswap-queue:*
```

### 5. Scheduler Cron

```bash
# Add to /etc/cron.d/autoswap-scheduler (NOT crontab -e)
echo "* * * * * www-data cd /var/www/autoswap && php artisan schedule:run >> /dev/null 2>&1" > /etc/cron.d/autoswap-scheduler
chmod 644 /etc/cron.d/autoswap-scheduler

# Verify scheduled jobs
php artisan schedule:list
```

---

## 🗄️ Database Backup (Automated)

### Create backup script (`/usr/local/bin/autoswap-backup.sh`)

```bash
#!/bin/bash
# AutoSwap Database Backup
# Runs daily via cron

set -euo pipefail

BACKUP_DIR="/var/backups/autoswap"
DB_NAME="autoswap"
DB_USER="autoswap"
DB_PASS="YOUR_DB_PASSWORD"  # Or use .my.cnf
RETENTION_DAYS=30
DATE=$(date +%F_%H-%M-%S)

mkdir -p "$BACKUP_DIR"

# Dump
mysqldump -u"$DB_USER" -p"$DB_PASS" --single-transaction --quick --lock-tables=false "$DB_NAME" | gzip > "$BACKUP_DIR/autoswap_$DATE.sql.gz"

# Verify backup
if [ ${PIPESTATUS[0]} -eq 0 ] && [ -s "$BACKUP_DIR/autoswap_$DATE.sql.gz" ]; then
    echo "[$DATE] Backup successful: autoswap_$DATE.sql.gz"
else
    echo "[$DATE] Backup FAILED" >&2
    exit 1
fi

# Cleanup old backups
find "$BACKUP_DIR" -name "autoswap_*.sql.gz" -mtime +$RETENTION_DAYS -delete

# Optional: Upload to S3
# aws s3 cp "$BACKUP_DIR/autoswap_$DATE.sql.gz" s3://autoswap-backups/db/
```

```bash
chmod +x /usr/local/bin/autoswap-backup.sh

# Test
/usr/local/bin/autoswap-backup.sh

# Daily cron
echo "0 3 * * * root /usr/local/bin/autoswap-backup.sh" > /etc/cron.d/autoswap-backup
```

---

## 🔐 Paystack Live Webhook Configuration

In **Paystack Dashboard → Settings → Webhooks**, add:

| Webhook URL | Events |
|-------------|--------|
| `https://autoswap.ng/payment/webhook` | `charge.success`, `charge.failed` |
| `https://autoswap.ng/payment/featured/webhook` | `charge.success`, `charge.failed` |
| `https://autoswap.ng/payment/ad/webhook` | `charge.success`, `charge.failed` |

**Test each** using Paystack's "Send Test Event" button. Verify in Laravel logs:
```bash
tail -f /var/www/autoswap/storage/logs/laravel.log
```

---

## 📧 Email (SendGrid/SMTP) Setup

1. Create SendGrid account → verify domain `autoswap.ng`
2. Create API key with Mail Send permissions
3. Update `.env`:
   ```
   MAIL_MAILER=smtp
   MAIL_HOST=smtp.sendgrid.net
   MAIL_PORT=587
   MAIL_USERNAME=apikey
   MAIL_PASSWORD=SG.YOUR_API_KEY
   MAIL_FROM_ADDRESS=noreply@autoswap.ng
   MAIL_FROM_NAME="AutoSwap"
   ```

4. Test:
   ```bash
   php artisan mail:test support@autoswap.ng
   ```

---

## 📊 Monitoring & Error Tracking

### Sentry (Recommended)

```bash
# Add to composer.json require:
# "sentry/sentry-laravel": "^4.0"

# Or install:
composer require sentry/sentry-laravel

# Configure
php artisan sentry:publish --dsn=YOUR_SENTRY_DSN
```

### Uptime Monitoring

- **UptimeRobot** (free): Add `https://autoswap.ng` + `https://autoswap.ng/health`
- **BetterStack** / **Pingdom**: More features

### Log Aggregation

```bash
# Papertrail: Add in /etc/rsyslog.d/autoswap.conf
*.* @logs.papertrailapp.com:XXXXX
systemctl restart rsyslog
```

---

## 🌐 DNS Configuration

| Type | Name | Value | TTL |
|------|------|-------|-----|
| A | @ | YOUR_SERVER_IP | 300 |
| CNAME | www | autoswap.ng | 300 |
| CAA | @ | 0 issue "letsencrypt.org" | 3600 |
| TXT | @ | "v=spf1 include:sendgrid.net ~all" | 3600 |

**Enable DNSSEC** at your registrar.

---

## ✅ Pre-Launch Verification Checklist

```bash
# 1. Clear all caches
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# 2. Re-optimize
php artisan optimize

# 3. Restart queue workers
php artisan queue:restart
supervisorctl restart autoswap-queue:*

# 4. Verify scheduler
php artisan schedule:list

# 5. Run test suite (on staging or production read-replica)
php artisan test --parallel

# 6. Critical path tests (manual or automated)
curl -I https://autoswap.ng                    # 200 OK
curl -I https://autoswap.ng/sitemap.xml        # 200 OK, XML
curl -I https://autoswap.ng/robots.txt         # 200 OK, text
curl -I https://autoswap.ng/offline            # 200 OK
curl -I https://autoswap.ng/manifest.webmanifest # 200 OK, JSON

# 7. Admin pages (login as admin@example.com / password)
#    - /admin (dashboard)
#    - /admin/listings
#    - /admin/sellers
#    - /admin/users
#    - /admin/payments
#    - /admin/reports
#    - /admin/activity
#    - /admin/settings
```

---

## 🚀 Go-Live

```bash
# Final steps
php artisan optimize

# Monitor logs for 30 minutes
tail -f /var/log/nginx/autoswap-access.log
tail -f /var/www/autoswap/storage/logs/laravel.log
tail -f /var/log/autoswap/queue.log

# Announce! 🎉
```

---

## 📞 Emergency Rollback

```bash
# 1. Put in maintenance mode
php artisan down --message="Deploying update" --retry=60

# 2. Restore previous release (if using releases/)
# Or restore DB from backup
gunzip -c /var/backups/autoswap/autoswap_YYYY-MM-DD_HH-MM-SS.sql.gz | mysql -u autoswap -p autoswap

# 3. Clear caches & restart
php artisan optimize
php artisan queue:restart
supervisorctl restart autoswap-queue:*

# 4. Bring back up
php artisan up
```

---

## 📝 Post-Launch (First Week)

- [ ] Monitor error rates (Sentry)
- [ ] Check queue processing times
- [ ] Verify Paystack webhooks receiving
- [ ] Review admin activity log daily
- [ ] Check SSL grade: https://www.ssllabs.com/ssltest/analyze.html?d=autoswap.ng
- [ ] Rotate `APP_KEY` if this is a fresh deploy: `php artisan key:generate --force`
- [ ] Set up monthly dependency updates: `composer update` + test + deploy

---

**Files created:**
- `DEPLOY_SERVER.md` - This checklist
- `.env.production` - Production environment template
- `LAUNCH_CHECKLIST.md` - Full launch checklist

**Next:** Provision server, run through this checklist, go live! 🚀