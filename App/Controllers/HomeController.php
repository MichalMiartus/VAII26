<?php

namespace App\Controllers;

use Framework\Core\BaseController;
use Framework\Http\Request;
use Framework\Http\Responses\Response;
use App\Models\Project;


class HomeController extends BaseController
{
    public function authorize(Request $request, string $action): bool
    {
        return $this->user->isLoggedIn();
    }

    public function index(Request $request): Response
    {
        $projects = Project::getForUser($this->user->getId());

        $activeTasks = 0;
        $inProgressTasks = 0;
        $completedTasks = 0;
        $completedProjects = 0;

        foreach ($projects as $project) {
            $tasks = $project->getTasks();
            $totalTasks = count($tasks);
            $doneInProject = 0;

            foreach ($tasks as $task) {
                $status = $task->getStatus();

                if ($status !== 'done') {
                    $activeTasks++;
                }

                if ($status === 'in_progress') {
                    $inProgressTasks++;
                }

                if ($status === 'done') {
                    $completedTasks++;
                    $doneInProject++;
                }
            }

            if ($totalTasks > 0 && $doneInProject === $totalTasks) {
                $completedProjects++;
            }
        }

        return $this->html([
            'activeTasks' => $activeTasks,
            'inProgressTasks' => $inProgressTasks,
            'completedTasks' => $completedTasks,
            'completedProjects' => $completedProjects,
            'projects' => $projects
        ]);
    }

}
