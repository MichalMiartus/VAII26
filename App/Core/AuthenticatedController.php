<?php

namespace App\Core;

use App\Models\Project;
use App\Support\LayoutContext;
use Framework\Core\BaseController;
use Framework\Http\Request;
use Framework\Http\Responses\ViewResponse;
use App\Security\Csrf;
use Framework\Http\HttpException;

abstract class AuthenticatedController extends BaseController
{
    private ?array $accessibleProjects = null;

    public function authorize(Request $request, string $action): bool
    {
        return $this->user->isLoggedIn();
    }

    protected function getAccessibleProjects(): array
    {
        return $this->accessibleProjects ??=
            Project::getForUser($this->user->getId());
    }

    protected function html(array $data = [], ?string $viewName = null): ViewResponse
    {
        LayoutContext::setSidebarProjects(
            $this->getAccessibleProjects()
        );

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

    protected function requirePositiveId(mixed $input): int
    {
        $id = filter_var($input, FILTER_VALIDATE_INT);

        if (!is_int($id) || $id <= 0) {
            throw new HttpException(400);
        }

        return $id;
    }
}