<?php

declare(strict_types=1);

namespace Zeryon\RoiEngine;

use Zeryon\DataStore\Repositories\RoiResultRepository;
use Zeryon\DataStore\Repositories\TrainingEventRepository;

/**
 * Builds and refreshes read models for dashboard consumption
 */
class ReadModelBuilder
{
    private RoiResultRepository $repository;
    private TrainingEventRepository $eventRepository;

    public function __construct()
    {
        $this->repository = new RoiResultRepository();
        $this->eventRepository = new TrainingEventRepository();
    }

    /**
     * Refresh ROI summary read model for a training
     *
     * @param string $trainingId
     * @param int $periodStart
     * @param int $periodEnd
     * @return void
     */
    public function refreshRoiSummary(string $trainingId, int $periodStart, int $periodEnd): void
    {
        // Get the training post title
        $training = get_post((int) $trainingId);
        $trainingName = $training ? $training->post_title : $trainingId;

        // Find latest ROI result for this training
        $roiResult = $this->repository->findLatestByTraining($trainingId);

        if (!$roiResult) {
            return;
        }

        // Update or insert read model row
        $this->repository->upsertRoiSummary([
            'training_id'       => $trainingId,
            'training_name'     => $trainingName,
            'period_label'      => $this->getPeriodLabel($periodStart, $periodEnd),
            'roi_percentage'    => $roiResult['roi_percentage'],
            'total_cost_eur'    => $roiResult['total_cost_eur'],
            'total_benefit_eur' => $roiResult['total_benefit_eur'],
            'included_users'    => $roiResult['included_users'],
            'computed_at'       => time(),
        ]);
    }

    /**
     * Refresh training ranking read model
     *
     * @param string $periodLabel Period label like "Q1 2025"
     * @return void
     */
    public function refreshTrainingRanking(string $periodLabel): void
    {
        // Get all ROI summaries for this period
        $summaries = $this->repository->findRoiSummariesByPeriod($periodLabel);

        // Sort by ROI percentage DESC
        usort($summaries, fn($a, $b) => (float) $b['roi_percentage'] <=> (float) $a['roi_percentage']);

        // Clear existing ranking for period
        $this->repository->clearTrainingRankingByPeriod($periodLabel);

        // Insert new ranking
        foreach ($summaries as $rank => $summary) {
            $this->repository->insertTrainingRanking([
                'period_label'   => $periodLabel,
                'training_id'    => $summary['training_id'],
                'training_name'  => $summary['training_name'],
                'rank'           => $rank + 1,
                'roi_percentage' => $summary['roi_percentage'],
            ]);
        }
    }

    /**
     * Refresh recommendations read model for a training
     *
     * Reads from zeryon_recommendations for this training_id and writes to
     * zeryon_rm_recommendations, keeping only the most recent non-dismissed
     * recommendation per (training_id, flag_type) combination.
     *
     * @param string $trainingId
     * @return void
     */
    public function refreshRecommendations(string $trainingId): void
    {
        global $wpdb;

        $table_rec = $wpdb->prefix . 'zeryon_recommendations';
        $table_rm = $wpdb->prefix . 'zeryon_rm_recommendations';

        // Get the most recent recommendation per flag_type for this training
        $recommendations = $wpdb->get_results($wpdb->prepare(
            "SELECT
                training_id,
                flag_type,
                severity,
                title,
                message,
                roi_result_id,
                created_at,
                dismissed_at
            FROM {$table_rec}
            WHERE training_id = %s AND deleted_at IS NULL
            ORDER BY created_at DESC",
            $trainingId
        ), ARRAY_A);

        if (empty($recommendations)) {
            return;
        }

        // Group by flag_type, keeping only the most recent
        $grouped = [];
        foreach ($recommendations as $rec) {
            $flagType = $rec['flag_type'];
            if (!isset($grouped[$flagType])) {
                $grouped[$flagType] = $rec;
            }
        }

        // Clear existing recommendations for this training in the read model
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$table_rm} WHERE training_id = %s",
            $trainingId
        ));

        // Insert the most recent recommendations
        foreach ($grouped as $rec) {
            $wpdb->query($wpdb->prepare(
                "INSERT INTO {$table_rm} (
                    training_id,
                    flag_type,
                    severity,
                    title,
                    message,
                    roi_result_id,
                    generated_at,
                    is_dismissed,
                    refreshed_at
                ) VALUES (%s, %s, %s, %s, %s, %s, %d, %d, %d)",
                $rec['training_id'],
                $rec['flag_type'],
                $rec['severity'],
                $rec['title'],
                $rec['message'],
                $rec['roi_result_id'],
                (int) $rec['created_at'],
                $rec['dismissed_at'] ? 1 : 0,
                time()
            ));
        }
    }

    /**
     * Refresh KPI trends read model
     *
     * @param string $trainingId
     * @param string $kpiId
     * @param int $periodStart
     * @return void
     */
    public function refreshKpiTrends(string $trainingId, string $kpiId, int $periodStart): void
    {
        // This would compute baseline, post-lag, and delta averages
        // for KPI across cohort and write to trend read model
        // Implementation depends on specific snapshot data available
    }

    /**
     * Get human-readable period label
     *
     * @param int $periodStart UNIX timestamp
     * @param int $periodEnd UNIX timestamp
     * @return string Period label (e.g., "Q1 2025" or "2025-01")
     */
    public function getPeriodLabel(int $periodStart, int $periodEnd): string
    {
        $startDate = new \DateTime();
        $startDate->setTimestamp($periodStart);

        $month = (int) $startDate->format('m');
        $year = (int) $startDate->format('Y');

        // Determine quarter
        $quarter = (int) ceil($month / 3);
        return "Q{$quarter} {$year}";
    }
}
