<?php

namespace App\Http\Controllers;

use App\Enum\CampaignStatus;
use App\Models\Campaign;
use App\Models\Pledge;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request, ReportService $reports): Response
    {
        $campaigns = Campaign::where('status', CampaignStatus::Active->value)
            ->orderByDesc('total_received')
            ->limit(5)
            ->get()
            ->map(fn (Campaign $c) => [
                'id' => $c->id,
                'title' => $c->title,
                'target_amount' => $c->target_amount,
                'total_received' => $c->total_received,
                'progress' => $c->progressPercent(),
            ]);

        $dueThisWeek = Pledge::outstanding()
            ->with('donor:id,name')
            ->whereBetween('expected_date', [now()->toDateString(), now()->addWeek()->toDateString()])
            ->orderBy('expected_date')
            ->limit(6)
            ->get()
            ->map(fn (Pledge $p) => [
                'id' => $p->id,
                'pledge_ref' => $p->pledge_ref,
                'donor' => $p->donor?->name,
                'balance' => $p->balance,
                'expected_date' => $p->expected_date?->toDateString(),
            ]);

        return Inertia::render('Dashboard', [
            'stats' => $reports->dashboardStats(),
            'trend' => $reports->monthlyTrend(),
            'topCampaigns' => $campaigns,
            'pledgesDueSoon' => $dueThisWeek,
        ]);
    }
}
