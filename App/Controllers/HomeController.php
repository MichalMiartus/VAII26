<?php

namespace App\Controllers;

use Framework\Core\BaseController;
use Framework\Http\Request;
use Framework\Http\Responses\Response;
use App\Models\Task;
use App\Models\Project;

/**
 * Class HomeController
 * Handles actions related to the home page and other public actions.
 *
 * This controller includes actions that are accessible to all users, including a default landing page and a contact
 * page. It provides a mechanism for authorizing actions based on user permissions.
 *
 * @package App\Controllers
 */
class HomeController extends BaseController
{
    public function authorize(Request $request, string $action): bool
    {
        return $this->user->isLoggedIn();
    }

    /**
     * Displays the default home page.
     *
     * This action serves the main HTML view of the home page.
     *
     * @return Response The response object containing the rendered HTML for the home page.
     */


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
