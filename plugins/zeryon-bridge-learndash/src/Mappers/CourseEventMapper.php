<?php

declare(strict_types=1);

namespace Zeryon\BridgeLearnDash\Mappers;

/**
 * Maps LearnDash course events to ZERYON training identifiers
 */
class CourseEventMapper
{
    /**
     * Map course post ID to training ID
     *
     * @param int $coursePostId Course post ID
     * @return string String representation of post ID
     */
    public function mapCourseToTrainingId(int $coursePostId): string
    {
        return (string) $coursePostId;
    }

    /**
     * Get completion timestamp for user's course completion
     *
     * @param int $userId WordPress user ID
     * @param int $courseId Course post ID
     * @return int UNIX timestamp
     */
    public function getCompletionTimestamp(int $userId, int $courseId): int
    {
        // Try to get LearnDash course completion metadata
        $completionMeta = get_user_meta($userId, 'learndash_course_completed_' . $courseId, true);

        if ($completionMeta && is_array($completionMeta) && isset($completionMeta['time'])) {
            return (int) $completionMeta['time'];
        }

        // Fallback to current time
        return time();
    }

    /**
     * Get course title
     *
     * @param int $courseId Course post ID
     * @return string Course title
     */
    public function getCourseTitle(int $courseId): string
    {
        return get_the_title($courseId) ?: '';
    }
}
