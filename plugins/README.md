# ZERYON Plugin Suite — Developer Onboarding

**Framework:** WordPress 6.2+ | **Language:** PHP 8.0+ | **Architecture:** Event-Driven Domain Engine

---

## Architecture at a Glance

### Trust Zones (Data Flow Security)

```
ZONE A: WordPress Platform (READ ONLY)
├─ wp_users, wp_usermeta (WP + LearnDash data)
├─ ld_user_activity, ld_user_meta (LearnDash completion)
└─ [Owned by WP Core, LearnDash, BuddyBoss]

      ↓ Events only (no direct DB queries)

ZONE B: ZERYON Analytics Engine (AUTHORITATIVE)
├─ zeryon_* tables (all analytics, KPIs, ROI)
├─ Event store (immutable, append-only)
└─ [Owned by ZERYON plugins exclusively]

      ↓ Push-only via adapter (no pull from external)

ZONE C: External Systems (UNTRUSTED INPUT)
├─ CRM APIs (Salesforce, HubSpot, custom)
├─ HR Systems (BambooHR, SAP, CSV)
└─ [Validated on ingestion, never trusted directly]
```

### Plugin Dependency Graph

```
zeryon-core ──────────────────────────────┐
   ↓                                       │
zeryon-data-store ──────────────────────┐ │
   ↓                                     ↓ ↓
zeryon-event-store  zeryon-ingestion    │
   ↓                    ↓                │
   ├─ zeryon-bridge-learndash           │
   │                                     │
   ├─ zeryon-kpi-engine                 │
   │    ↓                                │
   ├─ zeryon-cohort-engine              │
   │    ↓                                │
   ├─ zeryon-roi-engine                 │
   │    ↓                                │
   └─ zeryon-job-runner                 │
        ↓                                │
   zeryon-rest-api                       │
        ↓                                │
   zeryon-dashboard                      │
                                         │
   zeryon-gdpr ──────────────────────────┘
```

### Data Flow (High-Level)

```
Learning Activity          External Data
    ↓                           ↓
LearnDash Hooks         HR/CRM APIs
    ↓                           ↓
zeryon-bridge-learndash  zeryon-ingestion
         ↓                       ↓
    zeryon-event-store ←────────┘
         ↓
    Immutable Events
    (append-only)
         ↓
    Event Consumers ─────────────────────┐
    (outbox processor)                   │
         ↓                               │
    ┌────┴──────┬──────────┬────────┐   │
    ↓           ↓          ↓        ↓   │
   KPI        Cohort      ROI   GDPR    │
  Engine      Engine     Engine  Engine ├─ Computation
    ↓           ↓          ↓        ↓   │
    └────┬──────┴──────────┴────────┘   │
         ↓                               │
    Read Model Refresh Job ──────────────┘
         ↓
    zeryon_rm_* tables
    (dashboard cache)
         ↓
    zeryon-rest-api
         ↓
    zeryon-dashboard
    (React admin page)
```

---

## Plugin Responsibilities (All 12)

### 1. **zeryon-core** — Dependency Injection Container
Provides the central DI container, configuration loader, and shared value objects. No database writes. Stateless bootstrap layer.

**Key Classes:** `ZeryonContainer`, `ZeryonConfig`, `UserId`, `TrainingId`, `KpiId`, `Period`

**Contracts Defined:** `EventInterface`, `RepositoryInterface`, `JobInterface`

**Activation Hook:** Initializes container, registers core bindings, validates plugin dependencies

---

### 2. **zeryon-data-store** — Persistence & Migrations
Owns all 18 `zeryon_*` table definitions, migrations, and repository implementations. Only plugin with DDL (CREATE TABLE) authority.

**Key Classes:** `MigrationRunner`, `UserRepository`, `TrainingRepository`, `KpiDefinitionRepository`, `KpiSnapshotRepository`, `RoiResultRepository`, `AuditLogRepository`

**Migrations:** 10 phases (core schema, event store, KPI engine, ROI engine, cohort engine, jobs, ingestion, audit log, GDPR, read models)

**Activation Hook:** Runs all pending migrations (idempotent)

---

### 3. **zeryon-event-store** — Immutable Event Log
Central event store (event sourcing pattern). Append-only log, no mutations. Event outbox for async processing.

**Key Classes:** `EventStore`, `OutboxProcessor`, `EventSerializer`

**Event Consumers:** Trigger KPI snapshots, cohort updates, ROI jobs, ingestion on completion events

**Activation Hook:** Initializes event processing, registers consumers

---

### 4. **zeryon-bridge-learndash** — LearnDash Integration
Hooks into LearnDash completion, enrollment, and time-tracking events. Translates WP/LD events into ZERYON domain events. READ-ONLY access to WP tables (via LearnDash API only).

**Key Classes:** `CourseCompletionHook`, `EnrollmentHook`, `TimeTrackingHook`, `CourseEventMapper`, `UserMapper`

**Events Emitted:** `CourseCompletedEvent`, `UserEnrolledEvent`, `LearningTimeRecordedEvent`

**Activation Hook:** Registers LearnDash hooks

---

### 5. **zeryon-ingestion** — External Data Integration
Ingests KPI data from CRM, HR systems (Salesforce, HubSpot, BambooHR, CSV, generic APIs). Validates, normalizes, and deduplicates before writing to event store.

**Key Classes:** `CrmAdapter`, `HrAdapter`, `DataValidator`, `DataNormalizer`, `IdempotencyChecker`, `IngestionPipeline`

**Adapters:** SalesforceCrmAdapter, HubspotCrmAdapter, GenericApiCrmAdapter, BambooHrAdapter, CsvHrAdapter

**Activation Hook:** Registers integration schema, initializes pipelines

---

### 6. **zeryon-kpi-engine** — KPI Snapshot & Computation
Takes before/after KPI snapshots, normalizes to 0–100 scale, computes deltas. Does NOT compute ROI.

**Key Classes:** `KpiDefinitionService`, `KpiSnapshotService`, `KpiFormulaEvaluator`, `KpiNormalizer`, `KpiDeltaCalculator`

**Formula Types Supported:** `latest`, `average`, `sum`, `ratio` (deterministic, no ML)

**Activation Hook:** Initializes KPI services

---

### 7. **zeryon-cohort-engine** — Cohort Matching & Analysis
Defines cohorts (trained vs control), matches users by department + salary band + enrollment window. Computes cohort-level KPI deltas.

**Key Classes:** `CohortDefinitionService`, `CohortMatcher`, `CohortSnapshotService`

**Matching Rules:** Same department + salary band, enrollment window ±14 days

**Activation Hook:** Initializes cohort services

---

### 8. **zeryon-roi-engine** — ROI Calculation & Recommendations
Computes ROI, cost breakdowns, benefit attribution, and recommendations. Implements rule-based suggestion engine (no heuristics).

**Key Classes:** `RoiCalculationService`, `CostCalculator`, `BenefitCalculator`, `AttributionEngine`, `CorrelationCalculator`, `RecommendationEvaluator`

**ROI Formula:** `((total_benefit - total_cost) / total_cost) * 100`

**Recommendation Rules:** High ROI flag, low ROI flag, completion rate optimization, time overrun detection, negative KPI impact

**Activation Hook:** Initializes ROI services

---

### 9. **zeryon-job-runner** — Async Job Processing
Manages job state machine (PENDING → RUNNING → DONE/FAILED). Executes KPI snapshots, ROI computations, cohort rebuilds, external ingestion, read model refresh. WP-Cron integrated.

**Key Classes:** `JobDispatcher`, `JobExecutor`, `JobScheduler`, `StateMachine`, `JobRegistry`

**Job Types:** `KpiSnapshotJob`, `RoiComputationJob`, `CohortRebuildJob`, `ExternalIngestionJob`, `ReadModelRefreshJob`

**Activation Hook:** Initializes scheduler, registers job handlers

---

### 10. **zeryon-rest-api** — HTTP API Layer
Serves read-only REST endpoints. Authenticates via WP nonce + capability check. All responses from `zeryon_rm_*` read models (not aggregates). Includes rate limiting and role-based filtering.

**Key Classes:** `RouteRegistrar`, `RoiController`, `KpiController`, `CohortController`, `DashboardController`, `AuthMiddleware`, `RateLimiter`

**Endpoints:** `/wp-json/zeryon/v1/roi`, `/kpis`, `/cohorts`, `/trainings`, `/recommendations`, `/config`

**Activation Hook:** Registers REST routes, middleware

---

### 11. **zeryon-dashboard** — React Admin Page
Premium SaaS-quality React frontend. Single WordPress admin page at `admin.php?page=zeryon-dashboard`. All data via REST API, no WP DB access from React.

**Key Components:** Shell, Sidebar, RoiScoreCard, KpiTrendChart, TrainingRankingTable, CohortComparisonChart, RecommendationCard

**Views:** OverviewView, TrainingDetailView, CohortView, KpiManagementView, ConfigView

**Build System:** Webpack (or Vite) for asset bundling

**Activation Hook:** Registers admin page, enqueues React bundle

---

### 12. **zeryon-gdpr** — Data Privacy & Compliance
Handles GDPR erasure requests, anonymization cascades, retention policies. Replaces PII with anonymized tokens, never recoverable.

**Key Classes:** `DeletionRequestService`, `AnonymizationEngine`, `RetentionPolicyService`, `ConsentTracker`

**Erasure Flow:** Mark for deletion → anonymize PII in place → log audit trail → confirm to user

**Activation Hook:** Initializes GDPR workflows, retention enforcement

---

## Adding a New KPI Type

KPI formulas are deterministic, not ML-based. Supported types: `latest`, `average`, `sum`, `ratio`.

### Step 1: Update KPI Formula Evaluator

**File:** `zeryon-kpi-engine/src/KpiFormulaEvaluator.php`

```php
public function evaluate(array $formula, array $raw_values): float
{
    switch ($formula['type']) {
        case 'latest':
            return $raw_values['latest'] ?? 0.0;
        case 'average':
            return array_sum($raw_values) / count($raw_values);
        case 'sum':
            return array_sum($raw_values);
        case 'ratio':
            return ($raw_values['numerator'] ?? 0) / ($raw_values['denominator'] ?? 1);
        case 'custom_formula':  // NEW
            // Evaluate custom expression: e.g., "(deals_closed / deals_total) * 100"
            return $this->evaluateExpression($formula['expression'], $raw_values);
        default:
            throw new \InvalidArgumentException("Unknown formula type: {$formula['type']}");
    }
}

private function evaluateExpression(string $expr, array $vars): float
{
    // Safely evaluate math expression with variable substitution
    // Use a safe expression evaluator (not eval())
    $evaluator = new \Zeryon\KpiEngine\Evaluators\SafeMathEvaluator();
    return $evaluator->evaluate($expr, $vars);
}
```

### Step 2: Define source_field_map

**File:** KPI definition when creating via REST API

```json
{
  "kpi_code": "sales_efficiency",
  "formula": {
    "type": "custom_formula",
    "expression": "(deals_closed / deals_total) * 100"
  },
  "source_field_map": {
    "deals_closed": "closed_deals_count",
    "deals_total": "total_deals_count"
  }
}
```

The ingestion pipeline maps external field names to ZERYON field names using `source_field_map`.

### Step 3: Create Migration (if New Table Needed)

**File:** `zeryon-data-store/src/Migrations/Migration_011_CustomKpiEngine.php`

```php
class Migration_011_CustomKpiEngine
{
    public static function up(wpdb $wpdb): void
    {
        $table = $wpdb->prefix . 'zeryon_custom_kpi_config';

        $wpdb->query(
            "CREATE TABLE IF NOT EXISTS $table (
                id CHAR(36) PRIMARY KEY,
                kpi_id CHAR(36) NOT NULL,
                expression TEXT NOT NULL,
                variables JSON NOT NULL,
                created_at BIGINT UNSIGNED NOT NULL,
                UNIQUE KEY uq_kpi (kpi_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }
}
```

Register in `MigrationRunner::getMigrations()`.

### Step 4: Test Formula

```php
// In zeryon-kpi-engine tests
public function test_custom_formula_evaluation()
{
    $evaluator = new KpiFormulaEvaluator();
    $result = $evaluator->evaluate(
        ['type' => 'custom_formula', 'expression' => '(deals_closed / deals_total) * 100'],
        ['deals_closed' => 15, 'deals_total' => 20]
    );
    $this->assertEquals(75.0, $result);
}
```

---

## Adding a New External Source

New data sources (CRM, HR, custom APIs) are added via adapters.

### Step 1: Implement AdapterInterface

**File:** `zeryon-ingestion/src/Adapters/MyCustomAdapter.php`

```php
namespace Zeryon\Ingestion\Adapters;

class MyCustomAdapter implements AdapterInterface
{
    public function getName(): string
    {
        return 'My Custom System';
    }

    public function authenticate(array $credentials): void
    {
        $this->client = new \GuzzleHttp\Client([
            'base_uri' => $credentials['base_url'],
            'headers' => ['Authorization' => "Bearer {$credentials['api_key']}"]
        ]);
    }

    public function fetchUsers(int $since): array
    {
        $response = $this->client->get('/users', [
            'query' => ['updated_since' => date('c', $since)]
        ]);
        return json_decode($response->getBody(), true)['data'];
    }

    public function fetchKpiData(string $user_id, array $kpi_codes): array
    {
        $response = $this->client->get("/users/{$user_id}/kpis", [
            'query' => ['codes' => implode(',', $kpi_codes)]
        ]);
        return json_decode($response->getBody(), true)['data'];
    }

    public function supportsWebhook(): bool
    {
        return false;
    }
}
```

### Step 2: Register in IntegrationConfigSchema

**File:** `zeryon-ingestion/src/Config/IntegrationConfigSchema.php`

```php
public static function buildFactory(): array
{
    return [
        'generic_api' => GenericApiCrmAdapter::class,
        'salesforce' => SalesforceCrmAdapter::class,
        'hubspot' => HubspotCrmAdapter::class,
        'my_custom_system' => MyCustomAdapter::class,  // NEW
    ];
}
```

### Step 3: Add Job Configuration

**File:** REST API or `zeryon_ingestion_log` entry

```json
{
  "type": "external_ingestion",
  "adapter": "my_custom_system",
  "credentials": {
    "base_url": "https://mycustom.local/api/v1",
    "api_key": "sk_live_xxxxx"
  },
  "field_mapping": {
    "user_id_external": "id",
    "sales_conversions": "conversions"
  },
  "schedule": "daily"
}
```

### Step 4: Test Adapter

```php
public function test_my_custom_adapter_fetch_users()
{
    $adapter = new MyCustomAdapter();
    $adapter->authenticate(['base_url' => 'http://mock', 'api_key' => 'test']);

    // Mock HTTP client
    $mock = $this->mockGuzzleClient([
        'data' => [['id' => '1', 'name' => 'User 1']]
    ]);
    $adapter->client = $mock;

    $users = $adapter->fetchUsers(time() - 86400);
    $this->assertCount(1, $users);
}
```

---

## Adding a New Recommendation Rule

Recommendation rules are configurable, not hardcoded. Stored in database.

### Step 1: Add Rule Constant

**File:** `zeryon-roi-engine/src/RecommendationEvaluator.php`

```php
class RecommendationEvaluator
{
    const RULE_HIGH_ROI = 'high_roi';
    const RULE_LOW_COMPLETION = 'low_completion_rate';
    const RULE_TIME_OVERRUN = 'time_overrun';
    const RULE_NEGATIVE_KPI = 'negative_kpi_impact';
    const RULE_RETENTION_RISK = 'retention_risk';  // NEW
}
```

### Step 2: Implement Condition in Evaluator

```php
public function evaluate(RoiResult $roi): array
{
    $recommendations = [];

    // Existing rules...

    // NEW: Retention Risk Rule
    if ($this->detectRetentionRisk($roi)) {
        $recommendations[] = new Recommendation(
            training_id: $roi->training_id,
            rule_code: self::RULE_RETENTION_RISK,
            severity: 'warning',
            message: 'Training shows declining completion rates over time. Consider content refresh.',
            suggested_action: 'Review and update training materials.'
        );
    }

    return $recommendations;
}

private function detectRetentionRisk(RoiResult $roi): bool
{
    $trend = $this->queryCompletionTrend($roi->training_id);
    return $trend['slope'] < 0;  // Downward trend
}
```

### Step 3: Add Configurable Threshold

**Database:** `zeryon_options`

```php
// During setup
add_option('zeryon_rule_retention_risk_enabled', true);
add_option('zeryon_rule_retention_risk_min_completion_decline', 0.1);  // 10% decline threshold
```

**REST API to configure:**
```bash
curl -X POST /wp-json/zeryon/v1/recommendations/rules/retention_risk \
  -d '{ "enabled": true, "decline_threshold": 0.1 }'
```

### Step 4: Test Rule

```php
public function test_retention_risk_rule()
{
    $evaluator = new RecommendationEvaluator();

    $roi = $this->createRoiWithDecline(0.15);  // 15% decline
    $recommendations = $evaluator->evaluate($roi);

    $retention_rule = collect($recommendations)
        ->firstWhere('rule_code', RecommendationEvaluator::RULE_RETENTION_RISK);
    $this->assertNotNull($retention_rule);
}
```

---

## Adding a New REST Endpoint

All REST endpoints serve from read models, authenticate via nonce + capability, and return typed responses.

### Step 1: Add Route in RouteRegistrar

**File:** `zeryon-rest-api/src/RouteRegistrar.php`

```php
public function registerRoutes(): void
{
    register_rest_route('zeryon/v1', '/trainings/(?P<training_id>\w+)/retention', [
        'methods' => 'GET',
        'callback' => [$this->controller, 'getTrainingRetention'],
        'permission_callback' => function () {
            return current_user_can('view_zeryon_analytics');
        },
        'args' => [
            'training_id' => [
                'type' => 'string',
                'required' => true,
                'validate_callback' => function ($id) {
                    return strlen($id) <= 255;
                }
            ]
        ]
    ]);
}
```

### Step 2: Create Controller Method

**File:** `zeryon-rest-api/src/Controllers/TrainingController.php`

```php
public function getTrainingRetention(\WP_REST_Request $request): \WP_REST_Response
{
    $training_id = $request->get_param('training_id');

    // Query read model (not aggregate)
    $retention_data = $this->repository->getRetentionTrend($training_id);

    if (!$retention_data) {
        return new \WP_REST_Response(['error' => 'Not found'], 404);
    }

    // Transform to DTO
    $transformer = new RetentionTransformer();
    $response = $transformer->transform($retention_data);

    return new \WP_REST_Response($response, 200);
}
```

### Step 3: Add Capability Check

Already included in `permission_callback` above. Verify user can `view_zeryon_analytics`:

```php
register_rest_route('zeryon/v1', '/trainings/(?P<training_id>\w+)/delete', [
    'methods' => 'DELETE',
    'callback' => [$this->controller, 'deleteTraining'],
    'permission_callback' => function () {
        // Only admins can delete
        return current_user_can('manage_options');
    }
]);
```

### Step 4: Add Response Transformer (Optional)

**File:** `zeryon-rest-api/src/Transformers/RetentionTransformer.php`

```php
class RetentionTransformer
{
    public function transform(array $data): array
    {
        return [
            'training_id' => $data['training_id'],
            'completion_rate_trend' => [
                'period' => $data['period'],
                'current' => round($data['current_rate'], 2),
                'previous' => round($data['previous_rate'], 2),
                'change_percent' => round(($data['current_rate'] - $data['previous_rate']) * 100, 1),
                'trend_direction' => $data['current_rate'] > $data['previous_rate'] ? 'up' : 'down'
            ]
        ];
    }
}
```

### Step 5: Test Endpoint

```php
public function test_get_training_retention_endpoint()
{
    $this->actingAs($this->adminUser);

    $response = $this->getJson('/wp-json/zeryon/v1/trainings/course-123/retention');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'training_id',
            'completion_rate_trend' => ['period', 'current', 'previous', 'change_percent']
        ]);
}
```

---

## Coding Standards

All plugins follow strict PHP conventions:

### 1. Strict Types
Every file starts with:
```php
declare(strict_types=1);
```

### 2. Type Hints (Required)
```php
public function compute(
    string $trainingId,
    string $userId,
    float $kpiValue,
    array $config
): RoiResult
```

### 3. Database Queries (Prepared Statements Only)
```php
// CORRECT: Always use wpdb->prepare()
$results = $wpdb->get_results(
    $wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}zeryon_users WHERE wp_user_id = %d",
        $user_id
    )
);

// WRONG: String concatenation (SQL injection risk)
$results = $wpdb->get_results("SELECT * FROM wp_zeryon_users WHERE id = '$user_id'");
```

### 4. UUID Generation
```php
use Zeryon\Core\ValueObjects\UserId;

$userId = UserId::generate();  // Generates UUID v4
$uuid = $userId->toString();   // Returns UUID string
```

### 5. PSR-4 Autoloading
Directory structure mirrors namespace:
```
zeryon-core/src/Container/ZeryonContainer.php
→ namespace Zeryon\Core\Container
```

### 6. Event Emission Pattern
```php
// Emit domain event
do_action(
    'zeryon_event_dispatched',
    new CourseCompletedEvent(
        userId: $userId,
        trainingId: $trainingId,
        completedAt: time()
    )
);

// Listen for event
add_action('zeryon_event_dispatched', function (EventInterface $event) {
    if ($event instanceof CourseCompletedEvent) {
        // Process event
    }
});
```

### 7. Error Handling
```php
try {
    $result = $this->compute($input);
} catch (\InvalidArgumentException $e) {
    // Log and return error response
    error_log("ZERYON: {$e->getMessage()}");
    return new \WP_Error('invalid_input', $e->getMessage(), ['status' => 400]);
} catch (\Exception $e) {
    // Unexpected error
    error_log("ZERYON FATAL: {$e->getMessage()}");
    return new \WP_Error('internal_error', 'An unexpected error occurred', ['status' => 500]);
}
```

---

## Running Tests Locally

### PHPUnit (Backend)

```bash
# From plugin directory
cd /var/www/html/wp-content/plugins/zeryon-core

# Run all tests
vendor/bin/phpunit

# Run specific test file
vendor/bin/phpunit tests/Unit/Container/ZeryonContainerTest.php

# Run with coverage
vendor/bin/phpunit --coverage-html coverage/
```

**Configuration:** `phpunit.xml` in each plugin root

```xml
<phpunit>
    <testsuites>
        <testsuite name="Unit">
            <directory suffix="Test.php">./tests/Unit</directory>
        </testsuite>
    </testsuites>
</phpunit>
```

### Vitest (Frontend - Dashboard)

```bash
# From dashboard plugin
cd /var/www/html/wp-content/plugins/zeryon-dashboard

# Install dependencies
npm install

# Run tests
npm test

# Run with coverage
npm run test:coverage

# Watch mode (auto-rerun on changes)
npm run test:watch
```

**Configuration:** `vitest.config.ts`

```typescript
import { defineConfig } from 'vitest/config';
import react from '@vitejs/plugin-react';

export default defineConfig({
    plugins: [react()],
    test: {
        environment: 'jsdom',
        globals: true
    }
});
```

### Integration Tests (Full Pipeline)

```bash
# Test LearnDash hook → Event → KPI snapshot job
wp eval 'do_action("zeryon_test_full_pipeline");'

# Check job executed
wp db query "SELECT * FROM zeryon_jobs WHERE job_type='kpi_snapshot' ORDER BY created_at DESC LIMIT 1;" --table
```

---

## Plugin Activation Order (Exact)

Must activate in this order due to dependencies. Violations cause errors.

1. **zeryon-core** — Provides DI container, config, contracts
2. **zeryon-data-store** — Creates all tables via migrations
3. **zeryon-event-store** — Initializes event store, registers consumers
4. **zeryon-bridge-learndash** — Registers LearnDash hooks
5. **zeryon-ingestion** — Registers integration adapters
6. **zeryon-kpi-engine** — Initializes KPI services
7. **zeryon-cohort-engine** — Initializes cohort matching
8. **zeryon-roi-engine** — Initializes ROI calculation
9. **zeryon-job-runner** — Initializes job scheduler
10. **zeryon-rest-api** — Registers REST routes
11. **zeryon-dashboard** — Mounts React admin page
12. **zeryon-gdpr** — Initializes GDPR workflows

**Why This Order?**
- Core must load first (DI container required by all)
- Data Store must load second (tables must exist before any plugin writes)
- Event Store before bridges (events must be captured)
- Domain engines before job runner (jobs execute these engines)
- REST API before Dashboard (API must be available)
- GDPR last (can wrap all other plugins)

---

## Development Workflow

### 1. Setup Local Environment
```bash
# Clone repo, copy plugins to wp-content/plugins/
# Activate in order (see above)
# Verify: wp eval 'echo "ZERYON Online";'
```

### 2. Make Code Changes
```bash
# Edit plugin file, e.g., KpiFormulaEvaluator.php
nano /var/www/html/wp-content/plugins/zeryon-kpi-engine/src/KpiFormulaEvaluator.php
```

### 3. Run Tests
```bash
# Unit test changed class
vendor/bin/phpunit tests/Unit/KpiFormulaEvaluatorTest.php

# Integration test full flow
wp eval 'do_action("zeryon_test_integration_kpi_snapshot");'
```

### 4. Check Audit Log
```bash
# Any computation creates audit log entry
wp db query "SELECT * FROM zeryon_audit_log ORDER BY created_at DESC LIMIT 10;" --table
```

### 5. Commit
```bash
git add .
git commit -m "feat(kpi-engine): add custom formula evaluation"
```

---

## Key Interfaces (Contracts)

All inter-plugin communication uses these interfaces (defined in `zeryon-core`):

```php
// EventInterface — Domain event
interface EventInterface {
    public function getType(): string;
    public function getAggregateType(): string;
    public function getAggregateId(): string;
    public function getPayload(): array;
    public function getOccurredAt(): int;
}

// RepositoryInterface — Data access
interface RepositoryInterface {
    public function save(object $aggregate): void;
    public function findById(string $id): ?object;
}

// JobInterface — Async job
interface JobInterface {
    public function getType(): string;
    public function handle(array $payload): void;
}

// AdapterInterface — External system integration
interface AdapterInterface {
    public function authenticate(array $credentials): void;
    public function fetchUsers(int $since): array;
    public function fetchKpiData(string $userId, array $kpiCodes): array;
}
```

---

## Common Issues & Solutions

| Issue | Cause | Solution |
|-------|-------|----------|
| "Class not found" | Autoloader not registered | Check plugin header has `declare(strict_types=1)` and `spl_autoload_register()` |
| "Table not found" | Migrations didn't run | `wp plugin deactivate zeryon-data-store && wp plugin activate zeryon-data-store` |
| "Event not processed" | Outbox processor not running | Verify WP-Cron enabled or server cron configured |
| "REST 403 Forbidden" | Missing capability | `wp user add-cap {user_id} view_zeryon_analytics` |
| "Dashboard blank" | React bundle not built | `npm run build` in zeryon-dashboard |
| "ROI not computing" | Job state machine stuck | Check `zeryon_jobs` table for FAILED status, review error log |

---

**Last Updated:** 2026-03-21 | **Maintainer:** ZERYON Team | **License:** GPL v2+
