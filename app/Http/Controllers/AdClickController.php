<?php

namespace App\Http\Controllers;

use App\Models\AdCampaign;
use App\Services\AdServer;
use Illuminate\Http\RedirectResponse;

/** Ad links go through here so clicks are counted and charged, then the visitor is sent to the advertiser. */
class AdClickController extends Controller
{
    public function __invoke(AdCampaign $campaign, AdServer $ads): RedirectResponse
    {
        return redirect()->away($ads->click($campaign));
    }
}
