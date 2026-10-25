<?php

namespace App\Modules\Assets\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\SupportEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupportEventController extends Controller
{
    public function store(Request $request, Asset $asset): RedirectResponse
    {
        $this->authorize('update', $asset); // Schreibrecht am Gerät = Admin

        $data = $this->validateData($request);
        $data['tenant_id'] = $asset->tenant_id;
        $data['asset_id'] = $asset->id;
        $data['created_by'] = $request->user()->id;

        SupportEvent::create($data);

        return redirect()->route('assets.show', $asset)->with('status', __('support.created'));
    }

    public function update(Request $request, SupportEvent $supportEvent): RedirectResponse
    {
        $asset = $supportEvent->asset;
        $this->authorize('update', $asset);

        $supportEvent->update($this->validateData($request));

        return redirect()->route('assets.show', $asset)->with('status', __('support.updated'));
    }

    public function destroy(SupportEvent $supportEvent): RedirectResponse
    {
        $asset = $supportEvent->asset;
        $this->authorize('update', $asset);

        $supportEvent->delete();

        return redirect()->route('assets.show', $asset)->with('status', __('support.deleted'));
    }

    protected function validateData(Request $request): array
    {
        return $request->validate([
            'occurred_on' => ['required', 'date'],
            'type' => ['required', Rule::in(config('assetmanagement.support_event_types'))],
            'title' => ['nullable', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
