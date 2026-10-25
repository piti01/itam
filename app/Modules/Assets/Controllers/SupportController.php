<?php

namespace App\Modules\Assets\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Übersicht „veraltete Geräte" – für Kunden und Admins.
 *
 * Zusammengeführt aus drei Lagen: bereits ausgemusterte Geräte, Geräte mit
 * abgelaufener Garantie und Geräte, deren Garantie in den nächsten 90/180/365
 * Tagen ausläuft. Bemessungsgrundlage ist das (abgeleitete) Garantieende
 * warranty_until.
 */
class SupportController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Asset::class);

        $windows = [90, 180, 365];

        // Filter „je nach Lage": alle / ausgemustert / Garantie abgelaufen /
        // läuft in 90|180|365 Tagen aus.
        $allowed = array_merge(['all', 'retired', 'expired'], array_map('strval', $windows));
        $filter = (string) $request->query('filter', 'all');
        if (! in_array($filter, $allowed, true)) {
            $filter = 'all';
        }

        $assets = Asset::with(['category', 'location', 'tenant'])
            ->where(fn (Builder $q) => $this->applyLifecycleFilter($q, $filter))
            ->orderByRaw('warranty_until is null')
            ->orderBy('warranty_until')
            ->paginate(25)
            ->withQueryString();

        // Kennzahlen (über alle betroffenen Geräte, nicht nur die aktuelle Seite).
        $warningDays = (int) config('assetmanagement.support_warning_days', 90);

        $expiringSoon = Asset::whereNotNull('warranty_until')
            ->whereBetween('warranty_until', [now(), now()->addDays($warningDays)])
            ->count();

        $retiredCount = Asset::where('status', 'retired')->count();

        return view('assets::support.index', [
            'assets' => $assets,
            'filter' => $filter,
            'windows' => $windows,
            'warningDays' => $warningDays,
            'expiringSoon' => $expiringSoon,
            'retiredCount' => $retiredCount,
        ]);
    }

    /**
     * Bedingung der jeweiligen Lage. Wird in eine where(fn)-Gruppe gehängt,
     * damit der Mandanten-Scope davon unberührt (UND-verknüpft) bleibt.
     */
    protected function applyLifecycleFilter(Builder $query, string $filter): void
    {
        match ($filter) {
            'retired' => $query->where('status', 'retired'),
            'expired' => $query->whereNotNull('warranty_until')->where('warranty_until', '<', now()),
            'all' => $query
                ->where('status', 'retired')
                ->orWhere(fn (Builder $q) => $q->whereNotNull('warranty_until')
                    ->where('warranty_until', '<=', now()->addDays(365))),
            // 90 | 180 | 365 – künftig auslaufende Garantie im Zeitfenster.
            default => $query->whereNotNull('warranty_until')
                ->whereBetween('warranty_until', [now(), now()->addDays((int) $filter)]),
        };
    }
}
