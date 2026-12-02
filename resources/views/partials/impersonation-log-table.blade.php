@php($showTenant = $showTenant ?? true)
<div class="card overflow-x-auto">
    <table class="table">
        <thead>
        <tr>
            <th>When</th>
            @if ($showTenant)<th>Tenant</th>@endif
            <th>Context</th>
            <th>Who</th>
            <th>Impersonated</th>
            <th>Started</th>
            <th>Ended</th>
            <th>Status</th>
            <th>IP</th>
        </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
        @forelse ($logs as $log)
            @php($status = $log->status())
            <tr>
                <td>{{ $log->created_at->toDateTimeString() }}</td>
                @if ($showTenant)
                    <td>
                        @if ($log->tenant && Route::has('central.tenants.show'))
                            <a href="{{ route('central.tenants.show', $log->tenant_id) }}" class="link">{{ $log->tenant->name }}</a>
                        @else
                            <span class="text-gray-500">{{ $log->tenant_id }}</span>
                        @endif
                    </td>
                @endif
                <td>
                    <span @class(['badge', 'bg-purple-100 text-purple-800' => $log->context === 'central', 'bg-sky-100 text-sky-800' => $log->context === 'tenant'])>
                        {{ $log->context === 'central' ? 'Central → tenant' : 'Within tenant' }}
                    </span>
                </td>
                <td>
                    <p class="font-medium text-gray-900">{{ $log->impersonator_name }}</p>
                    <p class="text-xs text-gray-500">{{ $log->impersonator_email }} · {{ str_replace('_', ' ', $log->impersonator_role ?? $log->impersonator_type) }}</p>
                </td>
                <td>
                    <p class="font-medium text-gray-900">{{ $log->impersonated_name }}</p>
                    <p class="text-xs text-gray-500">{{ $log->impersonated_email }} · {{ $log->impersonated_role }}</p>
                </td>
                <td>{{ $log->started_at?->toDateTimeString() ?? '—' }}</td>
                <td>
                    {{ $log->ended_at?->toDateTimeString() ?? '—' }}
                    @if ($log->end_reason) <p class="text-xs text-gray-500">{{ $log->end_reason }}</p> @endif
                </td>
                <td>
                    <span @class([
                        'badge',
                        'bg-amber-100 text-amber-800' => $status === 'active',
                        'bg-green-100 text-green-800' => $status === 'ended',
                        'bg-gray-100 text-gray-600' => in_array($status, ['expired', 'link issued']),
                    ])>{{ ucfirst($status) }}</span>
                    @if ($log->duration()) <p class="text-xs text-gray-500">{{ $log->duration() }}</p> @endif
                </td>
                <td class="font-mono text-xs text-gray-500">{{ $log->ip_address }}</td>
            </tr>
        @empty
            <tr><td colspan="9" class="py-10 text-center text-gray-500">No impersonations recorded.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $logs->links() }}</div>
