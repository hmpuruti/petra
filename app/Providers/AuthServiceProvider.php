<?php

namespace App\Providers;

use App\Models\Account;
use App\Models\Cause;
use App\Models\Page;
use App\Models\Message;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\Transaction;
use App\Models\User;
use App\Policies\AccountPolicy;
use App\Policies\CausePolicy;
use App\Policies\PagePolicy;
use App\Policies\MessagePolicy;
use App\Policies\TeamMemberPolicy;
use App\Policies\TestimonialPolicy;
use App\Policies\TransactionPolicy;
use App\Policies\UserPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Account::class => AccountPolicy::class,
        Cause::class => CausePolicy::class,
        Page::class => PagePolicy::class,
        Message::class => MessagePolicy::class,
        Transaction::class => TransactionPolicy::class,
        TeamMember::class => TeamMemberPolicy::class,
        Testimonial::class => TestimonialPolicy::class,
        User::class => UserPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();
    }
} 