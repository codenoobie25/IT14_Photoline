<x-app-layout>
    <link rel="stylesheet" href="{{ asset('css/branch-manager/users.css') }}">
    <link rel="stylesheet" href="{{ asset('css/branch-manager/audits.css') }}">

    <div class="audit-manager-screen users-container audit-manager-page">
        <div class="users-header">
            <div>
                <h1 class="users-title">{{ $audit->audit_number }}</h1>
                <p class="users-subtitle">
                    {{ $audit->audit_date->format('M d, Y') }} · {{ $audit->auditor_name }} · {{ ucfirst($audit->status) }}
                </p>
            </div>
            <a class="users-btn users-btn-primary" href="{{ route('branch-manager.audits.index') }}">Back to Audits</a>
        </div>

        @if ($audit->isFinalized())
            <div class="users-alert users-alert-success">
                Finalized on {{ ($audit->finalized_at ?? $audit->updated_at)?->format('M d, Y g:i A') }}. This record is read-only.
            </div>
        @else
            <div class="users-alert" style="background:#fffbeb;border:1px solid #fde68a;color:#92400e">This audit is still a draft. The auditor may continue counting items.</div>
        @endif

        <div class="users-card" style="overflow-x:auto">
            <table class="users-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Item</th>
                        <th>Recorded</th>
                        <th>Physical Count</th>
                        <th>Difference</th>
                        <th>Result</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($audit->items as $item)
                        <tr>
                            <td>{{ $item->item_code }}</td>
                            <td>{{ $item->item_name }}</td>
                            <td>{{ $item->recorded_quantity }} {{ $item->unit }}</td>
                            <td>{{ $item->physical_quantity ?? 'Not counted' }}</td>
                            <td>{{ is_null($item->physical_quantity) ? '—' : ((($item->physical_quantity - $item->recorded_quantity) > 0 ? '+' : '') . ($item->physical_quantity - $item->recorded_quantity)) }}</td>
                            <td>
                                @if (is_null($item->physical_quantity))
                                    Not counted
                                @elseif ($item->physical_quantity < $item->recorded_quantity)
                                    <span class="audit-status-badge audit-status-shortage">Shortage</span>
                                @elseif ($item->physical_quantity > $item->recorded_quantity)
                                    <span class="audit-status-badge audit-status-excess">Excess</span>
                                @else
                                    <span class="audit-status-badge audit-status-matched">Matched</span>
                                @endif
                            </td>
                            <td>{{ $item->remarks ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="users-empty">No items recorded in this audit.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
