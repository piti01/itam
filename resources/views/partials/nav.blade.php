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
        <div @if (! empty($group['group'])) role="group" aria-label="{{ $group['group'] }}" @endif>
        @if (! empty($group['group']))
            <div class="nav-group" aria-hidden="true">{{ $group['group'] }}</div>
        @endif

        @foreach ($visibleItems as $item)
            <a href="{{ route($item['route']) }}"
               @if (request()->routeIs($item['match'] ?? $item['route'])) class="active" aria-current="page" @endif>
                {{ $item['label'] }}
            </a>
        @endforeach
        </div>
    @endif
@endforeach
