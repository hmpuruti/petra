<?php

namespace App\Http\Controllers;

use App\Enum\CampaignStatus;
use App\Enum\Role;
use App\Models\Campaign;
use App\Models\Pledge;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /** Whitelisted income-chart ranges (default: financial year to date). */
    private const RANGES = ['fy', '12m', 'all'];

    public function index(Request $request, ReportService $reports): Response
    {
        $range = in_array($request->query('range'), self::RANGES, true)
            ? $request->query('range')
            : 'fy';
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

        $canViewDonations = $request->user()->hasCapability(Role::CAP_VIEW);

        return Inertia::render('Dashboard', [
            'stats' => $reports->dashboardStats(),
            'trend' => $reports->trend($range),
            'range' => $range,
            'topCampaigns' => $campaigns,
            'pledgesDueSoon' => $dueThisWeek,
            'latestEntries' => $canViewDonations ? $reports->latestLedgerEntries() : [],
        ]);
    }
}
