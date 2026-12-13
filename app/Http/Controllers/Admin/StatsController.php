<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Admin\AdminStats;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class StatsController extends Controller
{
    public function __invoke(AdminStats $stats): Response
    {
        Gate::authorize('access-admin');

        return Inertia::render('admin/Stats', $stats->collect());
    }
}
