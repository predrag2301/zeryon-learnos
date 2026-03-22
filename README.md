# ZERYON — LearnOS ROI & Business Impact Tracking System

> Enterprise-grade learning analytics system for WordPress + LearnDash.
> Measures training ROI, KPI impact, and cohort performance — deterministically.

---

## Overview

ZERYON is a modular WordPress plugin suite that links learning activities (courses, quizzes, learning paths) to business KPIs and computes deterministic ROI. It is built for enterprise environments with GDPR compliance, audit trails, and role-based access.

**Stack:** WordPress · LearnDash · PHP 8.0+ · MariaDB · React 18 · TypeScript · Vite

---

## Architecture

```
zeryon-core              → DI container, value objects, contracts
zeryon-data-store        → Database schema (24 tables), repositories, migrations
zeryon-event-store       → Immutable event log, outbox pattern
zeryon-bridge-learndash  → LearnDash hook integration (course/quiz/lesson events)
zeryon-ingestion         → External data pipeline (CRM, HR via CSV/API)
zeryon-job-runner        → Background job queue, state machine (no parallel runs)
zeryon-kpi-engine        → KPI definitions, snapshots, normalization (0–100 scale)
zeryon-roi-engine        → ROI = (Benefit – Cost) / Cost, attribution engine
zeryon-cohort-engine     → Trained vs. control cohort comparison
zeryon-rest-api          → 21 REST endpoints under /wp-json/zeryon/v1
zeryon-gdpr              → Erasure requests, retention policies, audit log
zeryon-dashboard         → React SaaS dashboard (served via WP Admin)
```

---

## Key Features

- **Deterministic ROI calculation** — `(Benefit – Cost) / Cost × 100`, no black-box AI
- **Before/after KPI measurement** — configurable time-lag windows (default: 30 days)
- **Cohort analysis** — trained vs. control groups, department/team segmentation
- **Weighted linear attribution** — multi-KPI influence per training
- **Idempotent processing** — safe to re-run jobs without duplicate data
- **GDPR compliant** — right to erasure, retention policies, immutable audit log
- **Role-based access** — management / team_lead / hr_ld / analyst
- **Premium React dashboard** — 6 screens, no legacy WP admin UI

---

## Plugin Activation Order

Plugins **must** be activated in this exact order:

1. `zeryon-core`
2. `zeryon-data-store` ← runs DB migrations automatically
3. `zeryon-event-store`
4. `zeryon-bridge-learndash`
5. `zeryon-ingestion`
6. `zeryon-job-runner`
7. `zeryon-kpi-engine`
8. `zeryon-roi-engine`
9. `zeryon-cohort-engine`
10. `zeryon-rest-api`
11. `zeryon-gdpr`
12. `zeryon-dashboard`

---

## Quick Start (Local)

### Requirements

- WordPress 6.x
- PHP 8.0+
- MariaDB / MySQL 8+
- LearnDash (installed, license optional for local dev)
- Node.js 18+ (for UI build only)

### Deploy to local WordPress

```bash
cd plugins
chmod +x deploy-local.sh

# MAMP
./deploy-local.sh /Applications/MAMP/htdocs/wordpress

# XAMPP
./deploy-local.sh /Applications/XAMPP/xamppfiles/htdocs/wordpress

# Valet
./deploy-local.sh ~/Sites/wordpress
```

The script builds the React UI and copies all 12 plugins.

### Assign capabilities (once)

```bash
wp eval '
$caps = ["zeryon_view_dashboard","zeryon_manage_kpi","zeryon_manage_config","zeryon_view_audit","zeryon_manage_gdpr"];
$role = get_role("administrator");
foreach($caps as $c) $role->add_cap($c);
echo "Done\n";
'
```

Then visit **WordPress Admin → ZERYON**.

Full guide: [`ZERYON-LOCAL-DEPLOYMENT.md`](./ZERYON-LOCAL-DEPLOYMENT.md)

---

## REST API

All endpoints under `/wp-json/zeryon/v1`. Auth via `X-WP-Nonce` header.

| Method | Endpoint | Purpose |
|--------|----------|---------|
| GET | `/dashboard/overview` | Top KPIs, top trainings, flags |
| GET | `/training` | Paginated training list |
| GET | `/training/{id}/roi` | ROI breakdown (cost/benefit) |
| GET | `/training/{id}/kpi-trends` | KPI deltas over time |
| GET | `/training/{id}/cohort` | Trained vs. control comparison |
| GET | `/training/{id}/correlation` | Pearson r over 12 periods |
| GET | `/ranking` | Training ranking by ROI |
| POST | `/kpi` | Create KPI definition |
| POST | `/mapping` | Link KPI → Training |
| POST | `/jobs/{type}/trigger` | Trigger background job |
| GET | `/gdpr/deletion-requests` | GDPR deletion queue |
| GET | `/audit-log` | Immutable audit trail |

---

## Database

24 tables, all prefixed `zeryon_`. Created automatically on plugin activation.

| Category | Tables |
|----------|--------|
| Core | `zeryon_users`, `zeryon_training_events` |
| Events | `zeryon_events`, `zeryon_event_outbox` |
| KPI | `zeryon_kpi_definitions`, `zeryon_kpi_mappings`, `zeryon_kpi_snapshots` |
| ROI | `zeryon_roi_results`, `zeryon_roi_cost_components`, `zeryon_roi_benefit_components`, `zeryon_recommendations` |
| Cohorts | `zeryon_cohorts`, `zeryon_cohort_members` |
| Jobs | `zeryon_jobs` |
| Ingestion | `zeryon_external_kpi_data`, `zeryon_ingestion_log`, `zeryon_cost_models` |
| Operations | `zeryon_audit_log` |
| GDPR | `zeryon_deletion_requests`, `zeryon_retention_policies` |
| Read Models | `zeryon_rm_roi_summary`, `zeryon_rm_kpi_trends`, `zeryon_rm_training_ranking`, `zeryon_rm_cohort_comparison` |

---

## UI Build

```bash
cd ui
npm install
npm run build
# Output → plugins/zeryon-dashboard/dist/dashboard.bundle.iife.js
```

The dashboard is an IIFE bundle — no module loader required. React and ReactDOM are externalized and loaded via WordPress's asset queue.

---

## Project Structure

```
├── plugins/
│   ├── zeryon-core/
│   ├── zeryon-data-store/
│   ├── zeryon-event-store/
│   ├── zeryon-bridge-learndash/
│   ├── zeryon-ingestion/
│   ├── zeryon-job-runner/
│   ├── zeryon-kpi-engine/
│   ├── zeryon-roi-engine/
│   ├── zeryon-cohort-engine/
│   ├── zeryon-rest-api/
│   ├── zeryon-gdpr/
│   ├── zeryon-dashboard/
│   └── deploy-local.sh
├── ui/
│   ├── components/          ← React TSX screens
│   ├── tokens/              ← Design token system
│   ├── ZeryonApp.tsx
│   ├── index.tsx
│   ├── vite.config.ts
│   └── package.json
├── ZERYON-ARCHITECTURE-v1.0.md
├── ZERYON-LOCAL-DEPLOYMENT.md
├── ZERYON-TESTING-STRATEGY-v1.0.md
├── ZERYON-COMPLIANCE-REVIEW-v1.0.md
└── ZERYON-DEPLOYMENT-GUIDE-v1.0.md
```

---

## Architecture Documents

| Document | Purpose |
|----------|---------|
| [`ZERYON-ARCHITECTURE-v1.0.md`](./ZERYON-ARCHITECTURE-v1.0.md) | Full system architecture spec |
| [`ZERYON-LOCAL-DEPLOYMENT.md`](./ZERYON-LOCAL-DEPLOYMENT.md) | Local dev deployment guide |
| [`ZERYON-TESTING-STRATEGY-v1.0.md`](./ZERYON-TESTING-STRATEGY-v1.0.md) | Test strategy (PHPUnit + Jest) |
| [`ZERYON-COMPLIANCE-REVIEW-v1.0.md`](./ZERYON-COMPLIANCE-REVIEW-v1.0.md) | GDPR compliance review |
| [`ZERYON-DEPLOYMENT-GUIDE-v1.0.md`](./ZERYON-DEPLOYMENT-GUIDE-v1.0.md) | Production deployment guide |

---

## Status

| Phase | Description | Status |
|-------|-------------|--------|
| 1 | Plugin scaffold + database (24 tables, 11 migrations) | ✅ Complete |
| 2 | Data ingestion + LearnDash bridge + job runner | ✅ Complete |
| 3 | KPI engine + ROI engine + cohort engine | ✅ Complete |
| 4 | REST API (21 endpoints) + GDPR + dashboard shell | ✅ Complete |
| 5 | React UI → live API integration (mock data → real) | 🔜 Next |
| 6 | Security hardening review | 🔜 Next |
| 7 | PHPUnit + Jest test suite | 🔜 Next |

---

## License

GPL v2 or later
