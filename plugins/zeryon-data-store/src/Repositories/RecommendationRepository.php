<?php

declare(strict_types=1);

namespace Zeryon\DataStore\Repositories;

/**
 * Recommendation repository for rule-based suggestions
 */
class RecommendationRepository extends AbstractRepository
{
    /**
     * Insert a recommendation
     *
     * @param array<string, mixed> $data Recommendation data
     * @return string The recommendation ID
     */
    public function insert(array $data): string
    {
        $id = $this->generateUuid();
        $data['id'] = $id;
        $data['generated_at'] = $data['generated_at'] ?? $this->now();

        parent::insert('zeryon_recommendations', $data);

        return $id;
    }

    /**
     * Find recommendations for a training
     *
     * @param string $trainingId
     * @param bool $activeOnly Only return non-dismissed recommendations
     * @return array<array>
     */
    public function findByTrainingId(string $trainingId, bool $activeOnly = true): array
    {
        $table = $this->getTableName('zeryon_recommendations');
        $sql = "SELECT * FROM $table WHERE training_id = %s";

        if ($activeOnly) {
            $sql .= " AND is_dismissed = 0";
        }

        $sql .= " ORDER BY generated_at DESC";

        $rows = $this->query($sql, $trainingId);

        return $rows ? array_map(fn($r) => (array) $r, $rows) : [];
    }

    /**
     * Dismiss a recommendation
     *
     * @param string $id
     */
    public function dismiss(string $id): void
    {
        $this->update('zeryon_recommendations', ['is_dismissed' => 1], ['id' => $id]);
    }
}
