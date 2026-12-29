@if (session('status'))
    <div class="alert alert-success" role="status">{{ session('status') }}</div>
@endif

@if (session('error'))
    <div class="alert alert-error" role="alert">{{ session('error') }}</div>
@endif

@if ($errors->any() && ! isset($hideErrorSummary))
    <div class="alert alert-error" role="alert">
        {{ __('common.check_input') }}
        <ul style="margin:.4rem 0 0 1rem;padding:0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
