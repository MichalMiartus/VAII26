<?php

namespace App\Controllers;

use App\Models\Task;
use App\Models\Project;
use Framework\Core\BaseController;
use Framework\Http\Request;
use Framework\Http\Responses\Response;
use Framework\Http\HttpException;
use App\Auth\ProjectPermissions;
use App\Security\Csrf;

class TaskController extends BaseController
{
    public function authorize(Request $request, string $action): bool
    {
        return $this->user->isLoggedIn();
    }

    public function index(Request $request): Response
    {
        throw new HttpException(404);
    }


    public function add(Request $request): Response
    {
        $projects = $this->getEditableProjects();

        if (empty($projects)) {
            throw new HttpException(403);
        }

        $task = new Task();

        if ($request->get('project_id') !== null) {
            $projectId = filter_var(
                $request->get('project_id'),
                FILTER_VALIDATE_INT
            );

            if (!is_int($projectId) || $projectId <= 0) {
                throw new HttpException(400);
            }

            if (!ProjectPermissions::canEditTasks(
                $this->user->getId(),
                $projectId
            )) {
                throw new HttpException(404);
            }

            $task->setProjectId($projectId);
        }

        return $this->html([
            'task' => $task,
            'projects' => $projects,
            'errors' => [],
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


        $titleInput = $request->post('title');

        if (!is_string($titleInput)) {
            throw new HttpException(400);
        }

        $title = trim($titleInput);

        if ($title === '' || mb_strlen($title) > 255) {
            throw new HttpException(400);
        }


        $descriptionInput = $request->post('description');

        if ($descriptionInput !== null && !is_string($descriptionInput)) {
            throw new HttpException(400);
        }

        $description = trim($descriptionInput ?? '');

        if (mb_strlen($description) > 10000) {
            throw new HttpException(400);
        }


        $status = $request->post('status');
        $priority = $request->post('priority');

        if (!is_string($status) || !is_string($priority)) {
            throw new HttpException(400);
        }


        if (!in_array($status, ['todo', 'in_progress', 'done'], true)
            || !in_array($priority, ['low', 'medium', 'high'], true)) {
            throw new HttpException(400);
        }


        $dueDateInput = $request->post('due_date');

        if ($dueDateInput !== null && !is_string($dueDateInput)) {
            throw new HttpException(400);
        }

        $dueDate = trim($dueDateInput ?? '');

        if ($dueDate !== '') {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $dueDate);

            if ($date === false
                || $date->format('Y-m-d') !== $dueDate
                || (int)$date->format('Y') < 1000) {
                throw new HttpException(400);
            }
        }


        $projectId = filter_var(
            $request->post('project_id'),
            FILTER_VALIDATE_INT
        );

        if (!is_int($projectId) || $projectId <= 0) {
            throw new HttpException(400);
        }

        if (Project::getOne($projectId) === null) {
            throw new HttpException(400);
        }

        if (!ProjectPermissions::canEditTasks(
            $this->user->getId(),
            $projectId
        )) {
            throw new HttpException(403);
        }


        $idInput = $request->post('id');

        if ($idInput === null || $idInput === '') {
            $id = 0;
        } else {
            $id = filter_var($idInput, FILTER_VALIDATE_INT);

            if (!is_int($id) || $id < 0) {
                throw new HttpException(400);
            }
        }


        if ($request->isAjax() && $id <= 0) {
            throw new HttpException(400);
        }


        if ($id > 0) {
            $task = Task::getOne($id);

            if ($task === null) {
                throw new HttpException(404);
            }

            if ($task->getProjectId() !== $projectId) {
                throw new HttpException(404);
            }
        } else {
            $task = new Task();
        }


        $task->setTitle($title);
        $task->setDescription($description === '' ? null : $description);
        $task->setStatus($status);
        $task->setPriority($priority);
        $task->setDueDate($dueDate === '' ? null : $dueDate);
        $task->setProjectId($projectId);

        $task->save();

        if ($request->isAjax()) {
            return $this->json([
                'success' => true,
                'task' => [
                    'id' => $task->getId(),
                    'title' => $task->getTitle(),
                    'description' => $task->getDescription(),
                    'status' => $task->getStatus(),
                    'priority' => $task->getPriority(),
                    'due_date' => $task->getDueDate()
                ]
            ]);
        }

        return $this->redirect(
            $this->url('project.show', ['id' => $projectId])
        );
    }


    public function edit(Request $request): Response
    {
        $id = (int)$request->get('id');

        $task = Task::getOne($id);

        if ($task === null) {
            throw new HttpException(404);
        }

        $projectId = $task->getProjectId();

        if (!ProjectPermissions::canEditTasks(
            $this->user->getId(),
            $projectId
        )) {
            throw new HttpException(404);
        }

        $project = Project::getOne($projectId);

        if ($project === null) {
            throw new HttpException(404);
        }

        return $this->html([
            'task' => $task,
            'projects' => [$project],
            'errors' => [],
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
        $task = Task::getOne($id);

        if ($task === null) {
            throw new HttpException(404);
        }

        $projectId = $task->getProjectId();

        if (!ProjectPermissions::canEditTasks(
            $this->user->getId(),
            $projectId
        )) {
            throw new HttpException(404);
        }

        $task->delete();

        return $this->redirect(
            $this->url('project.show', ['id' => $projectId])
        );
    }


    private function getEditableProjects(): array
    {
        $userId = $this->user->getId();

        return array_values(
            array_filter(
                Project::getForUser($userId),
                fn(Project $project) => ProjectPermissions::canEditTasks(
                    $userId,
                    $project->getId()
                )
            )
        );
    }

}