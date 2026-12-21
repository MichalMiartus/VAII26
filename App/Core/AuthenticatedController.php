<?php

namespace App\Core;

use App\Models\Project;
use App\Support\LayoutContext;
use Framework\Core\BaseController;
use Framework\Http\Request;
use Framework\Http\Responses\ViewResponse;
use App\Security\Csrf;
use Framework\Http\HttpException;
use App\Auth\ProjectPermissions;
use App\Models\Task;

abstract class AuthenticatedController extends BaseController
{
    private ?array $accessibleProjects = null;

    public function authorize(Request $request, string $action): bool
    {
        return $this->user->isLoggedIn();
    }

    protected function getAccessibleProjects(): array
    {
        return $this->accessibleProjects ??= Project::getForUser($this->user->getId());
    }

    protected function html(array $data = [], ?string $viewName = null): ViewResponse
    {
        LayoutContext::setSidebarProjects($this->getAccessibleProjects());

        $data['csrfToken'] = Csrf::token($this->app->getSession());

        return parent::html($data, $viewName);
    }

    protected function requireValidPost(Request $request): void
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        if (!Csrf::isValid($request, $this->app->getSession())) {
            throw new HttpException(403);
        }
    }

    private function requireId(mixed $input, int $minimum): int
    {
        $id = filter_var($input, FILTER_VALIDATE_INT);

        if (!is_int($id) || $id < $minimum) {
            throw new HttpException(400);
        }

        return $id;
    }

    protected function requirePositiveId(mixed $input): int
    {
        return $this->requireId($input, 1);
    }

    protected function requireFormId(mixed $input): int
    {
        if ($input === null || $input === '') {
            return 0;
        }

        return $this->requireId($input, 0);
    }

    protected function validateText(mixed $input, int $maxLength, bool $required = true): string
    {
        if ($input === null && !$required) {
            return '';
        }

        if (!is_string($input)) {
            throw new HttpException(400);
        }

        $value = trim($input);

        if (($required && $value === '')
            || mb_strlen($value) > $maxLength) {
            throw new HttpException(400);
        }

        return $value;
    }

    protected function requireOwnedProject(int $projectId): Project
    {
        $project = Project::getOne($projectId);

        if ($project === null ||
            !ProjectPermissions::canManageProject(
                $this->user->getId(),
                $projectId
            )) {
            throw new HttpException(404);
        }

        return $project;
    }

    protected function requireExistingTask(int $taskId): Task
    {
        $task = Task::getOne($taskId);

        if ($task === null) {
            throw new HttpException(404);
        }

        return $task;
    }
}