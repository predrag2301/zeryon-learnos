<?php

declare(strict_types=1);

namespace Zeryon\EventStore;

/**
 * Event type constants
 */
class EventTypes
{
    // User events
    public const USER_REGISTERED = 'user.registered';
    public const USER_PROFILE_UPDATED = 'user.profile_updated';

    // Training events
    public const TRAINING_ENROLLED = 'training.enrolled';
    public const TRAINING_COMPLETED = 'training.completed';
    public const TRAINING_QUIZ_COMPLETED = 'training.quiz_completed';
    public const TRAINING_TIME_RECORDED = 'training.time_recorded';

    // KPI events
    public const KPI_SNAPSHOT_BASELINE = 'kpi.snapshot_baseline_taken';
    public const KPI_SNAPSHOT_POSTLAG = 'kpi.snapshot_postlag_taken';
    public const KPI_EXTERNAL_INGESTED = 'kpi.external_data_ingested';

    // ROI events
    public const ROI_COMPUTED = 'roi.computed';

    // Cohort events
    public const COHORT_REBUILT = 'cohort.rebuilt';

    // GDPR events
    public const GDPR_ERASURE_REQUESTED = 'gdpr.erasure_requested';
    public const GDPR_ERASURE_COMPLETED = 'gdpr.erasure_completed';
}
