{{-- Navigation aus den aktiven Modulen (config/assetmanagement.php). --}}
@php($isAdmin = auth()->user()->isAdmin())

@foreach (($moduleNavigation ?? []) as $group)
    @php($visibleItems = collect($group['items'] ?? [])->filter(function ($item) use ($isAdmin) {
        if (($item['can'] ?? null) === 'admin' && ! $isAdmin) {
            return false;
        }
        // Feingranulare Rechte über ein Gate (siehe AuthServiceProvider)
        if (isset($item['gate']) && ! \Illuminate\Support\Facades\Gate::allows($item['gate'])) {
            return false;
        }
        return \Illuminate\Support\Facades\Route::has($item['route']);
    }))

    @if ($visibleItems->isNotEmpty())
        @if (! empty($group['group']))
            <div class="nav-group">{{ $group['group'] }}</div>
        @endif

        @foreach ($visibleItems as $item)
            <a href="{{ route($item['route']) }}"
               class="{{ request()->routeIs($item['match'] ?? $item['route']) ? 'active' : '' }}">
                {{ $item['label'] }}
            </a>
        @endforeach
    @endif
@endforeach
