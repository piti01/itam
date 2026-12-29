<?php

namespace App\Modules\Assets\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Modules\Assets\Support\AssetQr;
use App\Modules\Assets\Support\AssetZpl;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class LabelController extends Controller
{
    /** Auswahlseite: Geräte ankreuzen, Format wählen, Etiketten erzeugen. */
    public function index(Request $request)
    {
        $this->authorize('print-labels');

        $assets = Asset::with(['category', 'tenant'])
            ->search($request->query('q'))
            ->orderByDesc('id')
            ->paginate(40)
            ->withQueryString();

        return view('assets::labels.index', [
            'assets' => $assets,
            'filters' => $request->only('q'),
            'formats' => config('assetmanagement.label_formats'),
            // Persönliche Vorgabe des Benutzers, sonst Systemstandard
            'defaultFormat' => $request->user()->labelFormat(),
        ]);
    }

    /** Druckbarer Etikettenbogen für die ausgewählten Geräte. */
    public function sheet(Request $request)
    {
        $this->authorize('print-labels');

        return $this->renderSheet($this->requestedAssets($request), $request);
    }

    /** Einzelnes Etikett für ein Gerät. */
    public function single(Request $request, Asset $asset)
    {
        $this->authorize('print-labels');
        $this->authorize('view', $asset);

        return $this->renderSheet(collect([$asset]), $request);
    }

    /**
     * ZPL-Datei für die ausgewählten Geräte zum Download.
     *
     * Direktansteuerung des Etikettendruckers – umgeht den Browser-Druck
     * und damit Treiber-Skalierung und Seitenränder.
     */
    public function zpl(Request $request)
    {
        $this->authorize('print-labels');

        $assets = $this->requestedAssets($request);
        $format = $this->resolveFormat($request->query('format'));
        $zpl = AssetZpl::sheet($assets, $format);

        $filename = $assets->count() === 1
            ? 'etikett-'.preg_replace('/[^A-Za-z0-9._-]+/', '_', $assets->first()->asset_tag).'.zpl'
            : 'etiketten-'.now()->format('Ymd-His').'.zpl';

        return response($zpl, 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            // Verhindert, dass der Browser eine alte Fassung aus dem Cache liefert
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
        ]);
    }

    protected function renderSheet(Collection $assets, Request $request)
    {
        $format = $this->resolveFormat($request->query('format'));

        $labels = $assets->map(fn (Asset $asset) => [
            'asset' => $asset,
            'qr' => AssetQr::svg($asset, 120),
        ]);

        return view('assets::labels.sheet', [
            'labels' => $labels,
            'format' => $format,
            // Gleiche Auswahl, aber als ZPL für den Etikettendrucker
            'zplUrl' => route('labels.zpl', [
                'ids' => $assets->pluck('id')->implode(','),
                'format' => $format['key'],
            ]),
        ]);
    }

    /** Geräte aus dem ids-Query-Parameter („1,2,3"); fremde filtert der Mandanten-Scope heraus. */
    protected function requestedAssets(Request $request): Collection
    {
        $assets = Asset::with('tenant')
            ->whereIn('id', array_map('intval', explode(',', (string) $request->query('ids'))))
            ->orderBy('asset_tag')
            ->get();

        abort_if($assets->isEmpty(), 404);

        return $assets;
    }

    /** @return array{key:string,label:string,w:float,h:float,qr:int} */
    protected function resolveFormat(?string $key): array
    {
        $formats = config('assetmanagement.label_formats');
        $key = $key && isset($formats[$key])
            ? $key
            : auth()->user()->labelFormat();

        return ['key' => $key] + $formats[$key];
    }
}
