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
use App\Security\Csrf;
use App\Services\AttachmentService;

class ProjectController extends AuthenticatedController
{
    public function index(Request $request): Response
    {
        $userId = $this->user->getId();
        $projects = $this->getAccessibleProjects();

        $projectItems = [];

        foreach ($projects as $project) {
            $projectItems[] = [
                'project' => $project,
                'tasks' => $project->getTasks(),
                'canManageProject' => ProjectPermissions::canManageProject(
                    $userId,
                    $project->getId()
                )
            ];
        }

        return $this->html([
            'projectItems' => $projectItems,
            'csrfToken' => Csrf::token($this->app->getSession())
        ]);
    }


    public function add(Request $request): Response
    {
        return $this->html([
            'project' => new Project(),
            'csrfToken' => Csrf::token($this->app->getSession())
        ], 'form');
    }


    public function save(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        if (!Csrf::isValid($request, $this->app->getSession())) {
            throw new HttpException(403);
        }


        $nameInput = $request->post('name');
        $descriptionInput = $request->post('description');
        $typeInput = $request->post('type');
        $idInput = $request->post('id');

        if (!is_string($nameInput)
            || !is_string($typeInput)
            || ($descriptionInput !== null
                && !is_string($descriptionInput))) {
            throw new HttpException(400);
        }

        $name = trim($nameInput);
        $description = trim($descriptionInput ?? '');
        $type = $typeInput;

        if ($name === '' || mb_strlen($name) > 150) {
            throw new HttpException(400);
        }

        if (mb_strlen($description) > 10000) {
            throw new HttpException(400);
        }

        if (!in_array($type, ['personal', 'team'], true)) {
            throw new HttpException(400);
        }

        if ($idInput === null || $idInput === '') {
            $id = 0;
        } else {
            $id = filter_var($idInput, FILTER_VALIDATE_INT);

            if (!is_int($id) || $id < 0) {
                throw new HttpException(400);
            }
        }

        $isNew = $id === 0;


        if (!$isNew) {
            $project = Project::getOne($id);

            if ($project === null) {
                throw new HttpException(404);
            }

            $this->requireOwner($id);

            if ($project->getType() === 'team' && $type === 'personal') {
                $otherMembers = ProjectMember::getCount(
                    'project_id = ? AND user_id <> ?',
                    [$id, $this->user->getId()]
                );

                if ($otherMembers > 0) {
                    throw new HttpException(400);
                }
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
        $id = (int)$request->get('id');

        $project = Project::getOne($id);

        if ($project === null) {
            throw new HttpException(404);
        }

        $this->requireOwner($id);


        $hasOtherMembers = $project->getType() === 'team'
            && ProjectMember::getCount(
                'project_id = ? AND user_id <> ?',
                [$id, $this->user->getId()]
            ) > 0;

        return $this->html([
            'project' => $project,
            'csrfToken' => Csrf::token($this->app->getSession()),
            'hasOtherMembers' => $hasOtherMembers
        ], 'form');
    }

    public function delete(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        if (!Csrf::isValid($request, $this->app->getSession())) {
            throw new HttpException(403);
        }

        $id = (int)$request->post('id');
        $project = Project::getOne($id);

        if ($project === null) {
            throw new HttpException(404);
        }

        $this->requireOwner($id);

        $attachments = [];

        foreach ($project->getTasks() as $task) {
            $attachments = array_merge(
                $attachments,
                $task->getAttachments()
            );
        }

        $project->delete();

        $service = new AttachmentService();
        $service->deleteFiles($attachments);

        return $this->redirect($this->url('project.index'));
    }

    public function show(Request $request): Response
    {
        $id = (int)$request->get('id');
        $userId = $this->user->getId();

        $project = Project::getOne($id);

        if ($project === null) {
            throw new HttpException(404);
        }

        $role = ProjectPermissions::getRole($userId, $id);

        if ($role === null) {
            throw new HttpException(404);
        }

        return $this->html([
            'project' => $project,
            'tasks' => $project->getTasks(),
            'role' => $role,
            'canEditTasks' => ProjectPermissions::canEditTasksForRole($role),
            'canManageProject' => ProjectPermissions::canManageProjectForRole($role),
            'csrfToken' => Csrf::token($this->app->getSession())
        ]);
    }

    private function requireOwner(int $projectId): void
    {
        if (!ProjectPermissions::canManageProject(
            $this->user->getId(),
            $projectId
        )) {
            throw new HttpException(404);
        }
    }


}
