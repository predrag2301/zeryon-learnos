<?php

declare(strict_types=1);

namespace Zeryon\EventStore\Events;

use Zeryon\EventStore\BaseEvent;
use Zeryon\EventStore\EventTypes;

/**
 * Event fired when ROI is computed
 */
class RoiComputedEvent extends BaseEvent
{
    /**
     * Create a RoiComputedEvent
     *
     * @param string $trainingId Training ID
     * @param string $cohortId Cohort ID
     * @param string $roiResultId ROI result ID
     * @param float $roiPercentage ROI percentage
     * @param int $periodStart Period start timestamp
     * @param int $periodEnd Period end timestamp
     * @param string $computationVersion Plugin version at computation time
     * @return self
     */
    public static function create(
        string $trainingId,
        string $cohortId,
        string $roiResultId,
        float $roiPercentage,
        int $periodStart,
        int $periodEnd,
        string $computationVersion
    ): self {
        return new self(
            EventTypes::ROI_COMPUTED,
            'roi',
            $roiResultId,
            [
                'training_id'         => $trainingId,
                'cohort_id'           => $cohortId,
                'roi_result_id'       => $roiResultId,
                'roi_percentage'      => $roiPercentage,
                'period_start'        => $periodStart,
                'period_end'          => $periodEnd,
                'computation_version' => $computationVersion,
            ],
            time()
        );
    }
}
