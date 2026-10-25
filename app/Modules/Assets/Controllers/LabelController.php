<?php

namespace App\Modules\Assets\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Modules\Assets\Support\AssetQr;
use App\Modules\Assets\Support\AssetZpl;
use Illuminate\Http\Request;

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

        $assets = Asset::with('tenant')
            ->whereIn('id', $this->requestedIds($request))
            ->orderBy('asset_tag')
            ->get();

        abort_if($assets->isEmpty(), 404, 'Keine Geräte für den Etikettendruck ausgewählt.');

        return $this->renderSheet($assets, $request);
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

        $assets = Asset::with('tenant')
            ->whereIn('id', $this->requestedIds($request))
            ->orderBy('asset_tag')
            ->get();

        abort_if($assets->isEmpty(), 404, 'Keine Geräte für den Etikettendruck ausgewählt.');

        $format = $this->resolveFormat($request->query('format'));
        $zpl = AssetZpl::sheet($assets, $format);

        $filename = $assets->count() === 1
            ? 'etikett-'.$assets->first()->asset_tag.'.zpl'
            : 'etiketten-'.now()->format('Ymd-His').'.zpl';

        return response($zpl, 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            // Verhindert, dass der Browser eine alte Fassung aus dem Cache liefert
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
        ]);
    }

    protected function renderSheet($assets, Request $request)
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

    /** Geräte-IDs aus dem ids-Query-Parameter („1,2,3"). */
    protected function requestedIds(Request $request): \Illuminate\Support\Collection
    {
        return collect(explode(',', (string) $request->query('ids')))
            ->map(fn ($id) => (int) trim($id))
            ->filter()
            ->unique()
            ->values();
    }

    /** @return array{key:string,label:string,w:float,h:float,qr:int} */
    protected function resolveFormat(?string $key): array
    {
        $formats = config('assetmanagement.label_formats');
        $key = $key && isset($formats[$key])
            ? $key
            : (auth()->user()?->labelFormat() ?? config('assetmanagement.default_label_format'));

        return ['key' => $key] + $formats[$key];
    }
}
