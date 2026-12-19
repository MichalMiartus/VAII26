<?php

namespace App\Models;

use Framework\Core\Model;

// Vytvorené s pomocou AI (ChatGPT).
class Attachment extends Model
{
    protected ?int $id = null;
    protected ?int $task_id = null;
    protected ?int $uploaded_by = null;
    protected ?string $original_name = null;
    protected ?string $mime_type = null;
    protected ?int $size_bytes = null;
    protected ?string $created_at = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTaskId(): ?int
    {
        return $this->task_id;
    }

    public function setTaskId(int $taskId): void
    {
        $this->task_id = $taskId;
    }

    public function getUploadedBy(): ?int
    {
        return $this->uploaded_by;
    }

    public function setUploadedBy(?int $uploadedBy): void
    {
        $this->uploaded_by = $uploadedBy;
    }

    public function getOriginalName(): ?string
    {
        return $this->original_name;
    }

    public function setOriginalName(string $originalName): void
    {
        $this->original_name = $originalName;
    }

    public function getMimeType(): ?string
    {
        return $this->mime_type;
    }

    public function setMimeType(string $mimeType): void
    {
        $this->mime_type = $mimeType;
    }

    public function getSizeBytes(): ?int
    {
        return $this->size_bytes;
    }

    public function setSizeBytes(int $sizeBytes): void
    {
        $this->size_bytes = $sizeBytes;
    }

    public function getCreatedAt(): ?string
    {
        return $this->created_at;
    }

    public function setCreatedAt(string $createdAt): void
    {
        $this->created_at = $createdAt;
    }

    public function getTask(): ?Task
    {
        return $this->getOneRelated(Task::class, 'task_id');
    }
}