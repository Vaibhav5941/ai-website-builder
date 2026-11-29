<?php

namespace App\Policies;

use App\Models\BusinessProject;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class BusinessProjectPolicy
{
    /** One ownership rule for everything under a project. 404 avoids revealing that an ID exists. */
    public function manage(User $user, BusinessProject $project): Response
    {
        return $project->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }
}
