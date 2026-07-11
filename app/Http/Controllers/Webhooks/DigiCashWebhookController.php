<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;

class DigiCashWebhookController extends Controller
{
    public function __invoke()
    {
        abort(501); // scaffolding: implemented by the payments task
    }
}
