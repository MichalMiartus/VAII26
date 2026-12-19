<?php

namespace App\Controllers;

use App\Auth\ProjectPermissions;
use App\Core\AuthenticatedController;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use Framework\Http\HttpException;
use Framework\Http\Request;
use Framework\Http\Responses\Response;
use App\Security\Csrf;

class MemberController extends AuthenticatedController
{
    public function index(Request $request): Response
    {
        if (!$request->isGet()) {
            throw new HttpException(405);
        }

        $project = $this->requireManagedTeamProject(
            $request->get('id')
        );

        $projectMembers = $project->getMembers();

        $members = [];

        foreach ($projectMembers as $member) {
            $memberUser = $member->getUser();

            if ($memberUser === null) {
                continue;
            }

            $members[] = [
                'user_id' => $memberUser->getId(),
                'name' => $memberUser->getName(),
                'email' => $memberUser->getEmail(),
                'role' => $member->getRole()
            ];
        }

        $session = $this->app->getSession();

        $notice = $session->get('member_notice');
        $session->remove('member_notice');


        return $this->html([
            'project' => $project,
            'members' => $members,
            'csrfToken' => Csrf::token($session),
            'notice' => is_string($notice) ? $notice : null
        ]);
    }


    public function add(Request $request): Response
    {
        $this->requireValidPost($request);

        $project = $this->requireManagedTeamProject(
            $request->post('project_id')
        );

        $projectId = $project->getId();

        $emailInput = $request->post('email');
        $roleInput = $request->post('role');

        if (!is_string($emailInput) || !is_string($roleInput)) {
            throw new HttpException(400);
        }

        $email = mb_strtolower(trim($emailInput));
        $role = $roleInput;

        if (strlen($email) > 255
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || !in_array($role, ['editor', 'viewer'], true)) {
            throw new HttpException(400);
        }

        $memberUser = User::findByEmail($email);

        if ($memberUser === null) {
            $message = 'Používateľ s týmto e-mailom neexistuje.';
        } elseif (ProjectPermissions::getRole(
                $memberUser->getId(),
                $projectId
            ) !== null) {
            $message = 'Používateľ už je členom projektu.';
        } else {
            $member = new ProjectMember();
            $member->setProjectId($projectId);
            $member->setUserId($memberUser->getId());
            $member->setRole($role);
            $member->save();

            $message = 'Člen bol úspešne pridaný.';
        }

        $this->app->getSession()->set('member_notice', $message);

        return $this->redirect(
            $this->url('member.index', ['id' => $projectId])
        );
    }


    public function changeRole(Request $request): Response
    {
        $this->requireValidPost($request);

        $project = $this->requireManagedTeamProject(
            $request->post('project_id')
        );

        $projectId = $project->getId();
        $newRole = $request->post('role');

        if (!is_string($newRole)
            || !in_array($newRole, ['editor', 'viewer'], true)) {
            throw new HttpException(400);
        }

        $member = $this->requireEditableMember(
            $projectId,
            $request->post('user_id')
        );

        $member->setRole($newRole);
        $member->save();

        $this->app->getSession()->set(
            'member_notice',
            'Rola člena bola úspešne zmenená.'
        );

        return $this->redirect(
            $this->url('member.index', ['id' => $projectId])
        );
    }


    public function remove(Request $request): Response
    {
        $this->requireValidPost($request);

        $project = $this->requireManagedTeamProject(
            $request->post('project_id')
        );

        $projectId = $project->getId();

        $member = $this->requireEditableMember(
            $projectId,
            $request->post('user_id')
        );

        $member->delete();

        $this->app->getSession()->set(
            'member_notice',
            'Člen bol úspešne odstránený z projektu.'
        );

        return $this->redirect(
            $this->url('member.index', ['id' => $projectId])
        );
    }

    private function requireManagedTeamProject(mixed $idInput): Project
    {
        $projectId = $this->requirePositiveId($idInput);
        $project = Project::getOne($projectId);

        if ($project === null
            || $project->getType() !== 'team'
            || !ProjectPermissions::canManageProject(
                $this->user->getId(),
                $projectId
            )) {
            throw new HttpException(404);
        }

        return $project;
    }

    private function requireEditableMember(int $projectId, mixed $userIdInput): ProjectMember
    {
        $userId = $this->requirePositiveId($userIdInput);

        $member = ProjectMember::findByProjectAndUser($projectId, $userId);

        if ($member === null || $member->getRole() === 'owner') {
            throw new HttpException(404);
        }

        return $member;
    }

}
