<?php

namespace App\Controllers;

use App\Auth\ProjectPermissions;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use Framework\Core\BaseController;
use Framework\Http\HttpException;
use Framework\Http\Request;
use Framework\Http\Responses\Response;
use App\Security\Csrf;

class MemberController extends BaseController
{
    public function authorize(Request $request, string $action): bool
    {
        return $this->user->isLoggedIn();
    }

    public function index(Request $request): Response
    {
        if (!$request->isGet()) {
            throw new HttpException(405);
        }

        $projectId = filter_var(
            $request->get('id'),
            FILTER_VALIDATE_INT
        );

        if (!is_int($projectId) || $projectId <= 0) {
            throw new HttpException(404);
        }

        $project = Project::getOne($projectId);

        if ($project === null
            || $project->getType() !== 'team'
            || !ProjectPermissions::canManageProject(
                $this->user->getId(),
                $projectId
            )) {
            throw new HttpException(404);
        }

        $projectMembers = ProjectMember::getAll(
            'project_id = ?',
            [$projectId],
            'id ASC'
        );

        $members = [];

        foreach ($projectMembers as $member) {
            $memberUser = User::getOne($member->getUserId());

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
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        if (!Csrf::isValid($request, $this->app->getSession())) {
            throw new HttpException(403);
        }

        $projectId = filter_var(
            $request->post('project_id'),
            FILTER_VALIDATE_INT
        );

        if (!is_int($projectId) || $projectId <= 0) {
            throw new HttpException(404);
        }

        $project = Project::getOne($projectId);

        if ($project === null
            || $project->getType() !== 'team'
            || !ProjectPermissions::canManageProject(
                $this->user->getId(),
                $projectId
            )) {
            throw new HttpException(404);
        }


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

        $users = User::getAll('email = ?', [$email], null, 1);
        $memberUser = $users[0] ?? null;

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
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        if (!Csrf::isValid($request, $this->app->getSession())) {
            throw new HttpException(403);
        }

        $projectId = filter_var(
            $request->post('project_id'),
            FILTER_VALIDATE_INT
        );

        $memberUserId = filter_var(
            $request->post('user_id'),
            FILTER_VALIDATE_INT
        );

        $newRole = $request->post('role');

        if (!is_int($projectId) || $projectId <= 0
            || !is_int($memberUserId) || $memberUserId <= 0) {
            throw new HttpException(400);
        }

        $project = Project::getOne($projectId);

        if ($project === null
            || $project->getType() !== 'team'
            || !ProjectPermissions::canManageProject(
                $this->user->getId(),
                $projectId
            )) {
            throw new HttpException(404);
        }

        if (!is_string($newRole)
            || !in_array($newRole, ['editor', 'viewer'], true)) {
            throw new HttpException(400);
        }

        $members = ProjectMember::getAll(
            'project_id = ? AND user_id = ?',
            [$projectId, $memberUserId],
            null,
            1
        );

        $member = $members[0] ?? null;

        if ($member === null || $member->getRole() === 'owner') {
            throw new HttpException(404);
        }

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
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        if (!Csrf::isValid($request, $this->app->getSession())) {
            throw new HttpException(403);
        }

        $projectId = filter_var(
            $request->post('project_id'),
            FILTER_VALIDATE_INT
        );

        $memberUserId = filter_var(
            $request->post('user_id'),
            FILTER_VALIDATE_INT
        );

        if (!is_int($projectId) || $projectId <= 0
            || !is_int($memberUserId) || $memberUserId <= 0) {
            throw new HttpException(400);
        }

        $project = Project::getOne($projectId);

        if ($project === null
            || $project->getType() !== 'team'
            || !ProjectPermissions::canManageProject(
                $this->user->getId(),
                $projectId
            )) {
            throw new HttpException(404);
        }

        $members = ProjectMember::getAll(
            'project_id = ? AND user_id = ?',
            [$projectId, $memberUserId],
            null,
            1
        );

        $member = $members[0] ?? null;

        if ($member === null || $member->getRole() === 'owner') {
            throw new HttpException(404);
        }

        $member->delete();

        $this->app->getSession()->set(
            'member_notice',
            'Člen bol úspešne odstránený z projektu.'
        );

        return $this->redirect(
            $this->url('member.index', ['id' => $projectId])
        );
    }


}
