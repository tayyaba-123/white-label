@if ($tenant->isSuspended())
    <span class="badge bg-amber-100 text-amber-800">Suspended</span>
@else
    <span class="badge bg-green-100 text-green-800">Active</span>
@endif
