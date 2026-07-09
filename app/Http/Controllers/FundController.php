<?php

namespace App\Http\Controllers;

use App\Enum\FundType;
use App\Models\Fund;
use App\Support\Enums;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FundController extends Controller
{
    public function index(): Response
    {
        $funds = Fund::query()
            ->withCount('campaigns')
            ->orderBy('name')
            ->get()
            ->map(fn (Fund $f) => [
                'id' => $f->id,
                'code' => $f->code,
                'name' => $f->name,
                'type' => Enums::present($f->type),
                'description' => $f->description,
                'is_active' => $f->is_active,
                'campaigns_count' => $f->campaigns_count,
            ]);

        return Inertia::render('Funds/Index', [
            'funds' => $funds,
            'options' => ['types' => Enums::options(FundType::class)],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateFund($request);

        Fund::create($data);

        return back()->with('success', __('funds.flash.created'));
    }

    public function update(Request $request, Fund $fund): RedirectResponse
    {
        $data = $this->validateFund($request, $fund);

        $fund->update($data);

        return back()->with('success', __('funds.flash.updated'));
    }

    public function destroy(Fund $fund): RedirectResponse
    {
        $fund->delete();

        return back()->with('success', __('funds.flash.archived'));
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateFund(Request $request, ?Fund $fund = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('funds', 'code')->ignore($fund?->id)],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(FundType::values())],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
        ]);
    }
}
