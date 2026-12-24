<?php

namespace App\Models;

use Framework\Core\Model;
use Framework\DB\Connection;

class Task extends Model
{
    protected ?int $id = null;
    protected ?string $title = null;
    protected ?string $description = null;
    protected ?string $status = 'todo';
    protected ?string $priority = 'medium';
    protected ?string $due_date = null;
    protected ?int $project_id = null;

    protected ?int $assigned_member_id = null;

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function getPriority(): string
    {
        return $this->priority;
    }

    public function setPriority(string $priority): void
    {
        $this->priority = $priority;
    }

    public function getDueDate(): ?string
    {
        return $this->due_date;
    }

    public function setDueDate(?string $due_date): void
    {
        $this->due_date = $due_date;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProjectId(): ?int
    {
        return $this->project_id;
    }

    public function setProjectId(?int $project_id): void
    {
        $this->project_id = $project_id;
    }

    public function getAttachments(): array
    {
        return $this->getAllRelated(Attachment::class, 'task_id');
    }

    public function getAssignedMemberId(): ?int
    {
        return $this->assigned_member_id;
    }

    public function setAssignedMemberId(?int $assignedMemberId): void
    {
        $this->assigned_member_id = $assignedMemberId;
    }

    public static function unassignMember(int $memberId): void
    {
        $stmt = Connection::getInstance()->prepare(
            'UPDATE tasks
                 SET assigned_member_id = NULL
                 WHERE assigned_member_id = ?'
        );

        $stmt->execute([$memberId]);
    }
}