<x-staff-layout title="Audit Details">
    <link rel="stylesheet" href="{{ asset('css/audits.css') }}">

    <div class="staffui-pagehead audit-pagehead">
        <div>
            <h1>{{ $audit->audit_number }}</h1>
            <p>{{ $audit->audit_date->format('M d, Y') }} · Auditor: {{ $audit->auditor_name }} · Status: <strong>{{ $audit->isFinalized() ? 'Finalized' : 'In Progress' }}</strong></p>
        </div>
        <div class="audit-actions">
            @if ($audit->isFinalized())
                <button class="staffui-btn staffui-btn-outline" onclick="window.print()" type="button">Print Report</button>
            @endif
            <a class="staffui-btn staffui-btn-outline" href="{{ route('staff.audits') }}">Back to Audits</a>
        </div>
    </div>

    @if (session('success'))<div class="staffui-alert staffui-alert-success">{{ session('success') }}</div>@endif
    @if ($errors->any())
        <div class="staffui-alert staffui-alert-error">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @if ($audit->isFinalized())<div class="staffui-alert staffui-alert-success">This audit is finalized and read-only.</div>@endif
    <div id="auditInlineError" class="staffui-alert staffui-alert-error" role="alert" style="display:none"></div>

    <form id="audit-update-form" method="POST" action="{{ route('staff.audits.update', $audit) }}">
        @csrf
        @method('PUT')
        <div class="staffui-tablecard" style="overflow-x:auto">
            <table class="staffui-table">
                <thead><tr><th>Item Code</th><th>Item</th><th>Recorded</th><th>Physical Count</th><th>Difference</th><th>Result</th><th>Item Remarks</th></tr></thead>
                <tbody>
                    @foreach ($audit->items as $item)
                        @php
                            $physical = old('items.' . $item->id . '.physical_quantity', $item->physical_quantity);
                            $hasPhysical = $physical !== null && $physical !== '';
                            $difference = $hasPhysical ? ((int) $physical - (int) $item->recorded_quantity) : null;
                            $result = ! $hasPhysical ? 'Not Counted' : ($difference < 0 ? 'Shortage' : ($difference > 0 ? 'Excess' : 'Matched'));
                            $badgeClass = ! $hasPhysical ? '' : ($difference < 0 ? 'audit-status-shortage' : ($difference > 0 ? 'audit-status-excess' : 'audit-status-matched'));
                        @endphp
                        <tr data-recorded="{{ (int) $item->recorded_quantity }}" data-unit="{{ $item->unit }}">
                            <td>{{ $item->item_code }}</td>
                            <td>{{ $item->item_name }}</td>
                            <td>{{ $item->recorded_quantity }} {{ $item->unit }}</td>
                            <td>
                                @if ($audit->isFinalized())
                                    {{ $hasPhysical ? $physical : '—' }} {{ $item->unit }}
                                @else
                                    <input class="audit-count-input" type="number" min="0" step="1" name="items[{{ $item->id }}][physical_quantity]" value="{{ $physical }}" aria-label="Physical count for {{ $item->item_name }}">
                                @endif
                            </td>
                            <td class="js-audit-diff">{{ is_null($difference) ? '—' : (($difference > 0 ? '+' : '') . $difference . ' ' . $item->unit) }}</td>
                            <td class="js-audit-result">
                                @if ($badgeClass)
                                    <span class="audit-status-badge {{ $badgeClass }}">{{ $result }}</span>
                                @else
                                    {{ $result }}
                                @endif
                            </td>
                            <td>
                                @if ($audit->isFinalized())
                                    {{ $item->remarks ?: '—' }}
                                @else
                                    <input class="audit-remark-input" type="text" name="items[{{ $item->id }}][remarks]" value="{{ old('items.' . $item->id . '.remarks', $item->remarks) }}" aria-label="Remarks for {{ $item->item_name }}">
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </form>

    <div class="audit-form-actions" style="margin-top:16px">
            @if (! $audit->isFinalized())
                <button class="staffui-btn staffui-btn-outline" type="submit" form="audit-update-form">Save Draft</button>
                <form id="finalize-audit-form" method="POST" action="{{ route('staff.audits.finalize', $audit) }}" data-confirm="Save current counts and finalize this audit? It will become read-only." data-confirm-title="Finalize audit" data-confirm-ok="Finalize">
                    @csrf
                    <div id="finalizeSyncedInputs"></div>
                    <button class="staffui-btn" type="submit">Finalize Audit</button>
                </form>
            @endif
    </div>
@if (! $audit->isFinalized())
<script>
    (function () {
        const updateForm = document.getElementById('audit-update-form');
        const finalizeForm = document.getElementById('finalize-audit-form');
        const syncedContainer = document.getElementById('finalizeSyncedInputs');
        const errorBox = document.getElementById('auditInlineError');

        function updateRow(row) {
            const input = row.querySelector('input[name$="[physical_quantity]"]');
            const diffCell = row.querySelector('.js-audit-diff');
            const resultCell = row.querySelector('.js-audit-result');
            const recorded = Number(row.dataset.recorded || 0);
            const unit = row.dataset.unit || '';
            const raw = input.value.trim();

            input.style.borderColor = '';

            if (raw === '' || Number.isNaN(Number(raw))) {
                diffCell.textContent = '—';
                resultCell.textContent = 'Not Counted';
                return;
            }

            const diff = Math.trunc(Number(raw)) - recorded;
            diffCell.textContent = (diff > 0 ? '+' : '') + diff + ' ' + unit;

            const badge = document.createElement('span');
            if (diff < 0) {
                badge.className = 'audit-status-badge audit-status-shortage';
                badge.textContent = 'Shortage';
            } else if (diff > 0) {
                badge.className = 'audit-status-badge audit-status-excess';
                badge.textContent = 'Excess';
            } else {
                badge.className = 'audit-status-badge audit-status-matched';
                badge.textContent = 'Matched';
            }
            resultCell.replaceChildren(badge);
        }

        updateForm.querySelectorAll('tbody tr').forEach(function (row) {
            const input = row.querySelector('input[name$="[physical_quantity]"]');
            if (input) {
                input.addEventListener('input', function () {
                    updateRow(row);
                    errorBox.style.display = 'none';
                });
            }
        });

        finalizeForm.addEventListener('submit', function (event) {
            const countInputs = Array.from(updateForm.querySelectorAll('input[name$="[physical_quantity]"]'));
            const missingInputs = countInputs.filter(function (input) { return input.value.trim() === ''; });

            if (missingInputs.length > 0) {
                event.preventDefault();
                missingInputs.forEach(function (input) { input.style.borderColor = '#dc2626'; });
                errorBox.textContent = 'Please enter a physical count for all ' + missingInputs.length + ' remaining item(s) highlighted below before finalizing.';
                errorBox.style.display = 'block';
                missingInputs[0].focus();
                return;
            }

            errorBox.style.display = 'none';
            syncedContainer.innerHTML = '';
            updateForm.querySelectorAll('input[name^="items["]').forEach(function (field) {
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = field.name;
                hidden.value = field.value;
                syncedContainer.appendChild(hidden);
            });
        });
    })();
</script>
@endif
</x-staff-layout>
