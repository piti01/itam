<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Geräte werden durch den globalen TenantScope automatisch passend
        // gefiltert (Kunde: nur eigene; Admin: alle).
        $statusCounts = Asset::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalAssets = (int) $statusCounts->sum();

        $recentAssets = Asset::with(['category', 'location', 'tenant'])
            ->latest()
            ->limit(8)
            ->get();

        $stats = [
            'assets' => $totalAssets,
            'in_use' => (int) ($statusCounts['in_use'] ?? 0),
            'repair' => (int) ($statusCounts['repair'] ?? 0),
            'in_stock' => (int) ($statusCounts['in_stock'] ?? 0),
            'support_expiring' => Asset::supportExpiring()->count(),
        ];

        // Admin-spezifische Kennzahlen.
        $adminStats = null;
        if ($user->isAdmin()) {
            $adminStats = [
                'tenants' => Tenant::count(),
                'users' => User::count(),
            ];
        }

        return view('dashboard', [
            'stats' => $stats,
            'statusCounts' => $statusCounts,
            'recentAssets' => $recentAssets,
            'adminStats' => $adminStats,
        ]);
    }
}
