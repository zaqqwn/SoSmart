<?php

namespace App\Http\Controllers;

use App\Enums\UrgentRequestStatus;
use App\Models\UrgentRequest;
use App\Services\Stall;
use Illuminate\View\View;

/**
 * The public landing page.
 *
 * It used to be a static view. It now shows what is really on sale, so a
 * visitor sees the marketplace itself instead of a description of it.
 */
class HomeController extends Controller
{
    /** How many price tags hang on the stall. Six fills two rows of three. */
    private const TAGS = 6;

    public function __invoke(): View
    {
        return view('welcome', Stall::snapshot(self::TAGS) + [
            'urgentCount' => UrgentRequest::withStatus(UrgentRequestStatus::Active)->count(),
        ]);
    }
}
