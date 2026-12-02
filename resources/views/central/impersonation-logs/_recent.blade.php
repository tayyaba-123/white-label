<div class="card">
    <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
        <h2 class="font-semibold text-gray-900">Recent impersonations</h2>
        <a href="{{ route('central.impersonation-logs.index') }}" class="link text-sm">Audit log</a>
    </div>
    <ul class="divide-y divide-gray-100">
        @forelse ($recentImpersonations as $log)
            <li class="px-6 py-3 text-sm">
                <p>
                    <strong>{{ $log->impersonator_name }}</strong>
                    <span class="text-gray-500">as</span>
                    <strong>{{ $log->impersonated_name }}</strong>
                    <span class="text-gray-500">in {{ $log->tenant?->name ?? $log->tenant_id }}</span>
                </p>
                <p class="text-xs text-gray-500">{{ $log->created_at->diffForHumans() }} · {{ $log->status() }}</p>
            </li>
        @empty
            <li class="px-6 py-6 text-sm text-gray-500">No impersonations yet.</li>
        @endforelse
    </ul>
</div>
