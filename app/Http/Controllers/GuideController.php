<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

class GuideController extends Controller
{
    /**
     * Download the user guide that explains the business flow and the reasons behind each rule.
     */
    public function __invoke(): BinaryFileResponse
    {
        return response()->download(
            resource_path('docs/panduan-inventory-monitor.pdf'),
            'Panduan Inventory Monitor.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }
}
