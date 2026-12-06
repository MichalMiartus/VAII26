<?php

namespace App\Models;

use Framework\Core\Model;
use InvalidArgumentException;

class ProjectMember extends Model
{
    protected static ?string $tableName = 'project_members';

    protected ?int $id = null;
    protected ?int $project_id = null;
    protected ?int $user_id = null;
    protected ?string $role = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProjectId(): ?int
    {
        return $this->project_id;
    }

    public function setProjectId(int $projectId): void
    {
        $this->project_id = $projectId;
    }

    public function getUserId(): ?int
    {
        return $this->user_id;
    }

    public function setUserId(int $userId): void
    {
        $this->user_id = $userId;
    }

    public function getRole(): ?string
    {
        return $this->role;
    }

    public function setRole(string $role): void
    {
        if (!in_array($role, ['owner', 'editor', 'viewer'], true)) {
            throw new InvalidArgumentException('Neplatná rola.');
        }

        $this->role = $role;
    }
}
