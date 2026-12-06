<?php

namespace App\Auth;

use App\Models\ProjectMember;

class ProjectPermissions
{
    public static function getRole(int $userId, int $projectId): ?string
    {
        if ($userId <= 0 || $projectId <= 0) {
            return null;
        }

        $members = ProjectMember::getAll(
            'user_id = ? AND project_id = ?',
            [$userId, $projectId],
            null,
            1
        );

        $member = $members[0] ?? null;

        return $member?->getRole();
    }

    public static function canView(int $userId, int $projectId): bool
    {
        return self::getRole($userId, $projectId) !== null;
    }

    public static function canEditTasks(int $userId, int $projectId): bool
    {
        return in_array(
            self::getRole($userId, $projectId),
            ['owner', 'editor'],
            true
        );
    }

    public static function canManageProject(int $userId, int $projectId): bool
    {
        return self::getRole($userId, $projectId) === 'owner';
    }
}
