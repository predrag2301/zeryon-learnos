# Phase 2 Architecture Notes

## Data Flow Walkthrough

### Scenario 1: LearnDash Course Completion

```
1. User completes course in LearnDash
2. LearnDash fires 'learndash_course_completed' hook
3. zeryon-bridge-learndash CourseCompletionHook intercepts:
   - Resolves WP user ID → ZERYON user UUID
   - Maps course post ID → training ID
   - Gets completion timestamp
   - Computes time spent (sum of all lesson time)
   - Generates SHA256 idempotency key
4. Creates TrainingCompletedEvent and appends to EventStore
5. Inserts training_event record to zeryon_training_events
6. Event outbox processor picks up event
7. [Phase 3] ROI engine consumes event and triggers:
   - KpiSnapshotJob for baseline
   - KpiSnapshotJob for post-lag (30 days later)
   - RoiComputationJob
```

### Scenario 2: CSV HR Data Ingestion

```
1. Admin uploads CSV file with HR KPI data
2. Job dispatcher enqueues ExternalIngestionJob with config:
   {
     "source_system": "csv_hr",
     "config": {
       "file_path": "/uploads/hr-data.csv"
     }
   }
3. ExternalIngestionJob handler executes:
   a. Instantiates CsvHrAdapter with file path
   b. Calls adapter->testConnection() (checks file exists)
   c. Gets list of all WP user emails
   d. Calls adapter->fetchKpiData(emails, from_ts, to_ts)
   e. CsvHrAdapter reads CSV, filters by email + date range
   f. For each record:
      - Validates (email, kpi_code, raw_value, timestamp)
      - Resolves email → ZERYON user ID (creates if needed)
      - Resolves kpi_code → KPI definition ID
      - Generates idempotency key
      - Checks for duplicates
      - Normalizes for insertion
      - Inserts to zeryon_external_kpi_data
      - Emits KpiExternalDataIngestedEvent
   g. Writes ingestion_log record
   h. Updates zeryon_last_ingestion_csv_hr option
4. Each KpiExternalDataIngestedEvent triggers:
   - KpiSnapshotJob (if training context available)
```

### Scenario 3: KPI Snapshot Computation

```
1. KpiSnapshotJob receives payload:
   {
     "user_id": "uuid",
     "kpi_id": "uuid",
     "training_id": "uuid",
     "snapshot_type": "baseline|post_lag",
     "period_start": 1234567890,
     "period_end": 1234567891
   }
2. Checks idempotency key (SHA256 hash of all parameters)
3. If snapshot exists, returns (no-op)
4. Gets KPI definition (formula_type, min_value, max_value)
5. Queries zeryon_external_kpi_data for all records in period
6. Computes aggregated value per formula:
   - latest: last value
   - average: mean of all values
   - sum: total of all values
7. Normalizes to 0-100 scale:
   normalized = ((raw - min) / (max - min)) * 100
   clamped to [0, 100]
8. Writes to zeryon_kpi_snapshots with:
   - raw_value (original aggregated value)
   - normalized_value (0-100 scale)
   - period_start/end (time window)
   - snapshot_type (baseline or post_lag)
9. Logs to audit_log with:
   - entity_type: kpi_snapshot
   - action: created
   - input_hash: idempotency key
   - output_hash: hash of normalized value (for reproducibility verification)
```

---

## Idempotency Strategy

### Training Events
```
idempotency_key = SHA256(wp_user_id | course_id | event_type | completed_at)
Prevents: Same user completing same course twice being recorded twice
Storage: zeryon_training_events.idempotency_key
Check: TrainingEventRepository::findByIdempotencyKey()
```

### External KPI Data
```
idempotency_key = SHA256(user_id | kpi_id | measured_at | source_system)
Prevents: CSV ingestion run creating duplicates if run twice
Storage: zeryon_external_kpi_data.idempotency_key
Check: IdempotencyChecker::exists()
```

### KPI Snapshots
```
idempotency_key = SHA256(user_id | kpi_id | training_id | snapshot_type | period_start | period_end)
Prevents: Same snapshot being computed twice (e.g., if job is retried)
Storage: zeryon_kpi_snapshots.idempotency_key
Check: KpiSnapshotRepository::findByIdempotencyKey()
```

### Jobs
```
idempotency_key = SHA256(job_type | JSON(payload))
Prevents: Duplicate job enqueuing for same operation
Storage: zeryon_jobs.idempotency_key
Behavior:
  - If job exists and DONE: return existing job ID (no re-run)
  - If job exists and PENDING/RUNNING: return existing job ID (already queued)
  - If job exists and FAILED: create new job (allow retry)
  - If no job exists: create new job
```

---

## State Machine Semantics

### Allowed Transitions
```
PENDING  → RUNNING  (only one per job type at a time)
PENDING  → FAILED   (if validation fails before starting)
RUNNING  → DONE     (successful completion)
RUNNING  → FAILED   (exception during execution)
DONE     → (none)   (terminal state)
FAILED   → (none)   (terminal state)
```

### Concurrency Control
```
When transitioning to RUNNING:
  SELECT COUNT(*) FROM zeryon_jobs
  WHERE job_type = ? AND status = 'RUNNING' AND id != ?
  FOR UPDATE;

  If count > 0: Raise StateMachineException

This prevents multiple jobs of same type running concurrently.
```

### Timestamps
```
started_at:  Set when transitioning to RUNNING
completed_at: Set when transitioning to DONE or FAILED
error_message: Set when transitioning to FAILED
```

---

## Adapter Pattern (Ingestion)

### Generic API CRM Adapter
```php
$config = [
    'endpoint_url' => 'https://crm.example.com/api/kpi',
    'api_key'      => 'secret-key',
    'kpi_field_map' => [
        'sales_revenue' => 'sales_kpi_code',
        'conversion_rate' => 'conversion_kpi_code'
    ]
];

$adapter = new GenericApiCrmAdapter($config);

// URL built: https://crm.example.com/api/kpi?email=user@example.com&from=2026-03-21&to=2026-03-22&api_key=secret-key

// Response expected:
[
  {
    "sales_revenue": 5000,
    "conversion_rate": 0.15,
    ...
  }
]

// Adapter maps and returns:
[
  ["user_email" => "user@example.com", "kpi_code" => "sales_kpi_code", "raw_value" => 5000, "measured_at" => 1234567890],
  ["user_email" => "user@example.com", "kpi_code" => "conversion_kpi_code", "raw_value" => 0.15, "measured_at" => 1234567890]
]
```

### CSV HR Adapter
```
CSV File Format:
user_email,kpi_code,raw_value,measured_date
alice@example.com,performance_rating,4.2,2026-03-20
alice@example.com,attendance_rate,0.97,2026-03-20
bob@example.com,performance_rating,3.8,2026-03-20

Adapter:
- Reads line by line with fgetcsv()
- Filters by email list
- Converts measured_date (Y-m-d) to timestamp
- Filters by date range
- Returns array of normalized records
```

---

## Hook Interception Points

### LearnDash Hooks

| Hook | Args | When | Handler |
|------|------|------|---------|
| `learndash_course_completed` | `[array $data]` | Course finished | CourseCompletionHook |
| `learndash_lesson_completed` | `[array $data]` | Lesson finished | LessonCompletionHook |
| `learndash_quiz_completed` | `[array $data]` | Quiz finished | QuizCompletionHook |
| `learndash_user_enrolled` | `int $user_id, int $course_id` | Enrollment | CourseEnrollmentHook |
| `learndash_update_lesson_progress` | `int $user_id, int $lesson_id, int $course_id, array $progress` | Progress update | TimeTrackingHook |

### ZERYON Hooks

| Hook | When | Purpose |
|------|------|---------|
| `zeryon_loaded` | On `plugins_loaded` (priority 5) | Container ready, boot plugins |
| `zeryon_bridge_learndash_activated` | Activation | Register hooks |
| `zeryon_ingestion_activated` | Activation | Setup options |
| `zeryon_job_runner_activated` | Activation | Schedule cron jobs |
| `zeryon_run_job_{type}` | WP-Cron fires | Execute job |
| `zeryon_process_outbox` | Every minute | Process event outbox |

---

## Error Handling Strategy

### Principle
All exceptions caught at **execution boundary**, logged with context, job transitioned to FAILED.

### Hook Handlers (CourseCompletionHook, etc.)
```php
try {
    // ... implementation
} catch (Throwable $e) {
    error_log('[ZERYON][BridgeLearnDash][CourseCompletion] ' . $e->getMessage());
    // Does NOT rethrow - hook handlers must not fail
}
```

### Job Handlers (KpiSnapshotJob, etc.)
```php
try {
    // ... implementation
} catch (Throwable $e) {
    // Transition to FAILED
    $stateMachine->transition($jobId, 'FAILED', $e->getMessage());
    // Log
    error_log("[ZERYON][JobRunner][$jobType][$jobId] Job failed: " . $e->getMessage());
    // Rethrow for logging at dispatch boundary
    throw $e;
}
```

### Job Dispatch (JobDispatcher::execute)
```php
try {
    $handler->handle($payload);
    $stateMachine->transition($jobId, 'DONE');
} catch (Throwable $e) {
    $stateMachine->transition($jobId, 'FAILED', $e->getMessage());
    error_log("[ZERYON][JobRunner][$jobType][$jobId] Job failed: " . $e->getMessage());
    throw $e;
}
```

### Logging Format
```
[ZERYON][PluginName][Component][Context] Message

Examples:
[ZERYON][BridgeLearnDash][CourseCompletion] Missing user or course data
[ZERYON][Ingestion][GenericApiCrm] Request error for user@example.com: Connection timeout
[ZERYON][JobRunner][kpi_snapshot][job-uuid] Error computing KPI snapshot: Division by zero
```

---

## Configuration Examples

### CSV Ingestion Job Payload
```php
$jobDispatcher->dispatch('external_ingestion', [
    'source_system' => 'csv_hr',
    'config' => [
        'file_path' => '/var/www/uploads/hr-data-2026-03-21.csv'
    ]
]);
```

### Generic API CRM Job Payload
```php
$jobDispatcher->dispatch('external_ingestion', [
    'source_system' => 'generic_api_crm',
    'config' => [
        'endpoint_url' => 'https://salesforce.example.com/api/kpi',
        'api_key'      => get_option('zeryon_salesforce_api_key'),
        'kpi_field_map' => [
            'revenue'     => 'sales_revenue_kpi',
            'deals_closed' => 'deals_closed_kpi'
        ]
    ]
]);
```

### KPI Snapshot Job Payload
```php
$jobDispatcher->dispatch('kpi_snapshot', [
    'user_id'       => $zeryonUserId,
    'kpi_id'        => $kpiDefinitionId,
    'training_id'   => $trainingId,
    'snapshot_type' => 'baseline',  // or 'post_lag'
    'period_start'  => strtotime('-30 days'),
    'period_end'    => time()
]);
```

---

## Performance Considerations

### Database Queries
- All use prepared statements (bound parameters)
- No N+1 queries
- Batch inserts recommended for large ingestion runs
- SELECT ... FOR UPDATE used only for state transitions

### Memory Usage
- CSV adapter streams line-by-line (low memory)
- API adapter fetches entire response (depends on API)
- KPI snapshot queries limited by date range window

### Scheduled Job Frequency
- Outbox processing: Every 1 minute
- Ingestion: Daily (01:00 UTC)
- Cohort rebuild: Daily (02:00 UTC)
- Retention: Weekly (Sunday 03:00 UTC)

### Optimization Opportunities (Phase 3)
- Index on `zeryon_training_events.idempotency_key`
- Index on `zeryon_external_kpi_data.idempotency_key`
- Index on `zeryon_jobs.idempotency_key`
- Batch snapshot computation for multiple KPIs

---

## Deployment Checklist

- [ ] Activate zeryon-core (if not already)
- [ ] Activate zeryon-data-store (if not already)
- [ ] Activate zeryon-event-store (if not already)
- [ ] Activate zeryon-bridge-learndash
- [ ] Activate zeryon-ingestion
- [ ] Activate zeryon-job-runner
- [ ] Verify WP-Cron enabled: `wp_remote_post(admin_url('admin-ajax.php?action=heartbeat'))`
- [ ] Test LearnDash hook by completing a course
- [ ] Verify event in `wp_zeryon_events` table
- [ ] Test CSV ingestion with sample file
- [ ] Verify ingestion log and external KPI data
- [ ] Monitor error logs for any exceptions

---

## Architecture Validation

Phase 2 satisfies the following architecture requirements:

✅ No WordPress core modification
✅ All domain logic in plugins
✅ All outputs deterministic
✅ All code fully type-hinted (PHP 8.0+)
✅ All DB access via prepared statements
✅ All exceptions caught at boundaries
✅ All repositories implement contract interfaces
✅ All events extend BaseEvent
✅ All jobs implement JobInterface
✅ Idempotent processing throughout
✅ No black-box AI decisions
✅ GDPR-compatible data model (anonymization support)
✅ Audit trail for all computations
✅ Comprehensive error logging

---

**End of Phase 2 Architecture Notes**
