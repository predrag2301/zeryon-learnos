# ZERYON Phase 4 — File Index & Quick Reference

**Date:** 2026-03-21 | **Status:** COMPLETE | **Files:** 43 | **Plugins:** 3

---

## Plugin 10: ZERYON REST API

**Output:** `/plugins/zeryon-rest-api/` (13 files)

### Core
- **`zeryon-rest-api.php`** — Main plugin file, DI registration, hooks

### Routes & Routing
- **`src/RouteRegistrar.php`** — Registers 21 endpoints under `zeryon/v1` namespace

### Middleware
- **`src/Middleware/AuthMiddleware.php`** — Capability checks via `current_user_can()`
- **`src/Middleware/RateLimiter.php`** — Transient-based rate limiting (60 reqs/min default)

### Controllers (6 files)
- **`src/Controllers/DashboardController.php`** — GET /dashboard/overview
- **`src/Controllers/TrainingController.php`** — GET /training, /ranking
- **`src/Controllers/RoiController.php`** — ROI, correlation, recommendations
- **`src/Controllers/KpiController.php`** — KPI CRUD, mappings, trends
- **`src/Controllers/CohortController.php`** — Cohort comparison data
- **`src/Controllers/ConfigController.php`** — Cost model, jobs, audit, GDPR, ingestion

### Transformers (2 files)
- **`src/Transformers/RoiTransformer.php`** — Format ROI for API response
- **`src/Transformers/KpiTrendTransformer.php`** — Group KPI trends by ID

### Response Schema
- **`src/Schemas/ResponseSchema.php`** — Unified response format: `{success, data, meta}`

---

## Plugin 11: ZERYON Dashboard

**Output:** `/plugins/zeryon-dashboard/` (22 files)

### Main Plugin
- **`zeryon-dashboard.php`** — WP admin page registration, asset enqueue, nonce injection

### React Application Entry
- **`src-react/index.tsx`** — React root creation, window.ZERYON_CONFIG interface
- **`src-react/App.tsx`** — Main app shell, view router, state management

### Layout Components (3 files)
- **`src-react/components/layout/Shell.tsx`** — Two-pane layout (sidebar + main)
- **`src-react/components/layout/Sidebar.tsx`** — Navigation with role-based visibility
- **`src-react/components/layout/Header.tsx`** — Page header bar

### Card Components (2 files)
- **`src-react/components/cards/RoiScoreCard.tsx`** — ROI display (HIGH/NORMAL/LOW)
- **`src-react/components/cards/RecommendationCard.tsx`** — Severity-coded alerts

### API & Data
- **`src-react/api/zeryonApiClient.ts`** — REST client wrapper, nonce injection
- **`src-react/hooks/useRoiData.ts`** — Custom hook for training ROI fetch
- **`src-react/hooks/useKpiTrend.ts`** — Custom hook for KPI trends fetch

### Views (6 files)
- **`src-react/views/OverviewView.tsx`** — Dashboard: top trainings, stats, flags
- **`src-react/views/TrainingDetailView.tsx`** — Detail page: 5 tabs (ROI/KPI/Cohort/Correlation/Recommendations)
- **`src-react/views/RankingView.tsx`** — Sortable training ranking table
- **`src-react/views/KpiManagementView.tsx`** — KPI config (placeholder)
- **`src-react/views/CohortView.tsx`** — Cohort analysis (placeholder)
- **`src-react/views/ConfigView.tsx`** — System configuration (placeholder)

### Build Configuration (3 files)
- **`package.json`** — Dependencies: React 18, TypeScript, Webpack
- **`tsconfig.json`** — Compiler options, ES2020 target, strict mode
- **`webpack.config.js`** — Bundle config, entry: index.tsx → assets/js/dashboard.bundle.js

### Styles & Assets
- **`assets/css/dashboard.css`** — Admin UI overrides, color variables, CSS reset
- **`assets/js/.gitkeep`** — Placeholder for webpack output

---

## Plugin 12: ZERYON GDPR

**Output:** `/plugins/zeryon-gdpr/` (6 files)

### Core Plugin
- **`zeryon-gdpr.php`** — Main plugin file, activation hooks, DI registration

### Services (5 files)

#### Deletion & Anonymization
- **`src/DeletionRequestService.php`** — Create + process GDPR deletion requests
  - `createRequest(wpUserId)` → Returns request ID
  - `processRequest(requestId)` → State machine: pending → processing → completed/failed

- **`src/AnonymizationEngine.php`** — Deterministic cascading user anonymization
  - `anonymize(zeryonUserId)` → 7-table cascade in transaction
  - `generateAnonymizedToken(zeryonUserId)` → Deterministic `anon_` + SHA256 hash

#### Retention & Compliance
- **`src/RetentionPolicyService.php`** — Data retention enforcement
  - `enforce()` → Runs cleanup job (deletes rows older than retention_days)
  - `getDefaultPolicies()` → Hardcoded defaults (5/7/1 years)
  - `seedDefaultPolicies()` → Populate on plugin activation

#### Consent & Audit
- **`src/ConsentTracker.php`** — WP usermeta-based consent tracking
  - `recordConsent(wpUserId, purpose, granted)`
  - `hasConsent(wpUserId, purpose)` → Boolean
  - `revokeConsent(wpUserId, purpose)`

- **`src/GdprAuditLog.php`** — GDPR operation audit trail
  - `log(operation, entityId, details)` → Writes to zeryon_audit_log

---

## Helper File

**Output:** `/plugins/zeryon-activator.php` (1 file)

### Capability Registration
- **`zeryon-activator.php`** — Central WP capability setup
  - Registers 5 capabilities: view_dashboard, manage_kpi, manage_config, view_audit, manage_gdpr
  - Creates 4 custom roles: management, teamlead, hr_ld, analyst
  - Assigns capabilities per role

---

## Documentation

**Output:** `/PHASE-4-IMPLEMENTATION-SUMMARY.md` (comprehensive technical reference)
**Output:** `/PHASE-4-INDEX.md` (this file)

---

## Quick Navigation

### By File Type

#### PHP Files (35 total)
- REST API: 13 files
- Dashboard: 1 file (main plugin)
- GDPR: 5 files + 1 main
- Helper: 1 file
- Existing plugins: 14 files

#### TypeScript/React Files (15 total)
- Entry: 1 file (index.tsx)
- App: 1 file (App.tsx)
- Layout: 3 files
- Cards: 2 files
- API: 1 file
- Hooks: 2 files
- Views: 6 files

#### Configuration Files (3 total)
- package.json
- tsconfig.json
- webpack.config.js

#### Build Assets
- dashboard.css (1 file)
- .gitkeep stub (1 file)

---

## Endpoint Reference

### Dashboard
- **GET** `/zeryon/v1/dashboard/overview` — Top trainings, stats, critical flags

### Training
- **GET** `/zeryon/v1/training` — List trainings (paginated, filterable)
- **GET** `/zeryon/v1/ranking` — Ranked trainings by ROI

### ROI & Analysis
- **GET** `/zeryon/v1/training/{id}/roi` — ROI calculation + cost/benefit breakdown
- **GET** `/zeryon/v1/training/{id}/kpi-trends` — KPI deltas over time
- **GET** `/zeryon/v1/training/{id}/cohort` — Trained vs control cohort
- **GET** `/zeryon/v1/training/{id}/correlation` — Pearson r correlations
- **GET** `/zeryon/v1/training/{id}/recommendations` — Active recommendations

### KPI Management
- **GET** `/zeryon/v1/kpi` — List KPI definitions
- **POST** `/zeryon/v1/kpi` — Create KPI definition
- **PUT** `/zeryon/v1/kpi/{id}` — Update KPI definition
- **GET** `/zeryon/v1/kpi/{id}/mappings` — Training mappings for KPI
- **POST** `/zeryon/v1/mapping` — Create training mapping
- **PUT** `/zeryon/v1/mapping/{id}` — Update mapping
- **DELETE** `/zeryon/v1/mapping/{id}` — Delete mapping

### Configuration
- **GET** `/zeryon/v1/config/cost-model` — Active cost model
- **PUT** `/zeryon/v1/config/cost-model` — Update cost model
- **POST** `/zeryon/v1/jobs/trigger-roi/{training_id}` — Trigger ROI job
- **GET** `/zeryon/v1/audit-log` — Paginated audit log
- **POST** `/zeryon/v1/gdpr/erasure` — Create deletion request
- **GET** `/zeryon/v1/ingestion/status` — Last ingestion status

---

## Capability Requirements

| Capability | Purpose | Used By |
|------------|---------|---------|
| `zeryon_view_dashboard` | Read dashboards, reports | Management, Team Leads, HR/L&D, Analysts |
| `zeryon_manage_kpi` | Create/update KPIs and mappings | HR/L&D, Analysts |
| `zeryon_manage_config` | Cost models, jobs, config | Administrators, Analysts |
| `zeryon_view_audit` | Access audit log | Administrators, Analysts |
| `zeryon_manage_gdpr` | GDPR erasure requests | Administrators |

---

## Database Tables Involved

### Read Models (for dashboard)
- `zeryon_rm_roi_summary` — Training ROI aggregates
- `zeryon_rm_training_ranking` — Ranked trainings
- `zeryon_rm_kpi_trends` — KPI time-series
- `zeryon_rm_cohort_comparison` — Cohort deltas
- `zeryon_rm_correlation_summary` — Correlation values

### Transactional
- `zeryon_kpi_definitions` — KPI specs
- `zeryon_kpi_mappings` — Training→KPI links
- `zeryon_roi_results` — Computed ROI per training
- `zeryon_roi_cost_components` — Cost breakdown
- `zeryon_roi_benefit_components` — Benefit breakdown

### GDPR & Audit
- `zeryon_deletion_requests` — GDPR deletion workflow
- `zeryon_audit_log` — All operations (including GDPR)
- `zeryon_retention_policies` — Data retention config
- `zeryon_users` — Pseudonymized user mapping
- `zeryon_training_events` — Anonymizable events
- `zeryon_kpi_snapshots` — Anonymizable snapshots
- `zeryon_cohort_members` — Anonymizable cohort data
- `zeryon_external_kpi_data` — Anonymizable external data

---

## Build Instructions

### React Dashboard

```bash
cd plugins/zeryon-dashboard

# Install dependencies
npm install

# Build for production
npm run build

# Or watch mode for development
npm run dev
```

Output: `assets/js/dashboard.bundle.js`

---

## Deployment Checklist

- [ ] All 12 ZERYON plugins installed in wp-content/plugins/
- [ ] Database schema from `zeryon-data-store` applied
- [ ] `zeryon-activator.php` loaded (capabilities registered)
- [ ] React dashboard built: `npm run build`
- [ ] REST API tested with curl/Postman
- [ ] Dashboard views tested in admin panel
- [ ] GDPR deletion request tested end-to-end
- [ ] Audit log verified for all operations
- [ ] Weekly retention job scheduled
- [ ] Database backups confirmed
- [ ] Performance baseline established (<500ms API responses)

---

## Architecture Layers Completed

1. ✅ **Platform Layer** — WordPress core, LearnDash, BuddyBoss
2. ✅ **Integration Layer** — zeryon-bridge-learndash, zeryon-core
3. ✅ **Infrastructure Layer** — zeryon-data-store, zeryon-ingestion
4. ✅ **Domain Layer** — zeryon-event-store, zeryon-job-runner, zeryon-gdpr
5. ✅ **Application Layer** — zeryon-kpi-engine, zeryon-roi-engine, zeryon-cohort-engine
6. ✅ **Presentation Layer** — **zeryon-rest-api** (Phase 4), **zeryon-dashboard** (Phase 4)

---

## Key Design Decisions

| Decision | Rationale |
|----------|-----------|
| REST API under `zeryon/v1` | Enables versioning, clear namespace |
| React 18 + TypeScript strict | Type safety, modern patterns, maintainability |
| Dark SaaS theme | Premium appearance, Anthropic design guidelines |
| Deterministic anonymization | Idempotent GDPR erasure (safe retries) |
| Transactional anonymization | All-or-nothing anonymization (no partial failures) |
| Read models for dashboard | Sub-100ms queries (pre-aggregated data) |
| Nonce-based authentication | Native WordPress security |
| Capability-based authorization | Fine-grained RBAC |
| Audit logging on all ops | Full traceability, compliance |
| No black-box AI | Rule-based recommendations only |

---

## Post-Phase 4 Work (Phase 5)

1. **Build React:** `npm run build`
2. **Database migrations:** Apply schema
3. **Capability registration:** Include activator
4. **REST validation:** Test all 21 endpoints
5. **E2E testing:** Dashboard views
6. **GDPR workflow:** Deletion request end-to-end
7. **Performance testing:** API latency, React rendering
8. **Load testing:** Concurrent users
9. **Security audit:** SQL injection, auth bypass, CSRF
10. **Production deployment:** Staging → live

---

## Support Resources

- **Architecture spec:** ZERYON-ARCHITECTURE-v1.0.md
- **Implementation summary:** PHASE-4-IMPLEMENTATION-SUMMARY.md
- **Code patterns:** Review existing plugins (1-9) for established conventions
- **Database schema:** zeryon-data-store/src/Migrations/
- **API documentation:** Use REST routes as self-documenting source

---

**ZERYON PHASE 4 COMPLETE**
