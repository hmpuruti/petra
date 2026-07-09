<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        // Placeholder metrics — wired to real donor/pledge/donation queries in S1+.
        return Inertia::render('Dashboard', [
            'stats' => [
                'received_this_month' => 0,
                'pledged_outstanding' => 0,
                'overdue_pledges' => 0,
                'unreconciled' => 0,
                'donors' => 0,
                'active_campaigns' => 0,
            ],
        ]);
    }
}
