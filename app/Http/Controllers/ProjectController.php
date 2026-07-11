<?php

namespace App\Http\Controllers;

use App\Enum\ProjectMilestone;
use App\Models\Campaign;
use App\Models\Project;
use App\Models\User;
use App\Support\ActivityFeed;
use App\Support\Enums;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function index(Request $request): Response
    {
        $projects = Project::query()
            ->with(['campaign:id,title', 'manager:id,name'])
            ->when($request->input('search'), fn ($q, $v) => $q->where('name', 'like', "%{$v}%"))
            ->when($request->input('milestone'), fn ($q, $v) => $q->where('milestone', $v))
            ->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Project $p) => $this->presentRow($p));

        return Inertia::render('Projects/Index', [
            'projects' => $projects,
            'filters' => $request->only(['search', 'milestone']),
            'filterOptions' => ['milestones' => Enums::options(ProjectMilestone::class)],
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Projects/Create', [
            'options' => $this->formOptions(),
            'prefillCampaignId' => $request->filled('campaign') ? (int) $request->input('campaign') : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateProject($request);

        $project = Project::create([
            ...$data,
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('projects.show', $project)
            ->with('success', __('projects.flash.created', ['name' => $project->name]));
    }

    public function show(Project $project): Response
    {
        $project->load([
            'campaign:id,title',
            'manager:id,name',
            'donations' => fn ($q) => $q->with('donor:id,name,donor_code')->latest()->limit(10),
        ]);

        return Inertia::render('Projects/Show', [
            'project' => $this->presentProject($project),
            'milestones' => Enums::options(ProjectMilestone::class),
            'activities' => ActivityFeed::for($project),
        ]);
    }

    public function edit(Project $project): Response
    {
        return Inertia::render('Projects/Edit', [
            'project' => $this->presentProject($project),
            'options' => $this->formOptions(),
        ]);
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $data = $this->validateProject($request);

        $project->update($data);

        return redirect()
            ->route('projects.show', $project)
            ->with('success', __('projects.flash.updated'));
    }

    public function destroy(Project $project): RedirectResponse
    {
        $project->delete();

        return redirect()
            ->route('projects.index')
            ->with('success', __('projects.flash.archived'));
    }

    /**
     * Move the project to a new milestone stage.
     */
    public function updateMilestone(Request $request, Project $project): RedirectResponse
    {
        $validated = $request->validate([
            'milestone' => ['required', Rule::in(ProjectMilestone::values())],
        ]);

        $project->update(['milestone' => $validated['milestone']]);

        return back()->with('success', __('projects.flash.milestone_updated', [
            'milestone' => ProjectMilestone::from((int) $validated['milestone'])->label(),
        ]));
    }

    // ── Helpers ────────────────────────────────────────────────────────────

    /**
     * @return array<string, mixed>
     */
    protected function validateProject(Request $request): array
    {
        return $request->validate([
            'campaign_id' => ['nullable', 'exists:campaigns,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'budget' => ['required', 'numeric', 'min:0'],
            'spent' => ['nullable', 'numeric', 'min:0'],
            'committed' => ['nullable', 'numeric', 'min:0'],
            'milestone' => ['required', Rule::in(ProjectMilestone::values())],
            'manager_id' => ['nullable', 'exists:users,id'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formOptions(): array
    {
        return [
            'campaigns' => Campaign::orderBy('title')->get(['id', 'title']),
            'milestones' => Enums::options(ProjectMilestone::class),
            'managers' => User::orderBy('name')->get(['id', 'name']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function presentRow(Project $p): array
    {
        return [
            'id' => $p->id,
            'name' => $p->name,
            'campaign' => $p->campaign?->title,
            'budget' => $p->budget,
            'funded' => $p->funded,
            'spent' => $p->spent,
            'gap' => $p->fundingGap(),
            'milestone' => Enums::present($p->milestone),
            'milestone_progress' => $p->milestone->progressPercent(),
            'manager' => $p->manager?->name,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function presentProject(Project $p): array
    {
        return [
            ...$this->presentRow($p),
            'campaign_id' => $p->campaign_id,
            'description' => $p->description,
            'committed' => $p->committed,
            'milestone_value' => $p->milestone->value,
            'manager_id' => $p->manager_id,
            'start_date' => $p->start_date?->toDateString(),
            'end_date' => $p->end_date?->toDateString(),
            'donations' => $p->relationLoaded('donations') ? $p->donations->map(fn ($d) => [
                'id' => $d->id,
                'donation_code' => $d->donation_code,
                'donor' => $d->donor?->name,
                'amount' => $d->amount,
                'status' => Enums::present($d->status),
                'paid_at' => $d->paid_at?->toDateString(),
            ]) : [],
        ];
    }
}
