<?php

namespace App\Http\Controllers;

use App\Models\LegalPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Rechtstexte: öffentlich lesbar, bearbeitbar nur durch Administratoren.
 * Je Seite und Sprache ein Datensatz.
 *
 * Die Pflege-Routen liegen zusätzlich hinter der admin-Middleware; das
 * Gate manage-legal-pages ist die zweite, unabhängige Schranke.
 */
class LegalPageController extends Controller
{
    /** Öffentliche Anzeige in der aktuellen Sprache – ohne Anmeldung erreichbar. */
    public function show(string $slug)
    {
        $page = LegalPage::resolve($slug);

        abort_if(! $page, 404);

        $others = LegalPage::where('slug', '!=', $slug)
            ->get()
            ->groupBy('slug')
            ->map(fn ($group) => LegalPage::resolve($group->first()->slug))
            ->filter()
            ->values();

        return view('legal.show', ['page' => $page, 'otherPages' => $others]);
    }

    public function index()
    {
        $this->authorize('manage-legal-pages');

        return view('legal.index', [
            'pages' => LegalPage::orderBy('slug')->orderBy('locale')->get(),
        ]);
    }

    public function edit(LegalPage $legalPage)
    {
        $this->authorize('manage-legal-pages');

        return view('legal.edit', [
            'page' => $legalPage,
            // Fassungen derselben Seite in den anderen Sprachen
            'siblings' => LegalPage::where('slug', $legalPage->slug)
                ->where('id', '!=', $legalPage->id)
                ->orderBy('locale')
                ->get(),
        ]);
    }

    public function update(Request $request, LegalPage $legalPage): RedirectResponse
    {
        $this->authorize('manage-legal-pages');

        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'content' => ['nullable', 'string', 'max:100000'],
        ]);

        // Der Filter greift im Model (setContentAttribute).
        $legalPage->update($data);

        return redirect()
            ->route('legal.edit', $legalPage)
            ->with('status', __('legal.saved'));
    }
}
