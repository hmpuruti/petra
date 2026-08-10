<?php

namespace App\Http\Middleware;

use App\Enum\Role;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $user,
                // Capability map derived from the role bitmask (super admin = all true).
                'can' => $user ? $this->capabilitiesFor($user) : null,
                'role' => $user && $user->role instanceof Role ? [
                    'name' => $user->role->name,
                    'label' => $user->role->label(),
                    'value' => $user->role->value,
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
                'duplicateCandidates' => fn () => $request->session()->get('duplicateCandidates'),
            ],
            'locale' => app()->getLocale(),
            'translations' => fn () => $this->translations(),
        ]);
    }

    /**
     * Translation sets shared to the front-end for the active locale. English
     * today; adding lang/sw/*.php is enough to enable Swahili.
     *
     * @return array<string, mixed>
     */
    protected function translations(): array
    {
        return [
            'common' => trans('common'),
            'donors' => trans('donors'),
            'donations' => trans('donations'),
            'pledges' => trans('pledges'),
            'campaigns' => trans('campaigns'),
            'funds' => trans('funds'),
            'projects' => trans('projects'),
            'receipts' => trans('receipts'),
            'bank' => trans('bank'),
            'reconciliation' => trans('reconciliation'),
            'inkind' => trans('inkind'),
            'grants' => trans('grants'),
            'events' => trans('events'),
            'give' => trans('give'),
            'volunteers' => trans('volunteers'),
            'reports' => trans('reports'),
            'users' => trans('users'),
            'ledger' => trans('ledger'),
            'transparency' => trans('transparency'),
            'enums' => trans('enums'),
            'audit' => trans('audit'),
        ];
    }

    /**
     * @return array<string, bool>
     */
    protected function capabilitiesFor($user): array
    {
        if ($user->isSuperAdmin()) {
            return array_map(fn () => true, Role::SystemAdmin->capabilities());
        }

        return $user->role instanceof Role
            ? $user->role->capabilities()
            : array_map(fn () => false, Role::SystemAdmin->capabilities());
    }
}
