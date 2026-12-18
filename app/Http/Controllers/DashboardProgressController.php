<?php

namespace App\Http\Controllers;

use App\Support\PrototypeProgress;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardProgressController extends Controller
{
    public function __invoke(Request $request): View
    {
        $overview = PrototypeProgress::overview();

        return view('dashboard.progress', [
            'company' => $request->user()->company,
            'overview' => $overview,
            'boardIndex' => [
                'tasks' => $overview['task_index'],
                'features' => $overview['feature_index'],
                'counts' => [
                    'done' => $overview['summary']['done'],
                    'active' => $overview['summary']['active'],
                    'todo' => $overview['summary']['todo'],
                    'blocked' => $overview['summary']['blocked'],
                ],
            ],
        ]);
    }
}
