<?php

namespace App\Controllers;

use App\Auth\ProjectPermissions;
use App\Core\AuthenticatedController;
use App\Models\Attachment;
use App\Models\Task;
use App\Security\Csrf;
use App\Services\AttachmentService;
use Framework\Http\HttpException;
use Framework\Http\Request;
use Framework\Http\Responses\Response;
use Framework\Http\UploadedFile;
use InvalidArgumentException;
use Throwable;
use App\Responses\DownloadResponse;

class AttachmentController extends AuthenticatedController
{
    public function index(Request $request): Response
    {
        if (!$request->isGet()) {
            throw new HttpException(405);
        }

        $task = $this->requireTask(
            $request->get('task_id')
        );

        $attachments = array_map(
            fn(Attachment $attachment) => $this->attachmentData($attachment),
            $task->getAttachments()
        );

        return $this->json([
            'success' => true,
            'attachments' => $attachments
        ]);
    }

    public function upload(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        if (!Csrf::isValid($request, $this->app->getSession())) {
            throw new HttpException(403);
        }

        $task = $this->requireTask(
            $request->post('task_id'),
            true
        );

        $file = $request->file('file');

        if (!$file instanceof UploadedFile) {
            throw new HttpException(400);
        }

        try {
            $service = new AttachmentService();

            $attachment = $service->upload(
                $file,
                $task,
                $this->user->getId()
            );
        } catch (InvalidArgumentException $e) {
            return $this->json([
                'success' => false,
                'message' => $e->getMessage()
            ])->setStatusCode(400);
        } catch (Throwable $e) {
            error_log($e->getMessage());

            return $this->json([
                'success' => false,
                'message' => 'Prílohu sa nepodarilo uložiť.'
            ])->setStatusCode(500);
        }

        return $this->json([
            'success' => true,
            'attachment' => $this->attachmentData($attachment)
        ])->setStatusCode(201);
    }

    public function download(Request $request): Response
    {
        if (!$request->isGet()) {
            throw new HttpException(405);
        }

        $attachment = $this->requireAttachment(
            $request->get('id')
        );

        $service = new AttachmentService();
        $path = $service->getPath($attachment);

        if (!is_file($path) || !is_readable($path)) {
            throw new HttpException(404);
        }

        $content = @file_get_contents($path);

        if ($content === false) {
            throw new HttpException(404);
        }

        return new DownloadResponse(
            $content,
            $attachment->getOriginalName()
        );
    }

    public function delete(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        if (!Csrf::isValid($request, $this->app->getSession())) {
            throw new HttpException(403);
        }

        $attachment = $this->requireAttachment(
            $request->post('id'),
            true
        );

        $service = new AttachmentService();
        $fileRemoved = $service->delete($attachment);

        return $this->json([
            'success' => true,
            'file_removed' => $fileRemoved
        ]);
    }

    private function requireAttachment(
        mixed $idInput,
        bool $requireEdit = false
    ): Attachment {
        $id = filter_var($idInput, FILTER_VALIDATE_INT);

        if (!is_int($id) || $id <= 0) {
            throw new HttpException(400);
        }

        $attachment = Attachment::getOne($id);

        if ($attachment === null) {
            throw new HttpException(404);
        }

        $this->requireTask(
            $attachment->getTaskId(),
            $requireEdit
        );

        return $attachment;
    }

    private function requireTask(mixed $idInput, bool $requireEdit = false): Task
    {
        $id = filter_var($idInput, FILTER_VALIDATE_INT);

        if (!is_int($id) || $id <= 0) {
            throw new HttpException(400);
        }

        $task = Task::getOne($id);

        if ($task === null) {
            throw new HttpException(404);
        }

        $role = ProjectPermissions::getRole(
            $this->user->getId(),
            $task->getProjectId()
        );

        if ($role === null) {
            throw new HttpException(404);
        }

        if ($requireEdit &&
            !ProjectPermissions::canEditTasksForRole($role)) {
            throw new HttpException(403);
        }

        return $task;
    }

    private function attachmentData(Attachment $attachment): array
    {
        return [
            'id' => $attachment->getId(),
            'original_name' => $attachment->getOriginalName(),
            'mime_type' => $attachment->getMimeType(),
            'size_bytes' => $attachment->getSizeBytes(),
            'created_at' => $attachment->getCreatedAt(),
            'download_url' => $this->url('attachment.download', [
                'id' => $attachment->getId()
            ])
        ];
    }
}