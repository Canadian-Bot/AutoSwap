# AutoSwap Render Deployment Guide

**Quick Start**: Deploy to Render's free tier for testing before committing to a paid server.

---

## 🎯 What You Get Free

| Service | Free Tier | Limits |
|---------|-----------|--------|
| **Web Service** | ✅ Free forever | Spins down after 15 min inactivity, 512MB RAM, shared CPU |
| **PostgreSQL** | ✅ Free 90 days | Then $7/mo, 1GB storage |
| **Redis** | ✅ Free 90 days | Then $7/mo, 25MB |
| **Background Worker** | ❌ Paid only | $7/mo (Starter) |
| **Cron Jobs** | ❌ Paid only | $7/mo (Starter) |
| **Persistent Disk** | ❌ Not on free | $0.25/GB/mo |

---

## 🚀 One-Click Deploy (Blueprint)

1. **Push to GitHub** (if not already):
   ```bash
   cd /c/xampp/htdocs/e-commerce
   git add render.yaml render-build.sh render-start.sh docker/
   git commit -m "Add Render deployment config"
   git push origin master
   ```

2. **Go to Render Dashboard**: https://dashboard.render.com

3. **New → Blueprint** → Connect your GitHub repo

4. **Select `render.yaml`** → Render will create:
   - `autoswap-db` (PostgreSQL)
   - `autoswap-web` (Web Service)

5. **Click "Apply"** → Deploy starts automatically

---

## ⚙️ Required Environment Variables (Set in Render Dashboard)

After deploy, go to **autoswap-web → Environment** and add these **secret** values:

| Key | Value | Notes |
|-----|-------|-------|
| `MAIL_PASSWORD` | `SG.xxxxx` | SendGrid API key |
| `AWS_ACCESS_KEY_ID` | `AKIA...` | For S3 file storage |
| `AWS_SECRET_ACCESS_KEY` | `xxxx` | For S3 file storage |
| `AWS_BUCKET` | `autoswap-production` | S3 bucket name |
| `PAYSTACK_PUBLIC_KEY` | `pk_live_...` | Live Paystack key |
| `PAYSTACK_SECRET_KEY` | `sk_live_...` | Live Paystack secret |
| `AUTOSWAP_WHATSAPP` | `2348012345678` | Your WhatsApp |
| `AUTOSWAP_SUPPORT_EMAIL` | `support@yourdomain.com` | Support email |
| `AUTOSWAP_SUPPORT_PHONE` | `+2348012345678` | Support phone |

> **Tip**: Use Render's "Environment Groups" to share vars between services.

---

## 🔧 Post-Deploy Setup

### 1. Paystack Webhooks
In Paystack Dashboard → Settings → Webhooks, add:
```
https://autoswap-web.onrender.com/payment/webhook
https://autoswap-web.onrender.com/payment/featured/webhook
https://autoswap-web.onrender.com/payment/ad/webhook
```
Test each with "Send Test Event".

### 2. External Scheduler (Free Tier Workaround)
Free tier has no cron. Use **GitHub Actions** or **cron-job.org** to hit scheduler endpoint:

**GitHub Actions** (`.github/workflows/scheduler.yml`):
```yaml
name: Laravel Scheduler
on:
  schedule:
    - cron: '* * * * *'  # Every minute
jobs:
  scheduler:
    runs-on: ubuntu-latest
    steps:
      - run: curl -fsS https://autoswap-web.onrender.com/api/scheduler > /dev/null
```
Create `/api/scheduler` route in `routes/web.php`:
```php
Route::get('/api/scheduler', function () {
    Artisan::call('schedule:run');
    return response('OK', 200);
})->middleware('throttle:1,1');  // Prevent abuse
```

### 3. Queue Processing (Free Tier Workaround)
No background worker on free tier. Options:
- **Upgrade to Starter** ($7/mo) for worker
- **Process synchronously** for testing: `QUEUE_CONNECTION=sync` (not recommended for production)
- **GitHub Actions** to run `queue:work` periodically

---

## 📝 Important Free Tier Limitations

| Limitation | Impact | Workaround |
|------------|--------|------------|
| **Spins down after 15 min** | First request after idle takes 10-30s | Use uptime monitor (ping every 5 min) |
| **Ephemeral filesystem** | Uploaded files lost on deploy/restart | Use S3 (`FILESYSTEM_DISK=s3`) |
| **No background worker** | Queues don't process automatically | Upgrade or use GitHub Actions |
| **No cron** | Scheduler doesn't run | External cron service |
| **512MB RAM** | Large imports may OOM | Process in chunks |
| **Shared CPU** | Slow under heavy load | Acceptable for testing |

---

## 💾 File Storage: Use S3 (Required for Production)

Free tier has **no persistent disk**. Configure S3:

1. Create AWS S3 bucket: `autoswap-production`
2. Create IAM user with `S3FullAccess` to that bucket
3. Set in Render env vars:
   ```
   FILESYSTEM_DISK=s3
   AWS_ACCESS_KEY_ID=...
   AWS_SECRET_ACCESS_KEY=...
   AWS_BUCKET=autoswap-production
   AWS_DEFAULT_REGION=us-east-1
   ```
4. Run: `php artisan storage:link` (works with S3 too)

---

## 🔄 Deploy Updates

```bash
# Local changes
git add .
git commit -m "Update feature"
git push origin master
# Render auto-deploys on push to master
```

**Manual deploy**: Dashboard → `autoswap-web` → Manual Deploy → Deploy latest commit

---

## 📊 Monitoring & Logs

- **Logs**: Dashboard → `autoswap-web` → Logs
- **Metrics**: Dashboard → `autoswap-web` → Metrics (CPU, RAM, requests)
- **Health**: `https://autoswap-web.onrender.com/up` (Laravel health endpoint)

---

## 💰 Cost Estimate (After Free Tier)

| Service | Plan | Monthly |
|---------|------|---------|
| Web Service | Starter | $7 |
| PostgreSQL | Starter | $7 |
| Background Worker | Starter | $7 |
| Cron Job | Starter | $7 |
| **Total (full production)** | | **$28/mo** |
| **Minimal (web + db only)** | | **$14/mo** |

---

## 🐛 Troubleshooting

### Build Fails
```bash
# Check build logs in Render dashboard
# Common issues:
# - Node version mismatch → Add .nvmrc with "20"
# - Composer memory → Add COMPOSER_MEMORY_LIMIT=-1 to env
# - Missing PHP extensions → Use Docker approach instead
```

### App Won't Start
```bash
# Check logs for:
# - APP_KEY not set (auto-generated on first deploy)
# - DB connection failed (check DATABASE_URL format)
# - Migrations failed (check migration files)
```

### 502 Bad Gateway
- Service still starting (wait 30s)
- Port mismatch (Render uses PORT env var, default 10000)
- PHP memory limit exceeded

### Files Disappear After Deploy
- **Expected on free tier** - filesystem is ephemeral
- **Fix**: Use S3 (`FILESYSTEM_DISK=s3`)

---

## 📋 Quick Checklist

- [ ] Push `render.yaml`, `render-build.sh`, `render-start.sh` to GitHub
- [ ] Create Blueprint in Render dashboard
- [ ] Set all secret environment variables
- [ ] Configure Paystack webhooks
- [ ] Set up external scheduler (GitHub Actions)
- [ ] Configure S3 for file storage
- [ ] Test critical paths (registration, listing, payment)
- [ ] Monitor logs for errors

---

## 🔗 Useful Links

- [Render PHP Docs](https://render.com/docs/deploy-laravel)
- [Render Blueprint Spec](https://render.com/docs/blueprint-spec)
- [Laravel on Render Guide](https://render.com/docs/deploy-laravel)
- [GitHub Actions Scheduler Example](https://github.com/marketplace/actions/laravel-scheduler)

---

**Next**: For production, upgrade to Starter plans ($14-28/mo) for background workers, cron, and no spin-down. Or use the `DEPLOY_SERVER.md` for self-hosted VPS.