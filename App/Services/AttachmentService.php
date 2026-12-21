<?php

namespace App\Services;

use App\Models\Attachment;
use Framework\Http\UploadedFile;
use InvalidArgumentException;
use finfo;
use App\Models\Task;
use Framework\DB\Connection;
use RuntimeException;
use Throwable;

class AttachmentService
{
    private const STORAGE_PATH =
        __DIR__ . '/../../storage/attachments';

    private const MAX_SIZE = 2 * 1024 * 1024;

    private const ALLOWED_TYPES = [
        'pdf' => 'application/pdf',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg'
    ];

    public function getPath(Attachment $attachment): string
    {
        if ($attachment->getId() === null) {
            throw new InvalidArgumentException(
                'Príloha nemá identifikátor.'
            );
        }

        return self::STORAGE_PATH . '/' . $attachment->getId();
    }

    public function upload(UploadedFile $file, Task $task, int $userId): Attachment
    {
        $mimeType = $this->validate($file);

        $originalName = basename(
            str_replace('\\', '/', $file->getName())
        );

        if ($originalName === '' ||
            strlen($originalName) > 255 ||
            !mb_check_encoding($originalName, 'UTF-8') ||
            preg_match('/[\x00-\x1F\x7F]/', $originalName)) {
            throw new InvalidArgumentException(
                'Neplatný názov súboru.'
            );
        }

        if (!is_dir(self::STORAGE_PATH)) {
            if (!mkdir(self::STORAGE_PATH, 0750, true)
                && !is_dir(self::STORAGE_PATH)) {
                throw new RuntimeException(
                    'Nepodarilo sa vytvoriť úložisko.'
                );
            }
        }

        $attachment = new Attachment();
        $attachment->setTaskId($task->getId());
        $attachment->setUploadedBy($userId);
        $attachment->setOriginalName($originalName);
        $attachment->setMimeType($mimeType);
        $attachment->setSizeBytes($file->getSize());
        $attachment->setCreatedAt(date('Y-m-d H:i:s'));

        $connection = Connection::getInstance();
        $connection->beginTransaction();

        $pathToClean = null;

        try {
            $attachment->save();

            $path = $this->getPath($attachment);

            if (file_exists($path) || is_link($path)) {
                throw new RuntimeException(
                    'Súbor s týmto ID už existuje.'
                );
            }

            $pathToClean = $path;

            if (!$file->store($path)) {
                throw new RuntimeException(
                    'Súbor sa nepodarilo uložiť.'
                );
            }

            $connection->commit();

            return $attachment;
        } catch (Throwable $e) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }

            if ($pathToClean !== null && is_file($pathToClean)) {
                if (!unlink($pathToClean)) {
                    error_log('Nepodarilo sa odstrániť súbor: ' . $pathToClean);
                }
            }

            throw $e;
        }
    }

    public function delete(Attachment $attachment): bool
    {
        $attachment->delete();

        return $this->deleteFile($attachment);
    }

    public function deleteFile(Attachment $attachment): bool
    {
        $path = $this->getPath($attachment);

        if (!file_exists($path) && !is_link($path)) {
            return true;
        }

        if (!@unlink($path)) {
            error_log('Nepodarilo sa odstrániť súbor: ' . $path);
            return false;
        }

        return true;
    }

    public function deleteFiles(array $attachments): void
    {
        foreach ($attachments as $attachment) {
            $this->deleteFile($attachment);
        }
    }

    private function validate(UploadedFile $file): string
    {
        if (!$file->isOk()) {
            throw new InvalidArgumentException(
                'Súbor sa nepodarilo nahrať.'
            );
        }

        if ($file->getSize() <= 0 ||
            $file->getSize() > self::MAX_SIZE) {
            throw new InvalidArgumentException(
                'Súbor musí mať veľkosť od 1 bajtu do 2 MiB.'
            );
        }

        $extension = strtolower(
            pathinfo($file->getName(), PATHINFO_EXTENSION)
        );

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file->getFileTempPath());

        if (!isset(self::ALLOWED_TYPES[$extension]) ||
            self::ALLOWED_TYPES[$extension] !== $mimeType) {
            throw new InvalidArgumentException(
                'Nepodporovaný typ súboru.'
            );
        }

        return $mimeType;
    }
}