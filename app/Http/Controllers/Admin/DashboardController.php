<?php

namespace App\Http\Controllers\Admin;

use App\Domains\Reporting\Queries\GetDashboardSummary;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController
{
    public function __invoke(Request $request, GetDashboardSummary $summary): Response
    {
        return Inertia::render('admin/Dashboard', ['summary' => $summary->handle()]);
    }
}
