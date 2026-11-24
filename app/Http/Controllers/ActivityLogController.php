<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivityLogController extends Controller
{
    /**
     * Display the admin activity audit trail, optionally filtered by actor or action type.
     */
    public function index(Request $request): View
    {
        ['query' => $query, 'user' => $selectedUserId, 'action' => $selectedAction] = $this->filteredLogs($request);

        $logs = $query
            ->latest('created_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $availableActions = ActivityLog::query()
            ->select('action')
            ->distinct()
            ->pluck('action')
            ->mapWithKeys(fn (string $action): array => [
                $action => (new ActivityLog(['action' => $action]))->actionLabel(),
            ])
            ->sort();

        return view('activity-logs.index', [
            'logs' => $logs,
            'actors' => User::whereHas('activityLogs')->orderBy('name')->get(['id', 'name']),
            'availableActions' => $availableActions,
            'selectedUserId' => $selectedUserId,
            'selectedAction' => $selectedAction,
        ]);
    }

    /**
     * Export the filtered activity logs as an Excel-friendly semicolon CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        ['query' => $query] = $this->filteredLogs($request);
        $fileName = 'track-record-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Waktu', 'Pelaku', 'Jenis Aksi', 'Barang / Objek', 'Stok Sebelum', 'Stok Sesudah', 'Keterangan Aktivitas'], ';');

            $query->latest('created_at')->latest('id')->chunk(500, function ($chunk) use ($out): void {
                foreach ($chunk as $log) {
                    fputcsv($out, [
                        $log->created_at?->format('Y-m-d H:i'),
                        $log->user?->name ?? 'Admin',
                        $log->actionLabel(),
                        $log->item_name,
                        $log->stock_before,
                        $log->stock_after,
                        $log->description,
                    ], ';');
                }
            });

            fclose($out);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Build the filtered activity log query.
     *
     * @return array{query: Builder<ActivityLog>, user: int|null, action: string|null}
     */
    private function filteredLogs(Request $request): array
    {
        $selectedUserId = $request->integer('user') ?: null;
        $selectedAction = is_string($request->query('action')) && trim($request->query('action')) !== ''
            ? trim($request->query('action'))
            : null;

        $query = ActivityLog::with('user')
            ->when($selectedUserId, fn (Builder $q, int $userId) => $q->where('user_id', $userId))
            ->when($selectedAction, fn (Builder $q, string $action) => $q->where('action', $action));

        return [
            'query' => $query,
            'user' => $selectedUserId,
            'action' => $selectedAction,
        ];
    }
}
