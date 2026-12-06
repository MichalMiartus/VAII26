<?php

namespace App\Controllers;

use App\Models\Project;
use Framework\Core\BaseController;
use Framework\Http\Request;
use Framework\Http\Responses\Response;
use Framework\Http\HttpException;
use App\Auth\ProjectPermissions;
use App\Models\ProjectMember;
use Framework\DB\Connection;
use App\Security\Csrf;

class ProjectController extends BaseController
{
    public function authorize(Request $request, string $action): bool
    {
        return $this->user->isLoggedIn();
    }


    public function index(Request $request): Response
    {
        $projects = Project::getForUser($this->user->getId());

        return $this->html([
            'projects' => $projects,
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

        $name = trim((string)$request->post('name'));
        $description = trim((string)$request->post('description'));
        $type = (string)$request->post('type');

        if ($name === '' || mb_strlen($name) > 150) {
            throw new HttpException(400);
        }

        if (!in_array($type, ['personal', 'team'], true)) {
            throw new HttpException(400);
        }

        $id = (int)$request->post('id');
        $isNew = $id <= 0;

        if (!$isNew) {
            $project = Project::getOne($id);

            if ($project === null) {
                throw new HttpException(404);
            }

            $this->requireOwner($id);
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

        return $this->html([
            'project' => $project,
            'csrfToken' => Csrf::token($this->app->getSession())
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

        $project->delete();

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

        if (!ProjectPermissions::canView($userId, $id)) {
            throw new HttpException(404);
        }

        return $this->html([
            'project' => $project,
            'tasks' => $project->getTasks(),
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
