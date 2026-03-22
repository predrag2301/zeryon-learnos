# ZERYON Learning Analytics System
## Deployment Guide v1.0

**Date:** 2026-03-21
**System:** ZERYON ROI & Business Impact Tracking
**Target:** WordPress + LearnDash + ZERYON Plugin Suite

---

## Prerequisites

### Server Requirements
- **OS:** Linux (Debian/Ubuntu/RHEL/CentOS)
- **Web Server:** Apache with `mod_rewrite` enabled
- **PHP:** 8.0+ (strict_types mode required)
- **Database:** MariaDB 10.4+ or MySQL 8.0+
- **Disk:** 500MB minimum for plugin files + data growth (~1MB per 1,000 learning events)
- **Memory:** 2GB+ recommended for background job processing

### WordPress Requirements
- **WordPress:** 6.2 or higher
- **LearnDash:** 4.x active and configured
- **BuddyBoss:** Optional (for social features; not required for analytics)
- **Required Plugins:** None beyond ZERYON suite
- **Disabled Plugins:** None (ZERYON coexists with any active plugins)

### Database Preparation
```sql
-- Run as WordPress database user (wp-user)
-- ZERYON creates 18 tables prefixed zeryon_* (no schema prefix required)
-- Ensure InnoDB engine and utf8mb4 charset are defaults
```

**Required WordPress capabilities:**
- `manage_options` — System setup, credential management
- `view_zeryon_analytics` — Read analytics (assigned to roles during activation)
- `edit_zeryon_config` — Configure KPIs, costs, mappings
- `delete_zeryon_data` — Execute GDPR deletions

---

## Installation Order

### Step 1: Prepare Plugin Directory

```bash
# 1. SSH into WordPress server
ssh user@wp-server

# 2. Navigate to plugins directory
cd /var/www/html/wp-content/plugins  # or your WP_CONTENT_DIR

# 3. Copy all 12 ZERYON plugin directories
cp -r /path/to/zeryon-* .

# 4. Verify all plugins are present
ls -d zeryon-*
# Expected output:
# zeryon-bridge-learndash
# zeryon-cohort-engine
# zeryon-core
# zeryon-dashboard
# zeryon-data-store
# zeryon-event-store
# zeryon-gdpr
# zeryon-ingestion
# zeryon-job-runner
# zeryon-kpi-engine
# zeryon-rest-api
# zeryon-roi-engine
```

### Step 2: Activate Plugins (Exact Order Critical)

**Via WordPress Admin Dashboard:**

1. Navigate to **Plugins > Installed Plugins**
2. Activate in this exact order (each must complete before next):
   1. **ZERYON Core** — initializes DI container
   2. **ZERYON Data Store** — runs migrations, creates tables
   3. **ZERYON Event Store** — initializes event log
   4. **ZERYON Bridge LearnDash** — registers hooks
   5. **ZERYON Ingestion** — prepares external adapters
   6. **ZERYON KPI Engine** — initializes KPI services
   7. **ZERYON Cohort Engine** — initializes cohort matching
   8. **ZERYON ROI Engine** — initializes ROI calculator
   9. **ZERYON Job Runner** — initializes job scheduler
   10. **ZERYON REST API** — registers endpoints
   11. **ZERYON Dashboard** — mounts React admin page
   12. **ZERYON GDPR** — initializes deletion workflows

**Via WP-CLI (Alternative):**

```bash
wp plugin activate zeryon-core
wp plugin activate zeryon-data-store
wp plugin activate zeryon-event-store
wp plugin activate zeryon-bridge-learndash
wp plugin activate zeryon-ingestion
wp plugin activate zeryon-kpi-engine
wp plugin activate zeryon-cohort-engine
wp plugin activate zeryon-roi-engine
wp plugin activate zeryon-job-runner
wp plugin activate zeryon-rest-api
wp plugin activate zeryon-dashboard
wp plugin activate zeryon-gdpr
```

### Step 3: Verify Activation Hooks

On each plugin activation, a `MigrationRunner` executes all pending migrations. Monitor:

```bash
# Check WordPress error log for migration messages
tail -f /var/www/html/wp-content/debug.log

# Expected output (each plugin activation):
# [21-Mar-2026 10:15:32 UTC] ZERYON Data Store: Migrations executed
# [21-Mar-2026 10:15:35 UTC] ZERYON Event Store: Event tables initialized
# [21-Mar-2026 10:15:38 UTC] ZERYON Core: DI container ready
```

---

## Post-Installation Verification Checklist

Run these 10 steps to confirm ZERYON is operational:

### 1. Database Tables Created
```bash
# SSH into DB server (or use phpMyAdmin)
mysql -u wp-user -p wordpress_db

# Verify 18 ZERYON tables exist
SHOW TABLES LIKE 'zeryon_%';
```

**Expected tables:**
- `zeryon_users` — User analytics registry
- `zeryon_training_events` — Learning activity log
- `zeryon_kpi_definitions` — KPI definitions
- `zeryon_kpi_mappings` — Training→KPI mappings
- `zeryon_kpi_snapshots` — KPI measurements
- `zeryon_cohorts` — Cohort definitions
- `zeryon_roi_results` — ROI computations
- `zeryon_jobs` — Job state machine
- `zeryon_events` — Immutable event store
- `zeryon_ingestion_log` — External data audit
- `zeryon_cost_models` — Cost configuration
- `zeryon_recommendations` — Rule outputs
- `zeryon_audit_log` — Processing audit trail
- `zeryon_deletion_requests` — GDPR queue
- `zeryon_rm_roi_summary` — Dashboard read model
- `zeryon_rm_kpi_trends` — KPI trend read model
- `zeryon_rm_training_ranking` — Training rank read model
- `zeryon_rm_cohort_comparison` — Cohort comparison read model

### 2. WordPress Capabilities Registered
```bash
wp eval 'echo json_encode(wp_roles()->get_role("administrator")->capabilities, JSON_PRETTY_PRINT);' | grep zeryon
```

**Expected capabilities:**
- `manage_zeryon_options` — assigned to Admin
- `view_zeryon_analytics` — assigned to Admin, Analyst
- `edit_zeryon_config` — assigned to Admin, HR Lead
- `delete_zeryon_data` — assigned to Admin only

### 3. WP-Cron Scheduled
```bash
wp eval 'echo sprintf("WP-Cron status: %s\n", defined("DISABLE_WP_CRON") && DISABLE_WP_CRON ? "DISABLED (server cron)" : "ENABLED (background)");'
```

**Expected output:** Either "DISABLED" (recommended) or "ENABLED"

### 4. REST API Accessible
```bash
curl -s https://yoursite.local/wp-json/zeryon/v1/ \
  -H "X-WP-Nonce: $(wp eval 'echo wp_create_nonce("wp_rest");')" \
  -H "Cookie: wordpress_logged_in=..." | jq '.version'
```

**Expected output:** ZERYON API version (e.g., "1.0.0")

### 5. Event Store Initialized
```bash
wp db query "SELECT COUNT(*) as count FROM zeryon_events;"
```

**Expected output:** 0 (no events until LearnDash activity)

### 6. Dashboard Page Mounted
```bash
wp eval 'echo admin_url("admin.php?page=zeryon-dashboard");'
```

Visit the URL in a browser. You should see a React admin page (blank until KPIs configured).

### 7. Default Cost Model Created
```bash
wp eval 'echo get_option("zeryon_cost_model_default") ? "OK" : "MISSING";'
```

**Expected output:** OK

### 8. DI Container Responsive
```bash
wp eval 'do_action("zeryon_test_container"); echo "Container loaded";'
```

**Expected output:** "Container loaded" (no errors)

### 9. File Permissions Correct
```bash
# All plugin directories must be readable and writable by web server user (usually www-data)
ls -la /var/www/html/wp-content/plugins/ | grep zeryon-
```

**Expected permissions:** drwxr-xr-x (755) or drwxrwxr-x (775)

### 10. Error Log Clean
```bash
# Check last 50 lines of debug.log for ZERYON errors
tail -50 /var/www/html/wp-content/debug.log | grep -i "zeryon\|error\|fatal"
```

**Expected output:** Only activation logs, no errors

---

## Configuration

### Cost Models

Cost models define the hourly rates and content production costs used in ROI calculation. Set via REST API:

**Default Organization Cost Model (POST):**
```bash
curl -X POST https://yoursite.local/wp-json/zeryon/v1/cost-models \
  -H "X-WP-Nonce: $(wp eval 'echo wp_create_nonce("wp_rest");')" \
  -H "Content-Type: application/json" \
  -d '{
    "hourly_rate_default": 50.00,
    "hourly_rate_by_salary_band": {
      "junior": 35.00,
      "mid": 50.00,
      "senior": 85.00,
      "manager": 120.00
    },
    "content_production_cost_default": 500.00
  }'
```

**Override per Training (POST):**
```bash
curl -X POST https://yoursite.local/wp-json/zeryon/v1/trainings/{training_id}/cost-config \
  -H "X-WP-Nonce: $(wp eval 'echo wp_create_nonce("wp_rest");')" \
  -H "Content-Type: application/json" \
  -d '{
    "content_production_cost": 1000.00,
    "hourly_rate_override": 60.00
  }'
```

### KPI Definitions

Create KPI definitions (e.g., sales conversion rate, performance rating):

**Create KPI (POST):**
```bash
curl -X POST https://yoursite.local/wp-json/zeryon/v1/kpis \
  -H "X-WP-Nonce: $(wp eval 'echo wp_create_nonce("wp_rest");')" \
  -H "Content-Type: application/json" \
  -d '{
    "kpi_code": "sales_conversion_rate",
    "kpi_name": "Sales Conversion Rate",
    "unit": "percentage",
    "min_value": 0,
    "max_value": 100,
    "formula": {
      "type": "latest",
      "field": "conversion_rate"
    },
    "source_system": "crm",
    "source_field_map": {
      "conversion_rate": "conversion_rate_crm"
    },
    "monetization_factor": 500.00
  }'
```

**List KPIs (GET):**
```bash
curl -s https://yoursite.local/wp-json/zeryon/v1/kpis \
  -H "X-WP-Nonce: $(wp eval 'echo wp_create_nonce("wp_rest");')" | jq '.data[]'
```

### Training→KPI Mappings

Link trainings to KPIs with weights (sum per training = 1.0):

**Create Mapping (POST):**
```bash
curl -X POST https://yoursite.local/wp-json/zeryon/v1/trainings/{training_id}/kpi-mappings \
  -H "X-WP-Nonce: $(wp eval 'echo wp_create_nonce("wp_rest");')" \
  -H "Content-Type: application/json" \
  -d '{
    "kpi_id": "abc-123-def",
    "weight": 1.0,
    "lag_days": 30
  }'
```

**Batch Create (POST):**
```bash
curl -X POST https://yoursite.local/wp-json/zeryon/v1/trainings/{training_id}/kpi-mappings/batch \
  -H "Content-Type: application/json" \
  -d '{
    "mappings": [
      { "kpi_id": "kpi-1", "weight": 0.6, "lag_days": 30 },
      { "kpi_id": "kpi-2", "weight": 0.4, "lag_days": 45 }
    ]
  }'
```

### External Integrations

#### Generic CRM (HTTP API)

**Configure Generic API Integration (POST):**
```bash
curl -X POST https://yoursite.local/wp-json/zeryon/v1/integrations/crm \
  -H "Content-Type: application/json" \
  -d '{
    "type": "generic_api",
    "name": "MyCompany CRM",
    "base_url": "https://mycrm.local/api/v1",
    "auth_type": "bearer_token",
    "credentials": {
      "token": "sk_live_xxxxx"
    },
    "endpoints": {
      "users": "/users?filter[updated_since]={since}",
      "kpi_data": "/kpis/{user_id}"
    },
    "field_mapping": {
      "user_id_external": "id",
      "user_email": "email",
      "sales_conversions": "conversions_count"
    },
    "schedule_interval_hours": 24
  }'
```

#### CSV Import (HR Data)

**Configure CSV Integration (POST):**
```bash
curl -X POST https://yoursite.local/wp-json/zeryon/v1/integrations/hr \
  -H "Content-Type: application/json" \
  -d '{
    "type": "csv",
    "name": "HR System Monthly Export",
    "storage_path": "/var/uploads/hr_export.csv",
    "schedule_interval_hours": 168,
    "field_mapping": {
      "employee_id": "employee_id",
      "performance_rating": "rating",
      "attendance_percent": "attendance"
    }
  }'
```

Upload CSV to WordPress media library. ZERYON's scheduled job ingests it hourly/daily.

### Recommendation Thresholds

Configure rule thresholds for automatic recommendations:

**Set Thresholds (POST):**
```bash
curl -X POST https://yoursite.local/wp-json/zeryon/v1/recommendations/thresholds \
  -H "Content-Type: application/json" \
  -d '{
    "high_roi_threshold_percent": 200,
    "low_roi_threshold_percent": 0,
    "low_completion_threshold_percent": 60,
    "time_overrun_multiplier": 2.0
  }'
```

These thresholds drive the rule evaluator in `zeryon-roi-engine/RecommendationEvaluator.php`.

---

## WP-Cron Setup (Server-Side Cron Recommended)

### Disable WP-Cron Auto

By default, WordPress fires cron on every page load (slow). Disable and use server cron:

**Edit wp-config.php:**
```php
define('DISABLE_WP_CRON', true);
```

### Set Up Server Cron

**Add to crontab (run as www-data or web server user):**
```bash
# Run WP-Cron every minute
* * * * * /usr/bin/wget -q -O - https://yoursite.local/wp-cron.php?doing_wp_cron > /dev/null 2>&1
```

**Or via curl:**
```bash
* * * * * curl -s https://yoursite.local/wp-cron.php?doing_wp_cron >/dev/null 2>&1
```

**Or via WP-CLI (if PHP-CLI available):**
```bash
* * * * * /usr/bin/php /var/www/html/wp-cron.php >/dev/null 2>&1
```

### Verify Cron Running

```bash
# Check cron log (if available)
grep -i "wp-cron\|zeryon-job" /var/log/cron

# Or check database for job execution
wp eval 'echo get_option("zeryon_last_cron_exec") ?: "NOT RUN";'
```

---

## Updating ZERYON

ZERYON uses additive migrations (no rollbacks). To update:

### Update Process

1. **Backup database:**
   ```bash
   mysqldump -u wp-user -p wordpress_db > backup-$(date +%Y%m%d).sql
   ```

2. **Deactivate all ZERYON plugins:**
   ```bash
   wp plugin deactivate zeryon-core zeryon-data-store zeryon-event-store \
     zeryon-bridge-learndash zeryon-ingestion zeryon-kpi-engine \
     zeryon-cohort-engine zeryon-roi-engine zeryon-job-runner \
     zeryon-rest-api zeryon-dashboard zeryon-gdpr
   ```

3. **Replace plugin files:**
   ```bash
   cp -r /path/to/zeryon-updated-*/* /var/www/html/wp-content/plugins/
   ```

4. **Reactivate in order:**
   ```bash
   wp plugin activate zeryon-core zeryon-data-store zeryon-event-store \
     zeryon-bridge-learndash zeryon-ingestion zeryon-kpi-engine \
     zeryon-cohort-engine zeryon-roi-engine zeryon-job-runner \
     zeryon-rest-api zeryon-dashboard zeryon-gdpr
   ```

5. **Migrations auto-run** on each activation. Verify:
   ```bash
   tail -20 /var/www/html/wp-content/debug.log | grep -i migration
   ```

### Version Checking

```bash
# Check installed ZERYON version
wp eval 'echo get_option("zeryon_version");'
```

---

## Troubleshooting

### Issue 1: Missing `zeryon_*` Tables

**Symptom:** Dashboard blank; REST API returns 500 errors; `wp-content/debug.log` shows "table not found"

**Fix:**
1. Check database user has CREATE TABLE privilege:
   ```bash
   mysql -u wp-user -p -e "SHOW GRANTS FOR 'wp-user'@'localhost';" | grep -i "CREATE"
   ```
2. Re-activate `zeryon-data-store`:
   ```bash
   wp plugin deactivate zeryon-data-store
   wp plugin activate zeryon-data-store
   ```
3. Manually run migrations:
   ```bash
   wp eval 'do_action("zeryon_run_migrations");'
   ```

### Issue 2: WP-Cron Not Running

**Symptom:** ROI never computes; dashboard shows old data; `zeryon_jobs` all PENDING

**Fix:**
1. Verify DISABLE_WP_CRON setting:
   ```bash
   wp eval 'echo DISABLE_WP_CRON ? "DISABLED" : "ENABLED";'
   ```
2. Check server cron is active:
   ```bash
   crontab -l | grep wp-cron
   ```
3. Manually trigger cron:
   ```bash
   curl -s https://yoursite.local/wp-cron.php?doing_wp_cron
   ```
4. Check job execution log:
   ```bash
   wp db query "SELECT * FROM zeryon_jobs ORDER BY created_at DESC LIMIT 5;" --skip-column-names
   ```

### Issue 3: External Ingestion Failing

**Symptom:** CRM/HR data not appearing; `zeryon_ingestion_log` shows FAILED status

**Fix:**
1. Check integration credentials:
   ```bash
   wp eval 'echo json_encode(get_option("zeryon_integration_crm"), JSON_PRETTY_PRINT);'
   ```
2. Test API connectivity:
   ```bash
   curl -s -H "Authorization: Bearer TOKEN" https://crm-api.local/users | head -20
   ```
3. Review ingestion log:
   ```bash
   wp db query "SELECT * FROM zeryon_ingestion_log WHERE status='FAILED' ORDER BY created_at DESC LIMIT 5;" --table
   ```
4. Re-sync latest data:
   ```bash
   wp eval 'do_action("zeryon_run_external_ingestion");'
   ```

### Issue 4: Missing KPI Data in ROI Calculation

**Symptom:** ROI percentages missing; dashboard shows "N/A" for some trainings

**Fix:**
1. Verify KPI mappings exist:
   ```bash
   wp db query "SELECT COUNT(*) FROM zeryon_kpi_mappings WHERE is_active=1;"
   ```
2. Check KPI snapshots were taken:
   ```bash
   wp db query "SELECT COUNT(*) FROM zeryon_kpi_snapshots WHERE is_missing=0;"
   ```
3. Review audit log for exclusion reasons:
   ```bash
   wp db query "SELECT DISTINCT reason FROM zeryon_audit_log WHERE event='MISSING_KPI_SNAPSHOT' LIMIT 10;" --skip-column-names
   ```
4. Manually trigger KPI snapshot job:
   ```bash
   wp eval 'do_action("zeryon_trigger_kpi_snapshot_job");'
   ```

### Issue 5: ROI Not Computing

**Symptom:** `zeryon_roi_results` empty; dashboard ROI section blank

**Fix:**
1. Verify prerequisites:
   ```bash
   wp db query "SELECT COUNT(*) as kpi_defs FROM zeryon_kpi_definitions;
   wp db query "SELECT COUNT(*) as snapshots FROM zeryon_kpi_snapshots;
   wp db query "SELECT COUNT(*) as mappings FROM zeryon_kpi_mappings WHERE is_active=1;"
   ```
2. Check job queue:
   ```bash
   wp db query "SELECT job_type, state, error FROM zeryon_jobs WHERE job_type='roi_computation' ORDER BY created_at DESC LIMIT 5;" --table
   ```
3. Manually trigger ROI computation:
   ```bash
   wp eval 'do_action("zeryon_trigger_roi_computation_job", "all");'
   ```
4. Monitor job execution:
   ```bash
   tail -f /var/www/html/wp-content/debug.log | grep -i "roi\|error"
   ```

### Issue 6: Dashboard Blank (No Data Visible)

**Symptom:** Dashboard page loads (no JS errors) but shows no KPIs, trainings, or ROI

**Fix:**
1. Verify REST API authentication:
   ```bash
   curl -s -I https://yoursite.local/wp-json/zeryon/v1/ \
     -H "X-WP-Nonce: $(wp eval 'echo wp_create_nonce("wp_rest");')"
   ```
2. Check React app build:
   ```bash
   ls -la /var/www/html/wp-content/plugins/zeryon-dashboard/assets/js/dashboard.bundle.js
   ```
3. Inspect browser console for JS errors (F12 Developer Tools)
4. Check read models populated:
   ```bash
   wp db query "SELECT COUNT(*) FROM zeryon_rm_roi_summary;
   wp db query "SELECT COUNT(*) FROM zeryon_rm_kpi_trends;"
   ```

### Issue 7: Capability / Permission Errors

**Symptom:** Logged-in user sees "Permission Denied" on REST endpoints; dashboard shows 403 Forbidden

**Fix:**
1. Verify user role has ZERYON capabilities:
   ```bash
   wp user get {user_id} --field=roles
   wp eval 'echo json_encode(wp_roles()->get_role("analyst")->capabilities, JSON_PRETTY_PRINT);' | grep zeryon
   ```
2. Manually assign capability:
   ```bash
   wp user add-cap {user_id} view_zeryon_analytics
   ```
3. Check nonce generation:
   ```bash
   wp eval 'echo wp_create_nonce("wp_rest");'
   ```

### Issue 8: GDPR Data Request Stuck

**Symptom:** GDPR deletion request PENDING for hours; `zeryon_deletion_requests` not processed

**Fix:**
1. Check deletion queue:
   ```bash
   wp db query "SELECT id, user_id, status, created_at FROM zeryon_deletion_requests ORDER BY created_at DESC LIMIT 5;" --table
   ```
2. Review anonymization logs:
   ```bash
   wp db query "SELECT * FROM zeryon_audit_log WHERE event='USER_ANONYMIZED' ORDER BY created_at DESC LIMIT 5;" --table
   ```
3. Manually process deletion request:
   ```bash
   wp eval 'do_action("zeryon_process_deletion_request", "{request_id}");'
   ```
4. Verify user anonymized:
   ```bash
   wp db query "SELECT anonymized_at FROM zeryon_users WHERE wp_user_id={user_id};"
   ```

---

## Support & Escalation

For deployment issues:
1. Check `/var/www/html/wp-content/debug.log`
2. Verify all prerequisites (PHP 8.0+, LearnDash 4.x, MariaDB 10.4+)
3. Confirm plugin activation order (critical)
4. Review WP-Cron status (jobs won't run without it)
5. Contact system administrator with error log excerpts

---

**End of Deployment Guide v1.0**
