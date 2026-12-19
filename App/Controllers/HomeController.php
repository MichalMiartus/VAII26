<?php

namespace App\Controllers;

use App\Core\AuthenticatedController;
use Framework\Http\Request;
use Framework\Http\Responses\Response;
use App\Models\Project;


class HomeController extends AuthenticatedController
{
    public function index(Request $request): Response
    {
        $projects = $this->getAccessibleProjects();

        $activeTasks = 0;
        $inProgressTasks = 0;
        $completedTasks = 0;
        $completedProjects = 0;

        $projectItems = [];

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

            $projectItems[] = [
                'project' => $project,
                'total' => $totalTasks,
                'completed' => $doneInProject,
                'progress' => $totalTasks > 0
                    ? round($doneInProject / $totalTasks * 100)
                    : 0
            ];
        }

        return $this->html([
            'activeTasks' => $activeTasks,
            'inProgressTasks' => $inProgressTasks,
            'completedTasks' => $completedTasks,
            'completedProjects' => $completedProjects,
            'projectItems' => $projectItems
        ]);
    }

}
