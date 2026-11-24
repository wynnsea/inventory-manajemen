<?php

namespace App\Http\Controllers;

use App\View\Composers\NavigationComposer;
use Illuminate\Http\JsonResponse;

class LiveUpdateController extends Controller
{
    /**
     * Return the latest data change so monitoring screens know when to refresh.
     */
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'last_updated_at' => NavigationComposer::latestChangeAt()?->toIso8601String(),
        ]);
    }
}
