<?php

namespace App\Core;

use App\Models\Project;
use App\Support\LayoutContext;
use Framework\Core\BaseController;
use Framework\Http\Request;
use Framework\Http\Responses\ViewResponse;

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

    protected function html(array $data = [], ?string $viewName = null): ViewResponse {
        LayoutContext::setSidebarProjects(
            $this->getAccessibleProjects()
        );

        return parent::html($data, $viewName);
    }
}