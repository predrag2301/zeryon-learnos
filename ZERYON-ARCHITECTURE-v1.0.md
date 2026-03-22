# ZERYON — ROI & Business Impact Tracking System
## Full Architecture Specification v1.0

**Date:** 2026-03-21
**Mode:** ZERYON FULL
**Status:** IMPLEMENTATION-READY
**Handoff Target:** Claude Code
**Review Target:** Review Agent (ChatGPT)

---

## SECTION 1 — SUMMARY

ZERYON is a deterministic, GDPR-compliant learning analytics system built as a WordPress plugin suite. It captures learning activity events from LearnDash, ingests KPI data from external systems (CRM, HR), and computes time-windowed, attribution-weighted ROI per training program.

All computation is deterministic and reproducible. No black-box AI. No WP DB dependency for analytics. All domain logic lives in isolated custom plugins. The system produces a premium SaaS management dashboard and a REST API consumed by that dashboard.

---

## SECTION 2 — BUSINESS VALUE

| Value Driver | Mechanism |
|---|---|
| Prove learning ROI to management | `ROI = (KPI Delta Monetized − Training Cost) / Training Cost` per program |
| Identify high-performing programs | Rule-based ranking engine with configurable thresholds |
| Flag underperforming programs | Rule-based recommendation engine with audit trail |
| Enable data-driven L&D investment | Cohort comparison, before/after measurement, trend visualization |
| Satisfy compliance requirements | GDPR-safe pseudonymization, data retention, deletion workflows |
| Support enterprise-scale operations | Idempotent pipeline, background processing, isolated analytics DB |

---

## SECTION 3 — ROLES & ACTORS

| Actor | System Role | Access Level |
|---|---|---|
| Management | View ROI dashboards, ranking, trends | Read: aggregated ROI, top-level KPIs, program ranking |
| Team Lead | View team-level KPI change, cohort comparison | Read: team-scoped analytics, cohort views |
| HR / L&D | Manage KPI definitions, training mappings, cost models | Read+Write: KPI config, mapping, cost settings |
| Analyst | Access full analytics, export, correlation data | Read: all data, export enabled |
| System | Automated analytics engine | Internal: event processing, computation jobs |
| WordPress Admin | Plugin configuration, integration credentials | Full: plugin settings, API key management |

---

## SECTION 4 — FUNCTIONAL REQUIREMENTS

### FR-01 KPI Linking
- Map one training (course, program, learning path) to one or more KPIs
- Each mapping has a numeric weight (0.0–1.0), sum of weights per training must equal 1.0
- KPI definitions are versioned; changes create a new version, old versions remain for historical calculations
- KPI formula is deterministic (addition, subtraction, ratio — no statistical inference)

### FR-02 Before/After Measurement
- Snapshot KPI value per user/cohort at `training_completion_date − baseline_offset` (configurable, default: value at enrollment)
- Snapshot KPI value per user/cohort at `training_completion_date + lag_window` (configurable, default: 30 days)
- Comparison: `delta = post_value − baseline_value`
- All snapshots are stored immutably

### FR-03 Cohort Analysis
- Define cohorts by: department, team, training enrollment, custom tag
- Trained cohort: users who completed the training
- Control cohort: users matching same department/team filter who did NOT complete the training in the same period
- Matched cohort rule: same department + same seniority tier (salary band) + enrollment window within ±14 days
- Comparison: mean KPI delta trained cohort vs mean KPI delta control cohort

### FR-04 Correlation Analysis
- Compute Pearson correlation coefficient (r) between:
  - training completion rate (per cohort, per period) and KPI delta
  - training time spent (hours) and KPI delta
- Formula is explicit and reproducible (standard Pearson r formula, no library abstraction)
- Output: r value (−1 to +1), sample size n, computed at specific date

### FR-05 ROI Calculation
- Formula: `ROI = (total_benefit − total_cost) / total_cost`
- `total_cost = training_time_cost + content_production_cost`
  - `training_time_cost = SUM(time_spent_hours × hourly_rate) per learner`
  - `content_production_cost` = configurable fixed value per training
  - `hourly_rate` = configurable per salary band or per user
- `total_benefit = SUM(kpi_delta × monetization_factor × attribution_weight) per KPI per user`
  - `monetization_factor` = configurable EUR value per KPI unit change (e.g., 1 sales conversion = €500)
  - `attribution_weight` = weight from training→KPI mapping
- ROI stored per training, per period, per cohort

### FR-06 Management Dashboard
- ROI per training (sortable, filterable by period, department)
- KPI trend chart (time-series per KPI per training)
- Cohort comparison view (trained vs control, delta bars)
- Training ranking by ROI score (descending)
- All views are read-only for Management role

### FR-07 Recommendation Engine (Rule-Based)
- High ROI flag: `ROI > org_high_roi_threshold` (configurable, default: 200%)
- Low performance flag: `ROI < org_low_roi_threshold` (configurable, default: 0%)
- Optimization suggestion rules:
  - If `completion_rate < 60%` AND `ROI > 100%`: suggest "Improve completion to increase ROI"
  - If `time_spent > expected_duration × 2`: suggest "Review course length — over-time detected"
  - If `kpi_delta < 0` for mapped KPI: suggest "Review training content — negative KPI impact"
- All rules are stored as configurable rule records (not hardcoded)

### FR-08 Enterprise Extensions
- Multi-KPI weighting per training (covered in FR-01)
- Time-delayed effect modeling: configurable lag window per training→KPI mapping (default: 30 days)
- External CRM integration: ingests sales/conversion KPI data
- External HR integration: ingests performance rating, attendance KPI data

---

## SECTION 5 — NON-FUNCTIONAL REQUIREMENTS

| Requirement | Specification |
|---|---|
| Determinism | All calculations produce identical output for identical input |
| Idempotency | Re-running any job against existing data produces same result, no duplicates |
| GDPR | Pseudonymized user IDs, configurable retention, right-to-erasure cascade |
| Isolation | Analytics DB tables are in WP DB but prefixed `zeryon_` with no FK to `wp_` tables |
| Performance | Dashboard API responses < 500ms (with read models); batch jobs run off peak hours |
| Recoverability | All jobs are resumable; failed jobs set state = FAILED with error log |
| Auditability | Every computation creates an audit log entry with input hash and output |
| Scalability | Supports up to 50,000 users, 1,000 trainings, 100 KPI definitions |
| No parallel conflicts | Job state machine enforces single execution per job type |
| No WP DB dependency | Analytics queries only touch `zeryon_*` tables |

---

## SECTION 6 — ARCHITECTURE OVERVIEW

### 6.1 Trust Zones

```
┌─────────────────────────────────────────────────────────────────┐
│  ZONE A — WordPress Platform                                     │
│  Tables: wp_* (users, posts, meta, options)                      │
│  Owners: WordPress Core, LearnDash, BuddyBoss                   │
│  Access: READ ONLY by ZERYON bridge (hook listeners)            │
│  Trust level: EXTERNAL READ SOURCE                               │
└──────────────────────────┬──────────────────────────────────────┘
                           │ Events only (no direct DB query)
┌──────────────────────────▼──────────────────────────────────────┐
│  ZONE B — ZERYON Analytics Engine                                │
│  Tables: zeryon_* (all analytics, events, KPIs, ROI)            │
│  Owners: ZERYON plugin suite                                     │
│  Access: READ+WRITE by ZERYON services only                      │
│  Trust level: AUTHORITATIVE for analytics                        │
└──────────────────────────┬──────────────────────────────────────┘
                           │ Push via adapter (no pull from external)
┌──────────────────────────▼──────────────────────────────────────┐
│  ZONE C — External Systems                                       │
│  Systems: CRM (Salesforce/HubSpot/custom), HR (SAP/BambooHR)   │
│  Access: ZERYON ingestion adapter pulls via API/CSV/webhook     │
│  Trust level: UNTRUSTED INPUT — validated on ingestion          │
└─────────────────────────────────────────────────────────────────┘
```

### 6.2 Layer Model

```
┌─────────────────────────────────────────────────────────────────┐
│  PRESENTATION LAYER                                              │
│  zeryon-dashboard (React SaaS UI, WordPress admin page mount)   │
│  zeryon-rest-api (REST endpoints, auth, response formatting)    │
├─────────────────────────────────────────────────────────────────┤
│  APPLICATION LAYER                                               │
│  zeryon-kpi-engine   zeryon-roi-engine   zeryon-cohort-engine   │
│  zeryon-recommendation-engine (embedded in roi-engine)          │
├─────────────────────────────────────────────────────────────────┤
│  DOMAIN LAYER                                                    │
│  zeryon-event-store  zeryon-job-runner   zeryon-gdpr            │
├─────────────────────────────────────────────────────────────────┤
│  INFRASTRUCTURE LAYER                                            │
│  zeryon-data-store (all DB schema, migrations, repositories)    │
│  zeryon-ingestion (external adapters, validation, pipeline)     │
├─────────────────────────────────────────────────────────────────┤
│  INTEGRATION LAYER                                               │
│  zeryon-bridge-learndash (WP hooks → ZERYON events)             │
│  zeryon-core (DI container, config, shared types, bootstrap)    │
└─────────────────────────────────────────────────────────────────┘
```

### 6.3 Data Flow

```
LearnDash (WP hooks)
  → zeryon-bridge-learndash
    → zeryon-event-store (write immutable event)
      → zeryon-job-runner (trigger async computation)
        → zeryon-kpi-engine (compute KPI snapshots)
        → zeryon-cohort-engine (update cohort state)
        → zeryon-roi-engine (compute ROI, recommendations)
          → zeryon-data-store (write aggregates + read models)
            → zeryon-rest-api (serve read models to dashboard)
              → zeryon-dashboard (React UI)

External (CRM/HR)
  → zeryon-ingestion (validate + normalize)
    → zeryon-event-store (write ingestion event)
      → [same pipeline as above]
```

---

## SECTION 7 — RESOLVED UNKNOWNS (ASSUMPTIONS)

| Unknown | Resolution | Status |
|---|---|---|
| KPI normalization method | Min-max normalization to 0–100 scale per KPI type. Formula: `normalized = ((raw − kpi_min) / (kpi_max − kpi_min)) × 100`. `kpi_min` and `kpi_max` are configurable per KPI definition. Raw values are always stored; normalized values are computed at read time | **ASSUMED** |
| Time lag default | Configurable per training→KPI mapping. Default value: 30 days. Range: 0–365 days. Stored as `lag_days INTEGER` in `zeryon_kpi_mappings` | **ASSUMED** |
| Missing KPI data | Any user with no KPI snapshot in the measurement window is excluded from ROI calculation. Exclusion is recorded in `zeryon_audit_log` with reason `MISSING_KPI_SNAPSHOT`. Exclusion count is surfaced in dashboard | **ASSUMED** |
| Attribution model | Weighted linear attribution. `training_attribution = kpi_delta × mapping_weight`. Multiple trainings can map to same KPI; weights are independent and do not need to sum to 1.0 across trainings (only within one training's KPI mappings). Each training's attribution is computed independently | **ASSUMED** |
| Cost calculation | Configurable cost model per organization stored in `zeryon_cost_models`. Fields: `hourly_rate_default` (EUR), `hourly_rate_by_salary_band` (JSON), `content_production_cost_default` (EUR per training). Per-training override available in `zeryon_training_config` | **ASSUMED** |
| Correlation method | Pearson r computed from paired samples: (completion_rate_per_period, mean_kpi_delta_per_period). Minimum sample size: 5 pairs. Below minimum, output is NULL with audit log warning | **ASSUMED** |
| Cohort matching rule | Exact match on: department + salary band. Enrollment window overlap: ±14 days. If no control cohort match exists, trained-only analysis proceeds with audit log note | **ASSUMED** |

---

## SECTION 8 — PLUGIN / MODULE STRUCTURE

### 8.1 `zeryon-core`
**Owner:** Infrastructure team
**Data responsibility:** None (stateless bootstrap)
**Boundaries:** No DB writes. Provides: DI container, config loader, shared value objects, WordPress bootstrap hooks, plugin dependency checker.

```
zeryon-core/
├── zeryon-core.php                    # Plugin header + bootstrap
├── src/
│   ├── Container/
│   │   └── ZeryonContainer.php        # PSR-11 compatible DI container
│   ├── Config/
│   │   └── ZeryonConfig.php           # Reads wp_options zeryon_* keys
│   ├── ValueObjects/
│   │   ├── UserId.php                 # Wraps analytics UUID (not WP ID)
│   │   ├── TrainingId.php             # Wraps training reference
│   │   ├── KpiId.php
│   │   └── Period.php                 # start_date + end_date + lag_days
│   ├── Contracts/
│   │   ├── EventInterface.php
│   │   ├── RepositoryInterface.php
│   │   └── JobInterface.php
│   └── Bootstrap/
│       └── PluginLoader.php           # Checks dependency order, fires init hooks
└── tests/
    └── Unit/
```

### 8.2 `zeryon-bridge-learndash`
**Owner:** Integration layer
**Data responsibility:** Translates WP/LearnDash events into ZERYON domain events. No analytics storage.
**Boundaries:** READ from WP DB (via WP API and LD functions only, never raw SQL). WRITE to zeryon-event-store via interface only. Never queries zeryon_* tables directly.

```
zeryon-bridge-learndash/
├── zeryon-bridge-learndash.php
├── src/
│   ├── Hooks/
│   │   ├── CourseCompletionHook.php   # learndash_course_completed
│   │   ├── LessonCompletionHook.php   # learndash_lesson_completed
│   │   ├── QuizCompletionHook.php     # learndash_quiz_completed
│   │   ├── CourseEnrollmentHook.php   # learndash_user_enrolled
│   │   └── TimeTrackingHook.php       # learndash_update_lesson_progress
│   ├── Mappers/
│   │   ├── CourseEventMapper.php      # Maps LD data → ZERYON event payload
│   │   └── UserMapper.php             # Maps WP user ID → zeryon_user UUID
│   └── Events/
│       ├── CourseCompletedEvent.php
│       ├── LessonCompletedEvent.php
│       ├── QuizCompletedEvent.php
│       ├── UserEnrolledEvent.php
│       └── LearningTimeRecordedEvent.php
└── tests/
```

### 8.3 `zeryon-data-store`
**Owner:** Infrastructure layer
**Data responsibility:** ALL zeryon_* table definitions, migrations, and repository implementations.
**Boundaries:** Only plugin that writes DDL. All other plugins use repositories defined here. No business logic.

```
zeryon-data-store/
├── zeryon-data-store.php
├── src/
│   ├── Migrations/
│   │   ├── Migration_001_CoreSchema.php
│   │   ├── Migration_002_EventStore.php
│   │   ├── Migration_003_KpiEngine.php
│   │   ├── Migration_004_RoiEngine.php
│   │   ├── Migration_005_CohortEngine.php
│   │   └── MigrationRunner.php
│   ├── Repositories/
│   │   ├── UserRepository.php
│   │   ├── TrainingRepository.php
│   │   ├── KpiDefinitionRepository.php
│   │   ├── KpiSnapshotRepository.php
│   │   ├── KpiMappingRepository.php
│   │   ├── TrainingEventRepository.php
│   │   ├── RoiResultRepository.php
│   │   ├── CohortRepository.php
│   │   ├── JobStateRepository.php
│   │   ├── AuditLogRepository.php
│   │   ├── IngestionLogRepository.php
│   │   ├── CostModelRepository.php
│   │   └── RecommendationRepository.php
│   └── QueryBuilders/
│       ├── RoiQueryBuilder.php
│       ├── CohortQueryBuilder.php
│       └── KpiTrendQueryBuilder.php
└── tests/
```

### 8.4 `zeryon-event-store`
**Owner:** Domain layer
**Data responsibility:** Immutable event log (`zeryon_events`). Outbox table (`zeryon_event_outbox`).
**Boundaries:** WRITE only to `zeryon_events` and `zeryon_event_outbox`. No event mutation. No deletion (except GDPR cascade — anonymize, not delete).

```
zeryon-event-store/
├── zeryon-event-store.php
├── src/
│   ├── EventStore.php                 # append() method only — no update/delete
│   ├── OutboxProcessor.php            # Polls outbox, dispatches to consumers
│   ├── EventSerializer.php            # JSON serialization with schema version
│   ├── EventTypes.php                 # Constants for all event type strings
│   └── Consumers/
│       ├── KpiSnapshotConsumer.php    # Triggers KPI snapshot on completion events
│       ├── CohortUpdateConsumer.php   # Updates cohort membership on enrollment
│       ├── RoiTriggerConsumer.php     # Schedules ROI job after lag window
│       └── IngestionConsumer.php      # Processes external data events
└── tests/
```

### 8.5 `zeryon-ingestion`
**Owner:** Infrastructure layer
**Data responsibility:** `zeryon_ingestion_log`, `zeryon_external_kpi_data`.
**Boundaries:** WRITE to ingestion tables and event store. READ from external APIs/CSV. Never reads WP user data directly.

```
zeryon-ingestion/
├── zeryon-ingestion.php
├── src/
│   ├── Adapters/
│   │   ├── CrmAdapter.php             # Abstract base
│   │   ├── SalesforceCrmAdapter.php
│   │   ├── HubspotCrmAdapter.php
│   │   ├── GenericApiCrmAdapter.php
│   │   ├── HrAdapter.php              # Abstract base
│   │   ├── BambooHrAdapter.php
│   │   ├── SapHrAdapter.php
│   │   └── CsvHrAdapter.php
│   ├── Pipeline/
│   │   ├── IngestionPipeline.php      # Orchestrate: fetch → validate → normalize → store
│   │   ├── DataValidator.php          # Schema + range validation
│   │   ├── DataNormalizer.php         # Maps external field names to ZERYON fields
│   │   └── IdempotencyChecker.php     # Hash-based dedup on ingestion
│   └── Config/
│       └── IntegrationConfigSchema.php
└── tests/
```

### 8.6 `zeryon-kpi-engine`
**Owner:** Application layer
**Data responsibility:** `zeryon_kpi_definitions`, `zeryon_kpi_snapshots`, `zeryon_kpi_mappings`.
**Boundaries:** Reads events. Computes and writes KPI snapshots. Does not compute ROI.

```
zeryon-kpi-engine/
├── zeryon-kpi-engine.php
├── src/
│   ├── KpiDefinitionService.php       # CRUD for KPI definitions (versioned)
│   ├── KpiMappingService.php          # Manage training→KPI mappings + weights
│   ├── KpiSnapshotService.php         # Take snapshots at baseline and post-lag
│   ├── KpiNormalizer.php              # min-max 0–100 normalization
│   ├── KpiFormulaEvaluator.php        # Evaluates deterministic KPI formulas
│   ├── KpiDeltaCalculator.php         # post_snapshot − baseline_snapshot
│   └── Models/
│       ├── KpiDefinition.php
│       ├── KpiSnapshot.php
│       └── KpiMapping.php
└── tests/
```

### 8.7 `zeryon-roi-engine`
**Owner:** Application layer
**Data responsibility:** `zeryon_roi_results`, `zeryon_roi_cost_components`, `zeryon_recommendations`.
**Boundaries:** Reads KPI snapshots, training events, cost models. Computes and writes ROI results. Contains recommendation rule evaluator.

```
zeryon-roi-engine/
├── zeryon-roi-engine.php
├── src/
│   ├── RoiCalculationService.php      # Main orchestrator
│   ├── CostCalculator.php             # time_cost + content_cost per training
│   ├── BenefitCalculator.php          # KPI delta × monetization × attribution
│   ├── AttributionEngine.php          # Weighted linear attribution per KPI mapping
│   ├── CorrelationCalculator.php      # Pearson r (no external library)
│   ├── RecommendationEvaluator.php    # Rule-based flag + suggestion engine
│   └── Models/
│       ├── RoiResult.php
│       ├── CostComponent.php
│       ├── BenefitComponent.php
│       └── Recommendation.php
└── tests/
```

### 8.8 `zeryon-cohort-engine`
**Owner:** Application layer
**Data responsibility:** `zeryon_cohorts`, `zeryon_cohort_members`.
**Boundaries:** Reads user/training/team data from event store. Computes and writes cohort definitions. Does not compute ROI.

```
zeryon-cohort-engine/
├── zeryon-cohort-engine.php
├── src/
│   ├── CohortDefinitionService.php    # Create/manage cohort definitions
│   ├── CohortMatcher.php              # Deterministic trained vs control matching
│   ├── CohortSnapshotService.php      # Aggregate KPI deltas per cohort
│   └── Models/
│       ├── Cohort.php
│       └── CohortMember.php
└── tests/
```

### 8.9 `zeryon-job-runner`
**Owner:** Domain layer
**Data responsibility:** `zeryon_jobs`.
**Boundaries:** Reads job queue. Executes registered job handlers. Enforces single-execution state machine. Uses WP-Cron for scheduling.

```
zeryon-job-runner/
├── zeryon-job-runner.php
├── src/
│   ├── JobDispatcher.php              # Creates job records, enforces state machine
│   ├── JobExecutor.php                # Runs job handler, catches exceptions
│   ├── JobScheduler.php               # WP-Cron integration
│   ├── StateMachine.php               # PENDING→RUNNING→DONE/FAILED transitions
│   ├── Jobs/
│   │   ├── KpiSnapshotJob.php         # Triggered after enrollment
│   │   ├── RoiComputationJob.php      # Triggered after lag window
│   │   ├── CohortRebuildJob.php       # Triggered after new enrollment batch
│   │   ├── ExternalIngestionJob.php   # Scheduled daily
│   │   └── ReadModelRefreshJob.php    # Refreshes dashboard read models
│   └── Registry/
│       └── JobRegistry.php            # Maps job_type string → handler class
└── tests/
```

### 8.10 `zeryon-rest-api`
**Owner:** Presentation layer
**Data responsibility:** None (read-only from read models).
**Boundaries:** Serves HTTP responses. No direct DB writes. Authentication via WordPress nonce + capability check. All responses from `zeryon_read_*` tables only.

```
zeryon-rest-api/
├── zeryon-rest-api.php
├── src/
│   ├── RouteRegistrar.php             # Registers all REST routes
│   ├── Middleware/
│   │   ├── AuthMiddleware.php         # WP nonce + role check
│   │   └── RateLimiter.php            # Per-user, per-endpoint rate limiting
│   ├── Controllers/
│   │   ├── RoiController.php
│   │   ├── KpiController.php
│   │   ├── CohortController.php
│   │   ├── TrainingController.php
│   │   ├── DashboardController.php
│   │   ├── RecommendationController.php
│   │   └── ConfigController.php
│   ├── Transformers/
│   │   ├── RoiTransformer.php
│   │   ├── KpiTrendTransformer.php
│   │   └── CohortTransformer.php
│   └── Schemas/
│       └── ResponseSchema.php         # Typed response envelopes
└── tests/
```

### 8.11 `zeryon-dashboard`
**Owner:** Presentation layer
**Data responsibility:** None (React frontend, read-only).
**Boundaries:** Single WordPress admin page. All data via REST API. No WP DB access.

```
zeryon-dashboard/
├── zeryon-dashboard.php               # Admin page registration
├── assets/
│   ├── js/
│   │   └── dashboard.bundle.js        # Compiled React app
│   └── css/
│       └── dashboard.css
├── src-react/
│   ├── index.tsx
│   ├── App.tsx
│   ├── components/
│   │   ├── layout/
│   │   │   ├── Shell.tsx              # Main layout wrapper
│   │   │   ├── Sidebar.tsx
│   │   │   ├── Header.tsx
│   │   │   └── PageSection.tsx
│   │   ├── charts/
│   │   │   ├── KpiTrendChart.tsx      # Recharts line chart
│   │   │   ├── RoiBarChart.tsx
│   │   │   └── CohortComparisonChart.tsx
│   │   ├── tables/
│   │   │   ├── TrainingRankingTable.tsx
│   │   │   └── KpiSnapshotTable.tsx
│   │   └── cards/
│   │       ├── RoiScoreCard.tsx
│   │       ├── RecommendationCard.tsx
│   │       └── KpiDeltaCard.tsx
│   ├── views/
│   │   ├── OverviewView.tsx
│   │   ├── TrainingDetailView.tsx
│   │   ├── CohortView.tsx
│   │   ├── KpiManagementView.tsx
│   │   └── ConfigView.tsx
│   ├── hooks/
│   │   ├── useRoiData.ts
│   │   ├── useKpiTrend.ts
│   │   └── useCohortData.ts
│   └── api/
│       └── zeryonApiClient.ts
└── package.json
```

### 8.12 `zeryon-gdpr`
**Owner:** Domain layer
**Data responsibility:** `zeryon_deletion_requests`, `zeryon_retention_policies`.
**Boundaries:** Executes anonymization/deletion cascades. Reads `zeryon_users` to resolve analytics UUID. Never exposes PII.

```
zeryon-gdpr/
├── zeryon-gdpr.php
├── src/
│   ├── DeletionRequestService.php     # Handles GDPR erasure requests
│   ├── AnonymizationEngine.php        # Replaces PII with anonymized tokens
│   ├── RetentionPolicyService.php     # Enforces data expiry rules
│   ├── ConsentTracker.php             # Records consent state per user
│   └── GdprAuditLog.php              # Logs all GDPR operations
└── tests/
```

---

## SECTION 9 — DATA ARCHITECTURE

### 9.1 Data Layer Model

```
SOURCE LAYER (read-only, owned by WP/LD/External)
  wp_users            - WP user identity
  wp_usermeta         - User profile, department, salary band
  ld_user_activity    - LearnDash completion records
  ld_user_meta        - LearnDash progress
  [CRM API]           - Sales, conversion KPIs
  [HR API]            - Performance ratings, attendance

DOMAIN EVENT LAYER (immutable, owned by zeryon-event-store)
  zeryon_events       - All domain events (append-only)
  zeryon_event_outbox - Pending event dispatch (transactional outbox)

AGGREGATE LAYER (computed, owned by domain engines)
  zeryon_users                - Pseudonymized user registry
  zeryon_training_events      - Learning activity facts
  zeryon_kpi_definitions      - Versioned KPI specs
  zeryon_kpi_mappings         - Training→KPI mapping with weights
  zeryon_kpi_snapshots        - Time-windowed KPI values per user
  zeryon_cohorts              - Cohort definitions
  zeryon_cohort_members       - Cohort membership records
  zeryon_roi_results          - ROI per training per period
  zeryon_roi_cost_components  - Cost breakdown per ROI result
  zeryon_roi_benefit_components - Benefit breakdown per ROI result
  zeryon_jobs                 - Job state machine records
  zeryon_cost_models          - Org-level cost configuration
  zeryon_ingestion_log        - External data ingestion audit
  zeryon_external_kpi_data    - Normalized external KPI values
  zeryon_recommendations      - Rule-based recommendation outputs
  zeryon_audit_log            - Processing audit trail
  zeryon_deletion_requests    - GDPR erasure queue
  zeryon_retention_policies   - Data retention configuration

READ MODEL LAYER (denormalized for dashboard speed)
  zeryon_rm_roi_summary       - Pre-aggregated ROI per training
  zeryon_rm_kpi_trends        - Time-series KPI data per training
  zeryon_rm_training_ranking  - Ranked training list by ROI
  zeryon_rm_cohort_comparison - Cohort delta comparison
```

### 9.2 Full Schema Definitions

---

#### `zeryon_users`
Maps WP user ID to pseudonymized analytics UUID.

```sql
CREATE TABLE zeryon_users (
  id               CHAR(36) NOT NULL,          -- UUID v4 (analytics identity)
  wp_user_id       BIGINT UNSIGNED NOT NULL,    -- WP user ID (FK to wp_users, kept for join)
  department_id    VARCHAR(100),
  team_id          VARCHAR(100),
  salary_band      VARCHAR(50),
  created_at       BIGINT UNSIGNED NOT NULL,
  updated_at       BIGINT UNSIGNED NOT NULL,
  anonymized_at    BIGINT UNSIGNED DEFAULT NULL, -- GDPR: set on erasure
  PRIMARY KEY (id),
  UNIQUE KEY uq_wp_user_id (wp_user_id),
  KEY idx_department (department_id),
  KEY idx_team (team_id),
  KEY idx_salary_band (salary_band)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

#### `zeryon_training_events`
Immutable fact table for all learning activity.

```sql
CREATE TABLE zeryon_training_events (
  id                CHAR(36) NOT NULL,          -- UUID v4
  idempotency_key   VARCHAR(255) NOT NULL,       -- SHA256(wp_user_id|training_id|event_type|timestamp)
  user_id           CHAR(36) NOT NULL,           -- zeryon_users.id
  training_id       VARCHAR(255) NOT NULL,       -- LearnDash post ID as string
  training_type     ENUM('course','learning_path','group') NOT NULL,
  event_type        ENUM('enrolled','completed','quiz_passed','time_recorded') NOT NULL,
  event_at          BIGINT UNSIGNED NOT NULL,    -- UNIX timestamp of event
  time_spent_seconds INT UNSIGNED DEFAULT 0,
  quiz_score        DECIMAL(5,2) DEFAULT NULL,
  source            ENUM('learndash','manual','import') NOT NULL,
  created_at        BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_idempotency (idempotency_key),
  KEY idx_user_training (user_id, training_id),
  KEY idx_training_event (training_id, event_type),
  KEY idx_event_at (event_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

#### `zeryon_kpi_definitions`
Versioned KPI definitions with formula.

```sql
CREATE TABLE zeryon_kpi_definitions (
  id               CHAR(36) NOT NULL,
  kpi_code         VARCHAR(100) NOT NULL,        -- e.g., "sales_conversion_rate"
  kpi_name         VARCHAR(255) NOT NULL,
  version          INT UNSIGNED NOT NULL DEFAULT 1,
  is_active        TINYINT(1) NOT NULL DEFAULT 1,
  formula          TEXT NOT NULL,                -- JSON: {"type":"ratio","numerator":"deals_closed","denominator":"deals_total"}
  unit             VARCHAR(50) NOT NULL,         -- "percentage", "count", "EUR", "score"
  min_value        DECIMAL(15,4) NOT NULL,       -- for normalization
  max_value        DECIMAL(15,4) NOT NULL,       -- for normalization
  monetization_factor DECIMAL(15,4) NOT NULL DEFAULT 0, -- EUR per 1 unit delta
  source_system    ENUM('crm','hr','learndash','manual') NOT NULL,
  source_field_map VARCHAR(500),                 -- JSON: external field name → ZERYON field
  created_at       BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_code_version (kpi_code, version),
  KEY idx_kpi_code (kpi_code),
  KEY idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

#### `zeryon_kpi_mappings`
Training → KPI links with weights and lag configuration.

```sql
CREATE TABLE zeryon_kpi_mappings (
  id               CHAR(36) NOT NULL,
  training_id      VARCHAR(255) NOT NULL,
  kpi_id           CHAR(36) NOT NULL,            -- zeryon_kpi_definitions.id
  weight           DECIMAL(5,4) NOT NULL,         -- 0.0000–1.0000, sum per training = 1.0
  lag_days         SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  is_active        TINYINT(1) NOT NULL DEFAULT 1,
  created_at       BIGINT UNSIGNED NOT NULL,
  updated_at       BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_training_kpi (training_id, kpi_id),
  KEY idx_training (training_id),
  KEY idx_kpi (kpi_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

#### `zeryon_kpi_snapshots`
Time-windowed KPI values per user per measurement point.

```sql
CREATE TABLE zeryon_kpi_snapshots (
  id                CHAR(36) NOT NULL,
  idempotency_key   VARCHAR(255) NOT NULL,        -- SHA256(user_id|kpi_id|snapshot_type|period_start)
  user_id           CHAR(36) NOT NULL,
  kpi_id            CHAR(36) NOT NULL,
  snapshot_type     ENUM('baseline','post_lag') NOT NULL,
  training_id       VARCHAR(255) NOT NULL,        -- training this snapshot was taken for
  raw_value         DECIMAL(15,4),                -- NULL if missing
  normalized_value  DECIMAL(7,4),                 -- 0.0000–100.0000, NULL if missing
  is_missing        TINYINT(1) NOT NULL DEFAULT 0,
  missing_reason    VARCHAR(255) DEFAULT NULL,
  snapshot_at       BIGINT UNSIGNED NOT NULL,     -- when the measurement was taken
  period_start      BIGINT UNSIGNED NOT NULL,     -- start of measurement window
  period_end        BIGINT UNSIGNED NOT NULL,     -- end of measurement window
  created_at        BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_idempotency (idempotency_key),
  KEY idx_user_kpi (user_id, kpi_id),
  KEY idx_training (training_id),
  KEY idx_snapshot_type (snapshot_type),
  KEY idx_snapshot_at (snapshot_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

#### `zeryon_cohorts`

```sql
CREATE TABLE zeryon_cohorts (
  id                CHAR(36) NOT NULL,
  training_id       VARCHAR(255) NOT NULL,
  cohort_type       ENUM('trained','control') NOT NULL,
  department_id     VARCHAR(100),
  team_id           VARCHAR(100),
  salary_band       VARCHAR(50),
  enrollment_window_start BIGINT UNSIGNED NOT NULL,
  enrollment_window_end   BIGINT UNSIGNED NOT NULL,
  member_count      INT UNSIGNED NOT NULL DEFAULT 0,
  created_at        BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY idx_training_type (training_id, cohort_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

#### `zeryon_cohort_members`

```sql
CREATE TABLE zeryon_cohort_members (
  id           CHAR(36) NOT NULL,
  cohort_id    CHAR(36) NOT NULL,
  user_id      CHAR(36) NOT NULL,
  added_at     BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cohort_user (cohort_id, user_id),
  KEY idx_cohort (cohort_id),
  KEY idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

#### `zeryon_roi_results`

```sql
CREATE TABLE zeryon_roi_results (
  id                   CHAR(36) NOT NULL,
  idempotency_key      VARCHAR(255) NOT NULL,   -- SHA256(training_id|cohort_id|period_start|period_end)
  training_id          VARCHAR(255) NOT NULL,
  cohort_id            CHAR(36) NOT NULL,
  period_start         BIGINT UNSIGNED NOT NULL,
  period_end           BIGINT UNSIGNED NOT NULL,
  total_cost           DECIMAL(15,2) NOT NULL DEFAULT 0,
  total_benefit        DECIMAL(15,2) NOT NULL DEFAULT 0,
  roi_percentage       DECIMAL(10,4) NOT NULL,  -- ((benefit-cost)/cost)*100
  included_users       INT UNSIGNED NOT NULL,
  excluded_users       INT UNSIGNED NOT NULL DEFAULT 0,
  exclusion_reasons    TEXT,                     -- JSON summary
  computed_at          BIGINT UNSIGNED NOT NULL,
  computation_version  VARCHAR(50) NOT NULL,     -- plugin version at computation time
  PRIMARY KEY (id),
  UNIQUE KEY uq_idempotency (idempotency_key),
  KEY idx_training (training_id),
  KEY idx_period (period_start, period_end)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

#### `zeryon_roi_cost_components`

```sql
CREATE TABLE zeryon_roi_cost_components (
  id             CHAR(36) NOT NULL,
  roi_result_id  CHAR(36) NOT NULL,
  component_type ENUM('training_time','content_production','overhead') NOT NULL,
  user_id        CHAR(36) DEFAULT NULL,        -- NULL for non-per-user components
  amount_eur     DECIMAL(15,2) NOT NULL,
  description    VARCHAR(255),
  PRIMARY KEY (id),
  KEY idx_roi_result (roi_result_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

#### `zeryon_roi_benefit_components`

```sql
CREATE TABLE zeryon_roi_benefit_components (
  id                  CHAR(36) NOT NULL,
  roi_result_id       CHAR(36) NOT NULL,
  user_id             CHAR(36) NOT NULL,
  kpi_id              CHAR(36) NOT NULL,
  kpi_delta_raw       DECIMAL(15,4),
  kpi_delta_normalized DECIMAL(7,4),
  attribution_weight  DECIMAL(5,4) NOT NULL,
  monetization_factor DECIMAL(15,4) NOT NULL,
  benefit_eur         DECIMAL(15,2) NOT NULL,
  PRIMARY KEY (id),
  KEY idx_roi_result (roi_result_id),
  KEY idx_user_kpi (user_id, kpi_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

#### `zeryon_events` (Event Store)

```sql
CREATE TABLE zeryon_events (
  id              CHAR(36) NOT NULL,
  event_type      VARCHAR(255) NOT NULL,
  aggregate_type  VARCHAR(100) NOT NULL,         -- "user","training","kpi"
  aggregate_id    VARCHAR(255) NOT NULL,
  payload         JSON NOT NULL,
  schema_version  TINYINT UNSIGNED NOT NULL DEFAULT 1,
  occurred_at     BIGINT UNSIGNED NOT NULL,
  recorded_at     BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY idx_aggregate (aggregate_type, aggregate_id),
  KEY idx_event_type (event_type),
  KEY idx_occurred_at (occurred_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

#### `zeryon_event_outbox`

```sql
CREATE TABLE zeryon_event_outbox (
  id              CHAR(36) NOT NULL,
  event_id        CHAR(36) NOT NULL,
  consumer        VARCHAR(255) NOT NULL,
  status          ENUM('PENDING','PROCESSING','DONE','FAILED') NOT NULL DEFAULT 'PENDING',
  attempts        TINYINT UNSIGNED NOT NULL DEFAULT 0,
  last_error      TEXT DEFAULT NULL,
  scheduled_at    BIGINT UNSIGNED NOT NULL,
  processed_at    BIGINT UNSIGNED DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_status_scheduled (status, scheduled_at),
  KEY idx_event_id (event_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

#### `zeryon_jobs`

```sql
CREATE TABLE zeryon_jobs (
  id              CHAR(36) NOT NULL,
  job_type        VARCHAR(100) NOT NULL,
  status          ENUM('PENDING','RUNNING','DONE','FAILED') NOT NULL DEFAULT 'PENDING',
  payload         JSON NOT NULL,
  idempotency_key VARCHAR(255) NOT NULL,
  started_at      BIGINT UNSIGNED DEFAULT NULL,
  completed_at    BIGINT UNSIGNED DEFAULT NULL,
  error_message   TEXT DEFAULT NULL,
  created_at      BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_idempotency (idempotency_key),
  KEY idx_type_status (job_type, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

#### `zeryon_cost_models`

```sql
CREATE TABLE zeryon_cost_models (
  id                          CHAR(36) NOT NULL,
  org_id                      VARCHAR(100) NOT NULL DEFAULT 'default',
  hourly_rate_default         DECIMAL(10,2) NOT NULL,
  hourly_rate_by_salary_band  JSON NOT NULL,        -- {"band_a": 45.00, "band_b": 65.00}
  content_production_default  DECIMAL(10,2) NOT NULL DEFAULT 0,
  is_active                   TINYINT(1) NOT NULL DEFAULT 1,
  created_at                  BIGINT UNSIGNED NOT NULL,
  updated_at                  BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY idx_org (org_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

#### `zeryon_external_kpi_data`

```sql
CREATE TABLE zeryon_external_kpi_data (
  id                CHAR(36) NOT NULL,
  idempotency_key   VARCHAR(255) NOT NULL,
  user_id           CHAR(36) NOT NULL,
  kpi_id            CHAR(36) NOT NULL,
  raw_value         DECIMAL(15,4) NOT NULL,
  measured_at       BIGINT UNSIGNED NOT NULL,    -- when KPI was measured in source system
  source_system     VARCHAR(100) NOT NULL,
  ingestion_batch   CHAR(36) NOT NULL,
  created_at        BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_idempotency (idempotency_key),
  KEY idx_user_kpi_date (user_id, kpi_id, measured_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

#### `zeryon_ingestion_log`

```sql
CREATE TABLE zeryon_ingestion_log (
  id              CHAR(36) NOT NULL,
  source_system   VARCHAR(100) NOT NULL,
  batch_id        CHAR(36) NOT NULL,
  records_fetched INT UNSIGNED NOT NULL DEFAULT 0,
  records_valid   INT UNSIGNED NOT NULL DEFAULT 0,
  records_skipped INT UNSIGNED NOT NULL DEFAULT 0,
  records_failed  INT UNSIGNED NOT NULL DEFAULT 0,
  status          ENUM('SUCCESS','PARTIAL','FAILED') NOT NULL,
  error_details   JSON DEFAULT NULL,
  started_at      BIGINT UNSIGNED NOT NULL,
  completed_at    BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY idx_source (source_system),
  KEY idx_batch (batch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

#### `zeryon_audit_log`

```sql
CREATE TABLE zeryon_audit_log (
  id              CHAR(36) NOT NULL,
  operation       VARCHAR(100) NOT NULL,         -- "roi_computed","snapshot_taken","user_excluded"
  entity_type     VARCHAR(100) NOT NULL,
  entity_id       VARCHAR(255) NOT NULL,
  input_hash      VARCHAR(64) NOT NULL,          -- SHA256 of input parameters
  output_summary  JSON DEFAULT NULL,
  actor           VARCHAR(100) NOT NULL,         -- "system","admin","api"
  occurred_at     BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY idx_operation (operation),
  KEY idx_entity (entity_type, entity_id),
  KEY idx_occurred_at (occurred_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

#### `zeryon_recommendations`

```sql
CREATE TABLE zeryon_recommendations (
  id              CHAR(36) NOT NULL,
  training_id     VARCHAR(255) NOT NULL,
  rule_code       VARCHAR(100) NOT NULL,
  flag_type       ENUM('HIGH_ROI','LOW_ROI','LOW_COMPLETION','NEGATIVE_KPI_IMPACT','OVER_TIME') NOT NULL,
  severity        ENUM('INFO','WARNING','CRITICAL') NOT NULL,
  title           VARCHAR(255) NOT NULL,
  message         TEXT NOT NULL,
  roi_result_id   CHAR(36) DEFAULT NULL,
  generated_at    BIGINT UNSIGNED NOT NULL,
  is_dismissed    TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_training (training_id),
  KEY idx_flag_type (flag_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

#### Read Model Tables (pre-aggregated for dashboard performance)

```sql
CREATE TABLE zeryon_rm_roi_summary (
  training_id       VARCHAR(255) NOT NULL,
  training_title    VARCHAR(500) NOT NULL,
  period_start      BIGINT UNSIGNED NOT NULL,
  period_end        BIGINT UNSIGNED NOT NULL,
  roi_percentage    DECIMAL(10,4),
  total_cost        DECIMAL(15,2),
  total_benefit     DECIMAL(15,2),
  included_users    INT UNSIGNED,
  flag              ENUM('HIGH','NORMAL','LOW') DEFAULT 'NORMAL',
  refreshed_at      BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (training_id, period_start, period_end)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE zeryon_rm_kpi_trends (
  training_id       VARCHAR(255) NOT NULL,
  kpi_id            CHAR(36) NOT NULL,
  period_start      BIGINT UNSIGNED NOT NULL,
  avg_baseline      DECIMAL(15,4),
  avg_post_lag      DECIMAL(15,4),
  avg_delta         DECIMAL(15,4),
  cohort_size       INT UNSIGNED,
  refreshed_at      BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (training_id, kpi_id, period_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE zeryon_rm_training_ranking (
  rank_position     INT UNSIGNED NOT NULL,
  training_id       VARCHAR(255) NOT NULL,
  training_title    VARCHAR(500) NOT NULL,
  roi_percentage    DECIMAL(10,4),
  period_label      VARCHAR(100) NOT NULL,
  refreshed_at      BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (rank_position, period_label)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE zeryon_rm_cohort_comparison (
  training_id        VARCHAR(255) NOT NULL,
  kpi_id             CHAR(36) NOT NULL,
  period_start       BIGINT UNSIGNED NOT NULL,
  trained_mean_delta DECIMAL(15,4),
  control_mean_delta DECIMAL(15,4),
  trained_size       INT UNSIGNED,
  control_size       INT UNSIGNED,
  refreshed_at       BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (training_id, kpi_id, period_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

---

## SECTION 10 — EVENT SYSTEM

### 10.1 Event Types

| Event Type | Trigger | Aggregate |
|---|---|---|
| `user.registered` | WP user registration | user |
| `user.profile_updated` | Department/team/salary band change | user |
| `training.enrolled` | LearnDash enrollment | training |
| `training.completed` | Course/path completion | training |
| `training.quiz_completed` | Quiz submission | training |
| `training.time_recorded` | Time tracking update | training |
| `kpi.snapshot_baseline_taken` | Baseline snapshot computed | kpi |
| `kpi.snapshot_postlag_taken` | Post-lag snapshot computed | kpi |
| `kpi.external_data_ingested` | CRM/HR data received | kpi |
| `roi.computed` | ROI calculation completed | roi |
| `cohort.rebuilt` | Cohort membership refreshed | cohort |
| `gdpr.erasure_requested` | Deletion request received | user |
| `gdpr.erasure_completed` | Anonymization cascade done | user |

### 10.2 Event Schema Contract

All events conform to:

```json
{
  "id": "uuid-v4",
  "event_type": "training.completed",
  "schema_version": 1,
  "occurred_at": 1710000000,
  "aggregate_type": "training",
  "aggregate_id": "course_123_user_456",
  "payload": {
    // event-specific fields — see contracts below
  }
}
```

### 10.3 Event Payload Contracts

**`training.completed`**
```json
{
  "user_id": "zeryon-uuid",
  "training_id": "123",
  "training_type": "course",
  "completed_at": 1710000000,
  "time_spent_seconds": 7200,
  "idempotency_key": "sha256-hash"
}
```

**`kpi.external_data_ingested`**
```json
{
  "user_id": "zeryon-uuid",
  "kpi_id": "zeryon-kpi-uuid",
  "raw_value": 0.342,
  "measured_at": 1710000000,
  "source_system": "salesforce",
  "batch_id": "uuid"
}
```

**`roi.computed`**
```json
{
  "training_id": "123",
  "cohort_id": "zeryon-cohort-uuid",
  "roi_result_id": "zeryon-roi-uuid",
  "roi_percentage": 187.5,
  "period_start": 1700000000,
  "period_end": 1712000000,
  "computation_version": "1.0.0"
}
```

### 10.4 Outbox Pattern

1. Application writes event to `zeryon_events` and `zeryon_event_outbox` in a single DB transaction
2. `OutboxProcessor` polls `zeryon_event_outbox` WHERE `status = 'PENDING'` every 60 seconds (WP-Cron)
3. For each pending entry, calls the registered consumer
4. On success: sets `status = 'DONE'`, `processed_at = NOW()`
5. On failure: increments `attempts`, sets `status = 'FAILED'` after 3 attempts, logs error
6. All consumer calls are idempotent (consumer checks if side effect already applied)

---

## SECTION 11 — KPI COMPUTATION ENGINE

### 11.1 KPI Snapshot Flow

```
training.completed event received by KpiSnapshotConsumer
  → Load KPI mappings for training_id
  → For each mapping:
      → Schedule KpiSnapshotJob (baseline) immediately
          → payload: {user_id, kpi_id, training_id, type: "baseline", offset: 0}
      → Schedule KpiSnapshotJob (post_lag) at +lag_days
          → payload: {user_id, kpi_id, training_id, type: "post_lag", offset: lag_days}
```

### 11.2 Snapshot Computation

```
KpiSnapshotJob executes:
  1. Check idempotency_key in zeryon_kpi_snapshots — if exists, skip (return DONE)
  2. Determine measurement window:
     baseline: [completion_date - 30d, completion_date]
     post_lag:  [completion_date + lag_days - 7d, completion_date + lag_days + 7d]
  3. Query zeryon_external_kpi_data for user+kpi within window
  4. If no data found:
     → Write snapshot with is_missing=1
     → Write audit_log entry: MISSING_KPI_SNAPSHOT
     → Return
  5. Compute aggregated value per KPI formula type:
     - "latest": take most recent value in window
     - "average": arithmetic mean of all values in window
     - "sum": total sum of all values in window
  6. Compute normalized value: ((raw - kpi_min) / (kpi_max - kpi_min)) * 100
     → Clamp to [0, 100]
  7. Write to zeryon_kpi_snapshots
  8. Write event: kpi.snapshot_taken
```

### 11.3 KPI Delta

```
KpiDeltaCalculator.compute(user_id, kpi_id, training_id):
  → Load baseline snapshot WHERE type='baseline', user_id, kpi_id, training_id
  → Load post_lag snapshot WHERE type='post_lag', user_id, kpi_id, training_id
  → If either is_missing=1: return NULL (excluded)
  → delta_raw = post_snapshot.raw_value - baseline_snapshot.raw_value
  → delta_normalized = post_snapshot.normalized_value - baseline_snapshot.normalized_value
  → Return {delta_raw, delta_normalized}
```

---

## SECTION 12 — ROI CALCULATION ENGINE

### 12.1 ROI Computation Flow

```
RoiComputationJob executes for (training_id, cohort_id, period_start, period_end):
  1. Check idempotency_key — if ROI already exists for same inputs, skip
  2. Load cohort members (trained cohort)
  3. Load cost model for org
  4. Compute total_cost:
     → For each user in cohort:
         → training_time_cost = time_spent_hours × hourly_rate(salary_band)
     → content_production_cost = training_config.content_cost (fixed)
     → total_cost = SUM(training_time_costs) + content_production_cost
  5. Compute total_benefit:
     → Load KPI mappings for training_id
     → For each user in cohort:
         → For each KPI mapping:
             → delta = KpiDeltaCalculator.compute(user, kpi, training)
             → If delta is NULL: skip user for this KPI, log exclusion
             → benefit = delta.raw * mapping.monetization_factor * mapping.weight
         → user_benefit = SUM(benefit per KPI)
     → total_benefit = SUM(user_benefit per user)
  6. roi_percentage = ((total_benefit - total_cost) / total_cost) * 100
  7. Write zeryon_roi_results
  8. Write zeryon_roi_cost_components (per-user rows)
  9. Write zeryon_roi_benefit_components (per-user, per-KPI rows)
  10. Write event: roi.computed
  11. Trigger ReadModelRefreshJob for this training
  12. Run RecommendationEvaluator for this roi_result
```

### 12.2 Recommendation Rules

```
RecommendationEvaluator.evaluate(roi_result):
  → Rule R1: if roi_percentage > org_threshold_high (default 200):
      write recommendation: flag=HIGH_ROI, severity=INFO
  → Rule R2: if roi_percentage < org_threshold_low (default 0):
      write recommendation: flag=LOW_ROI, severity=CRITICAL
  → Rule R3: if cohort_completion_rate < 0.60 AND roi_percentage > 100:
      write recommendation: flag=LOW_COMPLETION, severity=WARNING,
      message="Completion rate {rate}% — improving completion could increase ROI"
  → Rule R4: for each KPI where mean_delta < 0:
      write recommendation: flag=NEGATIVE_KPI_IMPACT, severity=WARNING,
      message="KPI {kpi_name} shows negative delta — review training content"
  → Rule R5: if avg_time_spent > expected_duration * 2:
      write recommendation: flag=OVER_TIME, severity=INFO,
      message="Average time spent {x}x expected — review course length"
```

### 12.3 Correlation Calculation

```
CorrelationCalculator.computePearsonR(training_id, kpi_id, metric, periods):
  metric = "completion_rate" | "time_spent_hours"
  periods = list of (period_start, period_end) tuples

  For each period:
    x = metric value (completion_rate or avg_time_spent for cohort in period)
    y = mean KPI delta for cohort in period

  pairs = [(x1,y1), (x2,y2), ..., (xn,yn)]

  If |pairs| < 5: return {r: null, n: |pairs|, warning: "INSUFFICIENT_SAMPLE"}

  r = Pearson correlation coefficient:
    x_mean = mean(x values)
    y_mean = mean(y values)
    numerator = SUM((xi - x_mean)(yi - y_mean))
    denominator = SQRT(SUM((xi - x_mean)^2) * SUM((yi - y_mean)^2))
    r = numerator / denominator

  Return {r: r, n: |pairs|}
```

---

## SECTION 13 — COHORT ENGINE

### 13.1 Cohort Build Flow

```
CohortRebuildJob for training_id:
  1. Build TRAINED cohort:
     → Load all users with training.completed event for training_id
     → Filter by period window
     → Write cohort type=TRAINED + cohort_members

  2. Build CONTROL cohort:
     → For each trained member:
         → Candidate pool: users in same (department + salary_band)
           WHERE NOT in trained cohort
           AND enrolled_at BETWEEN (trained_enrollment ± 14 days) is FALSE
           (i.e., DID NOT enroll in same training in ±14d window)
     → Take intersection of candidate pools (users eligible to be control for majority of trained)
     → Write cohort type=CONTROL + cohort_members

  3. If control cohort size < 5:
     → Write audit_log: CONTROL_COHORT_TOO_SMALL
     → Set control cohort as empty (analysis proceeds without control comparison)
```

### 13.2 Cohort Snapshot

```
CohortSnapshotService.computeForCohort(cohort_id, kpi_id, training_id):
  → For each member in cohort:
      → delta = KpiDeltaCalculator.compute(member, kpi, training)
  → mean_delta = arithmetic mean of non-NULL deltas
  → Write to zeryon_rm_cohort_comparison
```

---

## SECTION 14 — JOB STATE MACHINE

### 14.1 States

```
PENDING → RUNNING → DONE
PENDING → RUNNING → FAILED
```

### 14.2 Transition Rules

| Transition | Guard |
|---|---|
| PENDING → RUNNING | No other job of same `job_type` + same `idempotency_key` in RUNNING state |
| RUNNING → DONE | Handler returns without exception |
| RUNNING → FAILED | Handler throws exception; attempts = max_attempts (3) |
| Any → (replay) | New job created with same idempotency_key only if previous is DONE or FAILED |

### 14.3 State Machine Implementation

```php
// StateMachine::transition(job_id, new_status):
//   Wrapped in DB transaction with SELECT FOR UPDATE on job row
//   Prevents concurrent transitions on same job
//   Throws InvalidStateTransitionException if guard fails
```

### 14.4 Job Scheduling

| Job | Trigger | Schedule |
|---|---|---|
| `KpiSnapshotJob` | `training.completed` event | Immediate (baseline) + +lag_days (post_lag) |
| `RoiComputationJob` | All post_lag snapshots complete for cohort | +1h after last post_lag snapshot |
| `CohortRebuildJob` | Batch enrollment event (daily) | Daily 02:00 UTC |
| `ExternalIngestionJob` | Scheduled | Daily 01:00 UTC per source |
| `ReadModelRefreshJob` | After `roi.computed` event | Immediate async |
| `RetentionEnforcementJob` | Scheduled | Weekly Sunday 03:00 UTC |

---

## SECTION 15 — REST API STRUCTURE

**Base path:** `/wp-json/zeryon/v1/`
**Auth:** WordPress nonce via `X-WP-Nonce` header + capability check per endpoint
**Response envelope:**
```json
{
  "success": true,
  "data": {},
  "meta": {"version": "1.0", "timestamp": 1710000000}
}
```

### Endpoints

| Method | Path | Capability | Description |
|---|---|---|---|
| GET | `/dashboard/overview` | `zeryon_view_dashboard` | Overview metrics for main dashboard view |
| GET | `/training` | `zeryon_view_dashboard` | List all trainings with ROI summary |
| GET | `/training/{id}/roi` | `zeryon_view_dashboard` | Full ROI breakdown for one training |
| GET | `/training/{id}/kpi-trends` | `zeryon_view_dashboard` | KPI trend time series |
| GET | `/training/{id}/cohort` | `zeryon_view_dashboard` | Cohort comparison data |
| GET | `/training/{id}/correlation` | `zeryon_view_dashboard` | Correlation r values |
| GET | `/training/{id}/recommendations` | `zeryon_view_dashboard` | Recommendations + flags |
| GET | `/ranking` | `zeryon_view_dashboard` | Ranked training list |
| GET | `/kpi` | `zeryon_manage_kpi` | List KPI definitions |
| POST | `/kpi` | `zeryon_manage_kpi` | Create KPI definition |
| PUT | `/kpi/{id}` | `zeryon_manage_kpi` | Update KPI (creates new version) |
| GET | `/kpi/{id}/mappings` | `zeryon_manage_kpi` | List mappings for KPI |
| POST | `/mapping` | `zeryon_manage_kpi` | Create training→KPI mapping |
| PUT | `/mapping/{id}` | `zeryon_manage_kpi` | Update mapping weight/lag |
| DELETE | `/mapping/{id}` | `zeryon_manage_kpi` | Deactivate mapping |
| GET | `/config/cost-model` | `zeryon_manage_config` | Get active cost model |
| PUT | `/config/cost-model` | `zeryon_manage_config` | Update cost model |
| POST | `/jobs/trigger-roi/{training_id}` | `zeryon_manage_config` | Manually trigger ROI recomputation |
| GET | `/audit-log` | `zeryon_view_audit` | Paginated audit log |
| POST | `/gdpr/erasure` | `zeryon_manage_gdpr` | Request user data erasure |
| GET | `/ingestion/status` | `zeryon_manage_config` | Latest ingestion batch status |

---

## SECTION 16 — ADMIN + MANAGEMENT DASHBOARD

### 16.1 Information Architecture

```
ZERYON Dashboard
├── Overview                        [All roles]
│   ├── ROI Score Cards (top 5 trainings)
│   ├── Total Programs Tracked
│   ├── Active Recommendations Count
│   └── Last Computation Date
├── Training Analytics              [Management, Team Lead, HR/L&D, Analyst]
│   ├── Training List (sortable ROI table)
│   └── Training Detail [/training/:id]
│       ├── ROI Breakdown
│       ├── KPI Trend Chart
│       ├── Cohort Comparison Chart
│       ├── Correlation Panel
│       └── Recommendations Panel
├── Ranking                         [Management, HR/L&D]
│   └── Training Ranking Table (ROI sorted)
├── KPI Management                  [HR/L&D only]
│   ├── KPI Definitions (list + create + version)
│   └── Training→KPI Mappings
├── Configuration                   [WordPress Admin only]
│   ├── Cost Model Editor
│   ├── Integration Settings (CRM/HR credentials)
│   ├── Recommendation Thresholds
│   └── Retention Policy Settings
└── Audit Log                       [Analyst, WordPress Admin]
    └── Paginated computation audit
```

### 16.2 Screen Component Breakdown

**Overview Screen**
- `Shell` → `Header` → `PageSection("Overview")`
- Row 1: `RoiScoreCard × 5` (top trainings, horizontal scroll on mobile)
- Row 2: `StatBlock("Total Programs")` `StatBlock("Active Flags")` `StatBlock("Last Computed")`
- Row 3: `RecommendationCard × 3` (CRITICAL flags first)

**Training Detail Screen**
- `Shell` → `Header(training title)` → `TabBar["ROI","KPI Trends","Cohorts","Correlation","Recommendations"]`
- Tab ROI: `RoiBreakdownPanel` (total cost, total benefit, ROI %, included/excluded users)
- Tab KPI Trends: `KpiTrendChart` (recharts LineChart, multi-KPI overlay, period selector)
- Tab Cohorts: `CohortComparisonChart` (recharts BarChart, trained vs control per KPI)
- Tab Correlation: `CorrelationTable` (r value, n, significance indicator)
- Tab Recommendations: `RecommendationList` (severity badges, dismiss action)

**Training Ranking Screen**
- `Shell` → `RankingTable` (rank, training, ROI%, period, flag badge, detail link)
- Filter bar: period selector (month/quarter/year), department filter

### 16.3 Design System Guidance

- **Color system:** Neutral base (slate-900 bg), accent color for positive ROI (emerald-500), warning (amber-500), critical (red-500)
- **Typography:** Inter or system-ui, 14px base, 24px headings, tabular-nums for metrics
- **Spacing:** 8px grid, 24px section padding, 16px card padding
- **Cards:** `rounded-xl`, `shadow-sm`, `border border-slate-800`
- **Charts:** Recharts, dark theme tokens, no grid clutter, sparse tick marks
- **Data states:** Loading skeleton (not spinner), empty state with actionable CTA, error boundary with retry
- **No WP styles imported into React app** — isolated CSS module or Tailwind only

### 16.4 State Boundaries

```
GlobalState: { currentUser, orgConfig, activePeriod }
  ↓
RouteState: { activeView, activeTrainingId }
  ↓
DataState (per hook):
  useRoiData(trainingId, period) → { roiResult, loading, error }
  useKpiTrend(trainingId, kpiId, period) → { trendData, loading, error }
  useCohortData(trainingId) → { cohortComparison, loading, error }
  useRanking(period, dept) → { rankings, loading, error }
```

### 16.5 Composition Pattern

- All views use slot-based composition: `<Shell sidebar={<Sidebar/>} header={<Header/>}>{content}</Shell>`
- Charts are pure components: receive `data` prop, no internal fetching
- Hooks own data fetching and caching (React Query / SWR pattern)
- No prop drilling beyond 2 levels — context for global state only

---

## SECTION 17 — EXTERNAL INTEGRATIONS

### 17.1 Integration Model

All external systems are READ-ONLY sources. ZERYON never writes to external systems.

Integration config stored in `wp_options` as `zeryon_integration_{source}` (encrypted at rest using WordPress secret keys).

### 17.2 CRM Integration

**Supported sources:** Salesforce, HubSpot, Generic REST API

**Pull model:** `ExternalIngestionJob` pulls on schedule (daily 01:00 UTC).

**Data fetched:**
- Sales pipeline events (deal closed, deal amount)
- Conversion rates
- Account activity

**Adapter contract:**
```php
interface CrmAdapterInterface {
    public function fetchKpiData(
        array $user_email_list,
        int $from_timestamp,
        int $to_timestamp
    ): array; // returns array of normalized KpiDataRecord

    public function testConnection(): bool;
}
```

### 17.3 HR Integration

**Supported sources:** BambooHR, SAP SuccessFactors, CSV upload

**Data fetched:**
- Performance ratings (annual, quarterly)
- Absenteeism rate
- Employee NPS / engagement score

**CSV format (for CsvHrAdapter):**
```
user_email,kpi_code,raw_value,measured_date
john@company.com,performance_rating,4.2,2024-01-15
```

### 17.4 User Identity Mapping

External systems identify users by email. Mapping flow:

```
External email → wp_users.user_email → wp_users.ID → zeryon_users.id (UUID)
```

Users not found in WP: logged in `zeryon_ingestion_log.error_details`, skipped silently.

---

## SECTION 18 — DATA INGESTION PIPELINES

### 18.1 Pipeline Steps

```
ExternalIngestionJob.run(source_system):
  1. Load integration config for source
  2. Determine fetch window: last_successful_ingestion_at to NOW()
  3. Instantiate adapter for source
  4. adapter.fetchKpiData(all_user_emails, from, to)
  5. For each record:
     a. Validate: required fields, value range, date format
     b. Resolve user: email → zeryon_user_id (skip if not found)
     c. Resolve KPI: source_field_name → kpi_id via kpi_definition.source_field_map
     d. Compute idempotency_key: SHA256(user_id|kpi_id|measured_at|source)
     e. Check if record exists — skip if exists (idempotent)
     f. Insert to zeryon_external_kpi_data
     g. Emit event: kpi.external_data_ingested
  6. Write ingestion_log record (SUCCESS/PARTIAL/FAILED)
  7. Update last_successful_ingestion_at in wp_options
```

### 18.2 Validation Rules

| Field | Rule |
|---|---|
| `raw_value` | Numeric, within [kpi_min - 20%, kpi_max + 20%] (soft bounds — values outside are flagged but stored) |
| `measured_at` | Valid UNIX timestamp, not in future, not older than 2 years |
| `user_email` | Valid email format, must exist in WP |
| `kpi_code` | Must match active kpi_definition.kpi_code |

---

## SECTION 19 — BACKGROUND JOBS / SCHEDULERS

| Job | Class | WP-Cron Hook | Frequency |
|---|---|---|---|
| External Ingestion (all sources) | `ExternalIngestionJob` | `zeryon_ingestion_daily` | Daily 01:00 UTC |
| Cohort Rebuild | `CohortRebuildJob` | `zeryon_cohort_rebuild_daily` | Daily 02:00 UTC |
| KPI Snapshot (baseline) | `KpiSnapshotJob` | `zeryon_kpi_snapshot_{id}` | Event-driven (one-time) |
| KPI Snapshot (post-lag) | `KpiSnapshotJob` | `zeryon_kpi_postlag_{id}` | Event-driven (one-time, delayed) |
| ROI Computation | `RoiComputationJob` | `zeryon_roi_compute_{id}` | Event-driven (after snapshots) |
| Read Model Refresh | `ReadModelRefreshJob` | `zeryon_rm_refresh_{training_id}` | Event-driven (after ROI) |
| Outbox Processor | `OutboxProcessor` | `zeryon_outbox_process` | Every 60 seconds |
| Retention Enforcement | `RetentionEnforcementJob` | `zeryon_retention_weekly` | Weekly Sunday 03:00 UTC |

All scheduled jobs use WP-Cron via `wp_schedule_single_event` for one-time jobs or `wp_schedule_event` for recurring. All job executions are wrapped in `JobDispatcher::dispatch()` which enforces the state machine.

---

## SECTION 20 — SECURITY ARCHITECTURE (GDPR)

### 20.1 Access Control

WordPress capabilities map to ZERYON access:

| Capability | Granted To | Access |
|---|---|---|
| `zeryon_view_dashboard` | Management, Team Lead, HR/L&D, Analyst | Dashboard read access |
| `zeryon_manage_kpi` | HR/L&D | KPI definitions + mappings |
| `zeryon_manage_config` | WordPress Admin | Cost models, integrations, thresholds |
| `zeryon_view_audit` | Analyst, WordPress Admin | Audit log |
| `zeryon_manage_gdpr` | WordPress Admin | GDPR erasure operations |

Capabilities are added to WP roles via `zeryon-core` on activation. Roles: `zeryon_management`, `zeryon_teamlead`, `zeryon_hr_ld`, `zeryon_analyst`.

### 20.2 Data Isolation

- All `zeryon_*` tables are accessed only via ZERYON repository classes — no direct access by other plugins
- External integration credentials stored in `wp_options` with AES-256 encryption using WP `AUTH_KEY` as key material
- Dashboard React app accesses data only via REST API — never via AJAX+PHP with raw DB access
- REST API enforces capability check on every endpoint before returning data

### 20.3 GDPR Compliance

**Pseudonymization:** WP user ID is stored only in `zeryon_users`. All other tables use `zeryon_users.id` (UUID). Analytics reports never expose WP user ID or email.

**Right to Erasure flow:**
```
1. Erasure request received (via REST API or admin UI)
2. Create zeryon_deletion_requests record
3. DeletionRequestService:
   a. Set zeryon_users.anonymized_at = NOW()
   b. Replace zeryon_users.wp_user_id with hash token (irreversible)
   c. Nullify zeryon_users.department_id, team_id, salary_band
   d. In zeryon_training_events: replace user_id with anonymized token
   e. In zeryon_kpi_snapshots: replace user_id with anonymized token
   f. zeryon_roi_benefit_components: replace user_id with anonymized token
   g. zeryon_cohort_members: remove record
   h. zeryon_external_kpi_data: replace user_id with anonymized token
4. Write zeryon_audit_log: gdpr.erasure_completed
5. Emit event: gdpr.erasure_completed
```

**Retention policy:**
- Raw events: retained 5 years (configurable)
- KPI snapshots: retained 5 years
- ROI results: retained 7 years (financial record)
- Audit log: retained 7 years
- Ingestion log: retained 1 year

### 20.4 Idempotency Strategy

Every write operation that can be triggered multiple times uses an idempotency key:

```
Format: SHA256(deterministic_input_parameters)

KpiSnapshot: SHA256(user_id|kpi_id|training_id|snapshot_type|period_start)
TrainingEvent: SHA256(wp_user_id|training_id|event_type|occurred_at)
RoiResult: SHA256(training_id|cohort_id|period_start|period_end)
IngestionRecord: SHA256(user_id|kpi_id|measured_at|source_system)
```

Before any write, the system checks if the idempotency key exists. If it does, the operation returns the existing result without modification. This is enforced via `UNIQUE KEY` constraints at DB level.

---

## SECTION 21 — LOGGING & OBSERVABILITY

### 21.1 Audit Log

Every computation writes to `zeryon_audit_log`:
- `operation`: string identifier (e.g., `roi_computed`)
- `entity_type` + `entity_id`: what was computed
- `input_hash`: SHA256 of all input parameters (reproducibility proof)
- `output_summary`: JSON with key result values
- `actor`: `system` for automated jobs, `admin` for manual triggers

### 21.2 Job Execution Log

All job state transitions log to `zeryon_jobs.error_message` (on failure) and `completed_at` (on success). Job history is queryable via admin configuration screen.

### 21.3 Ingestion Log

Every ingestion run writes a `zeryon_ingestion_log` record with counts and error details. Surfaced in admin configuration screen.

### 21.4 PHP Error Logging

All exceptions in ZERYON code are caught at job execution level and written to WP error log (`error_log()`) with context: `[ZERYON][job_type][job_id] error message`. No silent failures.

### 21.5 Dashboard Observability

Dashboard Configuration screen shows:
- Last ingestion per source: status + timestamp + record counts
- Active jobs: count by status (PENDING/RUNNING/FAILED)
- Last ROI computation per training: timestamp + status
- Audit log summary: last 10 operations

---

## SECTION 22 — PERMISSIONS MODEL

```
WordPress Admin
  → All capabilities
  → Plugin activation/deactivation
  → Integration config
  → GDPR operations

HR / L&D (role: zeryon_hr_ld)
  → zeryon_view_dashboard
  → zeryon_manage_kpi
  → Create/edit KPI definitions
  → Create/edit training→KPI mappings
  → View cost models (read)

Management (role: zeryon_management)
  → zeryon_view_dashboard
  → All dashboard views
  → No config write access

Team Lead (role: zeryon_teamlead)
  → zeryon_view_dashboard
  → Scoped to own team in queries (team_id filter enforced server-side)

Analyst (role: zeryon_analyst)
  → zeryon_view_dashboard
  → zeryon_view_audit
  → Full unscoped data access
  → Export enabled
```

---

## SECTION 23 — RISKS

| Risk | Impact | Mitigation |
|---|---|---|
| External KPI data not arriving in time for lag window | ROI not computable for cohort | Snapshot uses ±7d window; audit log records missing data; manual re-trigger available |
| Small cohort sizes (< 5 users) | Correlation and cohort stats unreliable | Minimum size enforced; results marked as LOW_CONFIDENCE in read model |
| WP-Cron unreliability on low-traffic sites | Scheduled jobs miss execution windows | Recommend server-side cron (crontab calling wp-cron.php) in deployment guide |
| KPI formula misconfiguration | Wrong ROI values | Formula evaluated against test dataset during KPI definition save; validation prevents divide-by-zero |
| CRM/HR API rate limiting | Ingestion failures | Exponential backoff in adapters; partial success recorded; retry on next scheduled run |
| GDPR erasure cascade misses tables | Personal data not fully anonymized | Cascade is transactional; test coverage for all user_id references |
| Plugin activation order dependency | Boot failure | `zeryon-core` checks for all sibling plugins before enabling functionality; admin notice on missing dependency |

---

## SECTION 24 — DEFINITION OF DONE

A feature is done when:

1. All `zeryon_*` tables created via migration (no manual SQL)
2. All repositories unit tested (mock DB)
3. All service classes unit tested with deterministic inputs
4. All REST endpoints return documented response schema
5. All computation jobs idempotent (re-run produces same result)
6. GDPR erasure cascade covers all tables with user_id
7. React dashboard renders all screens without WP admin styles
8. Audit log records every computation
9. Job state machine prevents parallel runs (integration test)
10. Code review passed by Review Agent

---

## SECTION 25 — HANDOFF SPECIFICATION FOR CLAUDE CODE

### 25.1 Plugin Activation Order

```
1. zeryon-core
2. zeryon-data-store       (depends: zeryon-core)
3. zeryon-event-store      (depends: zeryon-data-store)
4. zeryon-bridge-learndash (depends: zeryon-event-store)
5. zeryon-ingestion        (depends: zeryon-event-store)
6. zeryon-kpi-engine       (depends: zeryon-event-store)
7. zeryon-cohort-engine    (depends: zeryon-kpi-engine)
8. zeryon-roi-engine       (depends: zeryon-kpi-engine, zeryon-cohort-engine)
9. zeryon-job-runner       (depends: zeryon-kpi-engine, zeryon-roi-engine, zeryon-cohort-engine)
10. zeryon-rest-api        (depends: all domain plugins)
11. zeryon-dashboard       (depends: zeryon-rest-api)
12. zeryon-gdpr            (depends: zeryon-data-store, zeryon-event-store)
```

### 25.2 Migration Execution

Migrations are run on plugin activation via `MigrationRunner::run()`. Each migration is versioned and idempotent (uses `IF NOT EXISTS`). Migrations are never dropped or reversed — additive schema only.

Execution order:
```
Migration_001_CoreSchema    (zeryon_users, zeryon_training_events)
Migration_002_EventStore    (zeryon_events, zeryon_event_outbox)
Migration_003_KpiEngine     (zeryon_kpi_definitions, zeryon_kpi_mappings, zeryon_kpi_snapshots)
Migration_004_RoiEngine     (zeryon_roi_results, zeryon_roi_cost_components, zeryon_roi_benefit_components, zeryon_recommendations)
Migration_005_CohortEngine  (zeryon_cohorts, zeryon_cohort_members)
Migration_006_Jobs          (zeryon_jobs)
Migration_007_Ingestion     (zeryon_ingestion_log, zeryon_external_kpi_data, zeryon_cost_models)
Migration_008_AuditLog      (zeryon_audit_log)
Migration_009_Gdpr          (zeryon_deletion_requests, zeryon_retention_policies)
Migration_010_ReadModels    (zeryon_rm_roi_summary, zeryon_rm_kpi_trends, zeryon_rm_training_ranking, zeryon_rm_cohort_comparison)
```

### 25.3 Implementation Priority Order

**Phase 1 — Foundation**
1. `zeryon-core`: Container, Config, ValueObjects, Bootstrap
2. `zeryon-data-store`: All migrations, base repository class
3. `zeryon-event-store`: EventStore, OutboxProcessor

**Phase 2 — Data Capture**
4. `zeryon-bridge-learndash`: All hooks, mappers, events
5. `zeryon-ingestion`: Pipeline, CsvHrAdapter, GenericApiCrmAdapter
6. `zeryon-job-runner`: StateMachine, JobDispatcher, JobScheduler

**Phase 3 — Computation**
7. `zeryon-kpi-engine`: SnapshotService, DeltaCalculator, Normalizer
8. `zeryon-cohort-engine`: CohortDefinitionService, CohortMatcher
9. `zeryon-roi-engine`: RoiCalculationService, CostCalculator, BenefitCalculator, AttributionEngine, CorrelationCalculator, RecommendationEvaluator

**Phase 4 — Presentation**
10. `zeryon-rest-api`: All controllers + middleware
11. `zeryon-dashboard`: React app (Overview, Training Detail, Ranking)
12. `zeryon-gdpr`: DeletionRequestService, AnonymizationEngine

**Phase 5 — Enterprise**
13. `zeryon-ingestion`: SalesforceCrmAdapter, HubspotCrmAdapter, BambooHrAdapter
14. `zeryon-dashboard`: KPI Management view, Config view, Audit Log view

### 25.4 Key Service Interfaces

```php
// zeryon-core
interface EventInterface {
    public function getType(): string;
    public function getAggregateId(): string;
    public function getPayload(): array;
    public function getOccurredAt(): int;
}

// zeryon-event-store
interface EventStoreInterface {
    public function append(EventInterface $event): void;
}

// zeryon-kpi-engine
interface KpiSnapshotServiceInterface {
    public function takeSnapshot(string $userId, string $kpiId, string $trainingId, string $type, int $periodStart, int $periodEnd): KpiSnapshot;
}

// zeryon-roi-engine
interface RoiCalculationServiceInterface {
    public function compute(string $trainingId, string $cohortId, int $periodStart, int $periodEnd): RoiResult;
}

// zeryon-job-runner
interface JobInterface {
    public function getType(): string;
    public function handle(array $payload): void;
}
```

---

## SECTION 26 — REVIEW CHECKLIST (FOR REVIEW AGENT)

### Modularity
- [ ] Each plugin has exactly one `src/` directory with no cross-plugin class imports
- [ ] All inter-plugin communication happens via interfaces defined in `zeryon-core`
- [ ] No plugin queries `wp_` tables directly (except `zeryon-bridge-learndash` via WP API)
- [ ] No plugin queries another plugin's `zeryon_*` tables directly — only via shared repositories

### Data Integrity
- [ ] All `idempotency_key` columns have `UNIQUE KEY` constraints
- [ ] All UUID primary keys are `CHAR(36)`
- [ ] All timestamps are `BIGINT UNSIGNED` (UNIX)
- [ ] `zeryon_events` table has no UPDATE or DELETE operations in any code path (except GDPR anonymize)
- [ ] All `zeryon_kpi_mappings.weight` values per training sum to 1.0 (validated on save)

### KPI Correctness
- [ ] KPI formula evaluator covers all formula types: `latest`, `average`, `sum`, `ratio`
- [ ] Normalization formula: `((raw - min) / (max - min)) * 100` — clamped to [0, 100]
- [ ] Missing snapshot sets `is_missing = 1` and writes audit log — never excluded silently
- [ ] Delta = `post_lag.raw_value - baseline.raw_value` (raw, not normalized)

### ROI Correctness
- [ ] ROI formula: `((total_benefit - total_cost) / total_cost) * 100`
- [ ] Cost: `SUM(time_spent_hours × hourly_rate)` + `content_production_cost`
- [ ] Benefit: `SUM(kpi_delta_raw × monetization_factor × attribution_weight)` per user per KPI
- [ ] Excluded users (missing KPI) are counted in `roi_results.excluded_users`
- [ ] Re-running ROI job for same inputs produces identical result (idempotent)

### Performance
- [ ] All dashboard API endpoints query `zeryon_rm_*` read model tables (not aggregate tables)
- [ ] `ReadModelRefreshJob` runs async after ROI computation
- [ ] All read model queries have covering indexes
- [ ] Pagination implemented on all list endpoints (default page_size: 50)

### Security
- [ ] Every REST endpoint has `current_user_can($capability)` check before any DB access
- [ ] Integration credentials encrypted in `wp_options` using WP secret keys
- [ ] React app sends `X-WP-Nonce` header on all API calls
- [ ] Team Lead API responses filtered by `team_id` server-side before returning

### GDPR Compliance
- [ ] All `zeryon_*` tables with user_id covered in erasure cascade
- [ ] Erasure replaces `wp_user_id` with hash — original ID not recoverable
- [ ] Retention policy enforcer tested against all applicable tables
- [ ] No PII exposed in REST API responses (only analytics UUID, no email/name)
- [ ] Consent tracking records exist before analytics data written for new users

### Idempotency
- [ ] All jobs check `idempotency_key` before writing
- [ ] Job state machine uses `SELECT FOR UPDATE` to prevent concurrent transitions
- [ ] Outbox processor marks entry as `DONE` only after consumer confirms success
- [ ] Re-running `ExternalIngestionJob` for same window produces no duplicate records

---

## SECTION 27 — SYSTEM MEMORY

### System Boundaries

```
ZERYON owns:    zeryon_* tables, computation logic, REST API, dashboard
WordPress owns: user auth, routing, plugin lifecycle, wp_* tables
LearnDash owns: course/lesson/quiz completion data (read-only source for ZERYON)
External owns:  CRM + HR KPI data (read-only source for ZERYON)
```

### Module Ownership

| Module | Owns | Does NOT own |
|---|---|---|
| `zeryon-core` | Contracts, DI, ValueObjects | DB, events, business logic |
| `zeryon-data-store` | All zeryon_* DDL, Repositories | Business logic |
| `zeryon-event-store` | zeryon_events, zeryon_event_outbox | Event interpretation |
| `zeryon-bridge-learndash` | LearnDash→ZERYON event translation | Analytics computation |
| `zeryon-ingestion` | zeryon_ingestion_log, zeryon_external_kpi_data | KPI computation |
| `zeryon-kpi-engine` | zeryon_kpi_definitions, zeryon_kpi_mappings, zeryon_kpi_snapshots | ROI, Cohorts |
| `zeryon-roi-engine` | zeryon_roi_results, zeryon_roi_*_components, zeryon_recommendations | KPI snapshots |
| `zeryon-cohort-engine` | zeryon_cohorts, zeryon_cohort_members | ROI, KPI snapshots |
| `zeryon-job-runner` | zeryon_jobs, job scheduling | Job business logic |
| `zeryon-rest-api` | HTTP routing, auth middleware | Data computation |
| `zeryon-dashboard` | React frontend | Any server-side data |
| `zeryon-gdpr` | zeryon_deletion_requests, erasure cascade | Analytics computation |

### Event Flows

```
Training Activity:
  LD hook → bridge → event_store → outbox → [
    kpi_engine (snapshot jobs),
    cohort_engine (membership update),
    job_runner (schedule post-lag job)
  ]

Post-Lag Window:
  job_runner (KpiSnapshotJob) → kpi_engine → event: snapshot_taken
    → job_runner (RoiComputationJob) → roi_engine → event: roi_computed
      → job_runner (ReadModelRefreshJob) → read model tables updated

External Ingestion:
  job_runner (daily) → ingestion adapter → external_kpi_data
    → event: kpi.external_data_ingested
      → (no immediate action — consumed by next scheduled snapshot job)

GDPR Erasure:
  REST API → gdpr → anonymization cascade → all zeryon_* tables
    → event: gdpr.erasure_completed → audit_log
```

### Extension Rules

1. **New KPI type:** Add formula type to `zeryon_kpi_definitions.formula` JSON schema + handler in `KpiFormulaEvaluator`. No other changes required.

2. **New external source:** Implement `CrmAdapterInterface` or `HrAdapterInterface` in `zeryon-ingestion`. Register in adapter factory. No pipeline changes required.

3. **New recommendation rule:** Add rule to `zeryon_recommendation_rules` config table. Implement rule class in `RecommendationEvaluator`. No engine changes required.

4. **New dashboard view:** Add React view component in `zeryon-dashboard/src-react/views/`. Add REST endpoint in `zeryon-rest-api`. No plugin structure changes required.

5. **New job type:** Implement `JobInterface`, register in `JobRegistry`. Add WP-Cron hook. State machine applies automatically.

6. **Schema change:** Add new numbered migration in `zeryon-data-store/src/Migrations/`. Never alter existing migration files.

---

*End of ZERYON Architecture Specification v1.0*
*Generated: 2026-03-21 | ZERYON FULL mode | Handoff ready for Claude Code*
