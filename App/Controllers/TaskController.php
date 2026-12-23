<?php

namespace App\Controllers;

use App\Core\AuthenticatedController;
use App\Models\Task;
use Framework\Http\Request;
use Framework\Http\Responses\Response;
use Framework\Http\HttpException;
use App\Auth\ProjectPermissions;
use App\Services\AttachmentService;
use App\Models\ProjectMember;

class TaskController extends AuthenticatedController
{
    public function index(Request $request): Response
    {
        throw new HttpException(404);
    }

    public function save(Request $request): Response
    {
        $this->requireValidPost($request);

        $title = $this->validateText($request->post('title'), 255);
        $description = $this->validateText($request->post('description'), 10000, required: false);
        $status = $request->post('status');
        $priority = $request->post('priority');

        if (!in_array($status, ['todo', 'in_progress', 'done'], true)
            || !in_array($priority, ['low', 'medium', 'high'], true)) {
            throw new HttpException(400);
        }


        $dueDate = $this->validateText($request->post('due_date'), 10, required: false);

        if ($dueDate !== '') {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $dueDate);

            if ($date === false
                || $date->format('Y-m-d') !== $dueDate
                || (int)$date->format('Y') < 1000) {
                throw new HttpException(400);
            }
        }


        $projectId = $this->requirePositiveId($request->post('project_id'));

        if (!ProjectPermissions::canEditTasks(
            $this->user->getId(),
            $projectId
        )) {
            throw new HttpException(403);
        }

        $wantsJson = $request->wantsJson();
        $idInput = $request->post('id');

        $id = $wantsJson ? $this->requirePositiveId($idInput) : $this->requireFormId($idInput);

        if ($id > 0) {
            $task = $this->requireExistingTask($id);

            if ($task->getProjectId() !== $projectId) {
                throw new HttpException(404);
            }
        } else {
            $task = new Task();
        }

        $assignedMemberInput = $request->post('assigned_member_id');
        $assignedMemberId = null;
        $member = null;

        if ($assignedMemberInput !== '') {
            $assignedMemberId = $this->requirePositiveId($assignedMemberInput);

            $member = ProjectMember::getOne($assignedMemberId);

            if ($member === null
                || $member->getProjectId() !== $projectId
                || !ProjectPermissions::canEditTasksForRole($member->getRole())) {
                throw new HttpException(400);
            }
        }

        $task->setTitle($title);
        $task->setDescription($description === '' ? null : $description);
        $task->setStatus($status);
        $task->setPriority($priority);
        $task->setDueDate($dueDate === '' ? null : $dueDate);
        $task->setProjectId($projectId);
        $task->setAssignedMemberId($assignedMemberId);

        $task->save();

        if ($wantsJson) {
            return $this->json([
                'success' => true,
                'task' => [
                    'id' => $task->getId(),
                    'title' => $task->getTitle(),
                    'description' => $task->getDescription(),
                    'status' => $task->getStatus(),
                    'priority' => $task->getPriority(),
                    'due_date' => $task->getDueDate(),
                    'assigned_member_id' => $task->getAssignedMemberId(),
                    'assigned_member_name' => $member?->getUser()?->getName()
                ]
            ]);
        }

        return $this->redirect(
            $this->url('project.show', ['id' => $projectId])
        );
    }

    public function delete(Request $request): Response
    {
        $this->requireValidPost($request);

        $id = $this->requirePositiveId($request->post('id'));
        $task = $this->requireExistingTask($id);
        $projectId = $task->getProjectId();

        if (!ProjectPermissions::canEditTasks(
            $this->user->getId(),
            $projectId
        )) {
            throw new HttpException(404);
        }

        $attachments = $task->getAttachments();

        $task->delete();

        $service = new AttachmentService();
        $service->deleteFiles($attachments);

        return $this->redirect(
            $this->url('project.show', ['id' => $projectId])
        );
    }

}