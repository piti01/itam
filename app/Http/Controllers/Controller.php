<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

abstract class Controller
{
    use AuthorizesRequests;

    /**
     * Mandant, dem ein Datensatz gehört bzw. gehören wird (null = global).
     *
     * Bestehende Datensätze behalten ihren. Neue legt nur der globale
     * Administrator bei einem beliebigen Mandanten an, alle anderen immer beim
     * eigenen – egal, was im Formular steht.
     */
    protected function tenantIdFor(Request $request, ?Model $record): ?int
    {
        if ($record) {
            return $record->tenant_id;
        }

        if (! $request->user()->isAdmin()) {
            return $request->user()->tenant_id;
        }

        return $request->filled('tenant_id') ? $request->integer('tenant_id') : null;
    }

    /** Verweis auf Stammdaten, die diesem Mandanten gehören oder global sind. */
    protected function existsForTenant(string $table, ?int $tenantId): Exists
    {
        return Rule::exists($table, 'id')
            ->where(fn ($q) => $q->where('tenant_id', $tenantId)->orWhereNull('tenant_id'));
    }
}
