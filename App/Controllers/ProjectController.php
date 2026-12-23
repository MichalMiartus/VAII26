<?php

namespace App\Controllers;

use App\Core\AuthenticatedController;
use App\Models\Project;
use Framework\Http\Request;
use Framework\Http\Responses\Response;
use Framework\Http\HttpException;
use App\Auth\ProjectPermissions;
use App\Models\ProjectMember;
use Framework\DB\Connection;
use App\Services\AttachmentService;

class ProjectController extends AuthenticatedController
{
    public function index(Request $request): Response
    {
        $userId = $this->user->getId();
        $projects = $this->getAccessibleProjects();
        $roles = ProjectMember::getRolesForUser($userId);

        $projectItems = [];

        foreach ($projects as $project) {
            $role = $roles[$project->getId()] ?? null;

            $projectItems[] = [
                'project' => $project,
                'tasks' => $project->getTasks(),
                'canManageProject' => ProjectPermissions::canManageProjectForRole($role)
            ];
        }

        return $this->html([
            'projectItems' => $projectItems
        ]);
    }


    public function add(Request $request): Response
    {
        return $this->html([
            'project' => new Project()
        ], 'form');
    }


    public function save(Request $request): Response
    {
        $this->requireValidPost($request);

        $name = $this->validateText($request->post('name'), 150);
        $description = $this->validateText($request->post('description'), 10000, required: false);
        $type = $request->post('type');

        if (!in_array($type, ['personal', 'team'], true)) {
            throw new HttpException(400);
        }

        $id = $this->requireFormId($request->post('id'));
        $isNew = $id === 0;


        if (!$isNew) {
            $project = $this->requireOwnedProject($id);

            if ($project->getType() === 'team' && $type === 'personal' &&
                $project->hasOtherMembers($this->user->getId())) {
                throw new HttpException(400);
            }
        } else {
            $project = new Project();
            $project->setCreatedAt(date('Y-m-d H:i:s'));
        }

        $project->setName($name);
        $project->setDescription(
            $description === '' ? null : $description
        );
        $project->setType($type);

        $db = Connection::getInstance();
        $db->beginTransaction();

        try {
            $project->save();

            if ($isNew) {
                $member = new ProjectMember();
                $member->setProjectId($project->getId());
                $member->setUserId($this->user->getId());
                $member->setRole('owner');
                $member->save();
            }

            $db->commit();
        } catch (\Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            throw $exception;
        }

        return $this->redirect($this->url('project.index'));
    }


    public function edit(Request $request): Response
    {
        $id = $this->requirePositiveId($request->get('id'));

        $project = $this->requireOwnedProject($id);

        $hasOtherMembers = $project->getType() === 'team' && $project->hasOtherMembers($this->user->getId());

        return $this->html([
            'project' => $project,
            'hasOtherMembers' => $hasOtherMembers
        ], 'form');
    }

    public function delete(Request $request): Response
    {
        $this->requireValidPost($request);

        $id = $this->requirePositiveId($request->post('id'));
        $project = $this->requireOwnedProject($id);

        $attachments = $project->getAttachments();

        $project->delete();

        $service = new AttachmentService();
        $service->deleteFiles($attachments);

        return $this->redirect($this->url('project.index'));
    }

    public function show(Request $request): Response
    {
        $id = $this->requirePositiveId($request->get('id'));
        $userId = $this->user->getId();

        $project = Project::getOne($id);

        if ($project === null) {
            throw new HttpException(404);
        }

        $role = ProjectPermissions::getRole($userId, $id);

        if ($role === null) {
            throw new HttpException(404);
        }

        $tasks = $project->getTasks();
        $tasksByStatus = [];

        foreach ($tasks as $task) {
            $tasksByStatus[$task->getStatus()][] = $task;
        }

        $totalTasks = count($tasks);
        $completedTasks = count($tasksByStatus['done'] ?? []);

        $progress = $totalTasks > 0 ? round($completedTasks / $totalTasks * 100) : 0;

        $assignableMembers = [];

        foreach ($project->getMembers() as $member) {
            if (!ProjectPermissions::canEditTasksForRole($member->getRole())) {
                continue;
            }

            $memberUser = $member->getUser();

            if ($memberUser !== null) {
                $assignableMembers[$member->getId()] = $memberUser->getName();
            }
        }

        return $this->html([
            'project' => $project,
            'tasksByStatus' => $tasksByStatus,
            'totalTasks' => $totalTasks,
            'completedTasks' => $completedTasks,
            'progress' => $progress,
            'role' => $role,
            'canEditTasks' => ProjectPermissions::canEditTasksForRole($role),
            'canManageProject' => ProjectPermissions::canManageProjectForRole($role),
            'assignableMembers' => $assignableMembers
        ]);
    }

}
