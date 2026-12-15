@php
    $money = fn ($v) => '₱' . number_format((float) $v, 2);
    $day = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('M d, Y') : '—';
@endphp

<x-staff-layout title="Dashboard">
    <link rel="stylesheet" href="{{ asset('css/staff-dashboard.css') }}">

    <section class="sdash-page">
        <header class="sdash-heading">
            <div><p class="sdash-eyebrow">STAFF PORTAL / OVERVIEW</p><h1>Welcome, {{ $staff->first_name }}!</h1></div>
            <div class="sdash-date" aria-live="off">
                <span>Today</span>
                <strong id="sdashDate">{{ now()->format('D, M j, Y') }}</strong>
                <span class="sdash-time" id="sdashClock">{{ now()->format('g:i:s A') }}</span>
            </div>
        </header>

        <section class="sdash-section" aria-labelledby="sdash-summary-title">
            <div class="sdash-section-heading">
                <div><h2 id="sdash-summary-title">Your workload</h2></div>
                <button type="button"
                        class="sdash-expand-btn"
                        id="sdashToggleStats"
                        aria-expanded="false"
                        aria-controls="sdashStatsGrid">
                    <span id="sdashToggleLabel">Show 2 more</span>
                    <span class="sdash-expand-icon" aria-hidden="true">▾</span>
                </button>
            </div>
            <div class="sdash-stats" id="sdashStatsGrid">
                <article class="sdash-stat"><span class="sdash-stat-label">Pending transactions</span><strong>{{ $summary['pending_transactions'] }}</strong><span class="sdash-stat-foot">Orders awaiting completion</span></article>
                <article class="sdash-stat sdash-stat-attention"><span class="sdash-stat-label">Outstanding balance</span><strong>{{ $money($summary['balance_owed']) }}</strong><span class="sdash-stat-foot">Across your pending transactions</span></article>
                <article class="sdash-stat"><span class="sdash-stat-label">Completed today</span><strong>{{ $summary['completed_today'] }}</strong><span class="sdash-stat-foot">Transactions marked completed</span></article>
                <article class="sdash-stat sdash-stat-extra" hidden><span class="sdash-stat-label">Draft audits</span><strong>{{ $summary['draft_audits'] }}</strong><span class="sdash-stat-foot">Audits not yet finalized</span></article>
                <article class="sdash-stat sdash-stat-extra" hidden><span class="sdash-stat-label">Pending requests</span><strong>{{ $summary['pending_requests'] }}</strong><span class="sdash-stat-foot">Awaiting manager review</span></article>
            </div>
        </section>

        <div class="sdash-grid">
            <section class="sdash-panel"><div class="sdash-panel-heading"><div><h2>My recent transactions</h2></div></div>
                <div class="sdash-table-wrap"><table class="sdash-table"><thead><tr><th>Control no.</th><th>Customer</th><th class="is-number">Balance</th><th>Status</th></tr></thead><tbody>
                    @forelse ($recentTransactions as $transaction)<tr><td class="sdash-primary-cell">{{ $transaction->control_number }}</td><td>{{ $transaction->customer_name }}</td><td class="is-number">{{ $transaction->status === 'Voided' ? '—' : $money($transaction->balance) }}</td><td><span class="sdash-status status-{{ strtolower($transaction->status) }}">{{ $transaction->status }}</span></td></tr>
                    @empty<tr><td colspan="4" class="sdash-empty">No transactions recorded yet.</td></tr>@endforelse
                </tbody></table></div>
                <div class="sdash-panel-footer">
                    <div class="sdash-panel-pager">{{ $recentTransactions->links() }}</div>
                    <a class="sdash-view-all" href="{{ route('staff.transactions') }}">View All Transactions <span aria-hidden="true">→</span></a>
                </div>
            </section>

            <section class="sdash-panel"><div class="sdash-panel-heading"><div><h2>My recent inventory requests</h2></div></div>
                <div class="sdash-table-wrap"><table class="sdash-table"><thead><tr><th>Item</th><th>Type</th><th>Submitted</th><th>Status</th></tr></thead><tbody>
                    @forelse ($recentRequests as $request)<tr><td class="sdash-primary-cell">{{ $request->item_name }}</td><td>{{ $request->type_label }}</td><td>{{ $day($request->created_at) }}</td><td><span class="sdash-status status-{{ strtolower($request->status) }}">{{ ucfirst($request->status) }}</span></td></tr>
                    @empty<tr><td colspan="4" class="sdash-empty">No inventory requests yet.</td></tr>@endforelse
                </tbody></table></div>
                <div class="sdash-panel-footer">
                    <div class="sdash-panel-pager">{{ $recentRequests->links() }}</div>
                    <a class="sdash-view-all" href="{{ route('staff.inventory.requests') }}">View All Requests <span aria-hidden="true">→</span></a>
                </div>
            </section>

            <section class="sdash-panel"><div class="sdash-panel-heading"><div><h2>My recent audits</h2></div></div>
                <div class="sdash-table-wrap"><table class="sdash-table"><thead><tr><th>Audit no.</th><th>Date</th><th>Status</th></tr></thead><tbody>
                    @forelse ($recentAudits as $audit)<tr><td class="sdash-primary-cell">{{ $audit->audit_number }}</td><td>{{ $day($audit->audit_date) }}</td><td><span class="sdash-status {{ $audit->isFinalized() ? 'status-completed' : 'status-pending' }}">{{ $audit->isFinalized() ? 'Finalized' : 'Draft' }}</span></td></tr>
                    @empty<tr><td colspan="3" class="sdash-empty">No audits recorded yet.</td></tr>@endforelse
                </tbody></table></div>
                <div class="sdash-panel-footer">
                    <div class="sdash-panel-pager">{{ $recentAudits->links() }}</div>
                    <a class="sdash-view-all" href="{{ route('staff.audits') }}">View All Audits <span aria-hidden="true">→</span></a>
                </div>
            </section>
        </div>
    </section>

    <script>
        (function () {
            var dateEl = document.getElementById('sdashDate');
            var clockEl = document.getElementById('sdashClock');
            var dateFmt = new Intl.DateTimeFormat(undefined, { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' });
            var timeFmt = new Intl.DateTimeFormat(undefined, { hour: 'numeric', minute: '2-digit', second: '2-digit', hour12: true });

            function updateClock() {
                var now = new Date();
                if (dateEl) dateEl.textContent = dateFmt.format(now);
                if (clockEl) clockEl.textContent = timeFmt.format(now);
            }
            updateClock();
            setInterval(updateClock, 1000);

            var toggleBtn = document.getElementById('sdashToggleStats');
            var toggleLabel = document.getElementById('sdashToggleLabel');
            var extraCards = document.querySelectorAll('#sdashStatsGrid .sdash-stat-extra');

            if (toggleBtn && extraCards.length) {
                toggleBtn.addEventListener('click', function () {
                    var expanded = toggleBtn.getAttribute('aria-expanded') === 'true';
                    var next = !expanded;
                    toggleBtn.setAttribute('aria-expanded', String(next));
                    if (toggleLabel) toggleLabel.textContent = next ? 'Show less' : 'Show 2 more';
                    extraCards.forEach(function (card) {
                        card.hidden = !next;
                    });
                });
            }
        })();
    </script>
</x-staff-layout>
