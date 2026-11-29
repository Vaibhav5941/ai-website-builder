<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $projects = $request->user()->projects()->with(['profile', 'pages'])->latest('updated_at')->get();

        return view('dashboard', [
            'projects' => $projects,
            'published' => $projects->where('status', 'published')->count(),
        ]);
    }
}
