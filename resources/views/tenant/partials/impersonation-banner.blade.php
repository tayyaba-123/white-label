@php($impersonation = session(\App\Services\Impersonation::SESSION_KEY))
@if ($impersonation && auth('web')->check())
    <div class="flex flex-wrap items-center justify-center gap-x-4 gap-y-2 bg-amber-400 px-4 py-2 text-sm text-amber-950" role="alert" data-impersonation-banner>
        <x-icon name="shield" class="h-5 w-5" />
        <span>
            You are impersonating <strong>{{ $impersonation['impersonated_name'] }}</strong>
            <span class="opacity-75">
                (as {{ $impersonation['impersonator_name'] }}{{ $impersonation['context'] === 'central' ? ', central team' : '' }})
            </span>
        </span>
        <form method="POST" action="{{ route('tenant.impersonation.stop') }}">
            @csrf
            <button class="rounded-md bg-amber-950 px-3 py-1 text-xs font-semibold text-white hover:bg-amber-900">Stop impersonating</button>
        </form>
    </div>
@endif
