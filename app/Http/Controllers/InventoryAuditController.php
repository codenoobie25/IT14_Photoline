<?php

namespace App\Http\Controllers;

use App\Models\InventoryAudit;
use App\Models\InventoryAuditItem;
use App\Models\InventoryItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryAuditController extends Controller
{
    public function managerIndex(Request $request)
    {
        $dateFrom = $this->validDate($request->query('date_from'));
        $dateTo = $this->validDate($request->query('date_to'));
        $auditor = is_string($request->query('auditor')) ? trim($request->query('auditor')) : '';
        $product = is_string($request->query('product')) ? trim($request->query('product')) : '';

        // The manager only sees FINISHED audits. Drafts are still being counted by staff,
        // so they are neither listed nor included in any of the numbers below.
        $finalized = fn () => InventoryAudit::query()
            ->where('status', 'finalized')
            ->when($auditor !== '', fn ($query) => $query->whereRaw('LOWER(auditor_name) LIKE ?', ['%' . strtolower($auditor) . '%']))
            ->when($product !== '', fn ($query) => $query->whereHas('items', fn ($items) => $items
                ->where(function ($match) use ($product) {
                    $needle = '%' . strtolower($product) . '%';
                    $match->whereRaw('LOWER(item_name) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(item_code) LIKE ?', [$needle]);
                })))
            ->when($dateFrom, fn ($query) => $query->whereDate('audit_date', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->whereDate('audit_date', '<=', $dateTo));

        $audits = $finalized()
            ->withCount([
                'items',
                'items as counted_items_count' => fn ($query) => $query->whereNotNull('physical_quantity'),
            ])
            ->latest('audit_date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('branch-manager.audits.index', compact('audits'));
    }

    public function managerShow(InventoryAudit $audit)
    {
        // Drafts are not part of the manager's records yet.
        abort_unless($audit->isFinalized(), 404);

        $audit->load(['items' => fn ($query) => $query->orderBy('item_name')]);

        return view('branch-manager.audits.show', compact('audit'));
    }

    public function staffIndex(Request $request)
    {
        $staffId = auth('staff')->id();
        $dateFrom = $this->validDate($request->query('date_from'));
        $dateTo = $this->validDate($request->query('date_to'));
        $status = $request->query('status');
        $auditor = is_string($request->query('auditor')) ? trim($request->query('auditor')) : '';
        $product = is_string($request->query('product')) ? trim($request->query('product')) : '';

        $audits = InventoryAudit::query()
            ->where('staff_id', $staffId)
            ->withCount('items')
            ->with('items')
            ->when($dateFrom, fn ($query) => $query->whereDate('audit_date', '>=', $dateFrom))
            ->when($dateTo, fn ($query) => $query->whereDate('audit_date', '<=', $dateTo))
            ->when(is_string($status) && in_array($status, ['draft', 'finalized'], true), fn ($query) => $query->where('status', $status))
            ->when($auditor !== '', fn ($query) => $query->whereRaw('LOWER(auditor_name) LIKE ?', ['%' . strtolower($auditor) . '%']))
            ->when($product !== '', function ($query) use ($product) {
                $needle = '%' . strtolower($product) . '%';
                $query->whereHas('items', function ($items) use ($needle) {
                    $items->where(function ($match) use ($needle) {
                        $match->whereRaw('LOWER(item_name) LIKE ?', [$needle])
                            ->orWhereRaw('LOWER(item_code) LIKE ?', [$needle]);
                    });
                });
            })
            ->latest('audit_date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $summaryItems = InventoryAuditItem::query()->whereHas('audit', function ($query) use ($staffId, $dateFrom, $dateTo) {
            $query->where('staff_id', $staffId)
                ->when($dateFrom, fn ($q) => $q->whereDate('audit_date', '>=', $dateFrom))
                ->when($dateTo, fn ($q) => $q->whereDate('audit_date', '<=', $dateTo));
        });

        $summary = [
            'audits' => InventoryAudit::where('staff_id', $staffId)
                ->when($dateFrom, fn ($q) => $q->whereDate('audit_date', '>=', $dateFrom))
                ->when($dateTo, fn ($q) => $q->whereDate('audit_date', '<=', $dateTo))
                ->count(),
            'items_checked' => (clone $summaryItems)->whereNotNull('physical_quantity')->count(),
            'shortages' => (clone $summaryItems)->where('status', 'Shortage')->count(),
            'excesses' => (clone $summaryItems)->where('status', 'Excess')->count(),
            'matched' => (clone $summaryItems)->where('status', 'Matched')->count(),
        ];

        return view('staff.audits.index', compact('audits', 'summary'));
    }

    public function create()
    {
        if (! InventoryItem::exists()) {
            return redirect()->route('staff.audits')->with('error', 'Add inventory items before creating an audit.');
        }

        $staff = auth('staff')->user();

        $audit = DB::transaction(function () use ($staff) {
            $audit = InventoryAudit::create([
                'audit_number' => 'TEMP-' . strtoupper(bin2hex(random_bytes(4))),
                'audit_date' => now()->toDateString(),
                'auditor_name' => $staff->full_name,
                'staff_id' => $staff->id,
                'status' => 'draft',
            ]);

            $audit->update(['audit_number' => 'AUD-' . str_pad((string) $audit->id, 6, '0', STR_PAD_LEFT)]);

            foreach (InventoryItem::orderBy('name')->get() as $item) {
                $audit->items()->create([
                    'inventory_item_id' => $item->id,
                    'item_code' => $item->item_code,
                    'item_name' => $item->name,
                    'unit' => $item->unit,
                    'recorded_quantity' => $item->quantity,
                    'counted_quantity' => 0,
                    'physical_quantity' => null,
                    'discrepancy' => 0,
                    'status' => 'Not Counted',
                ]);
            }

            return $audit;
        });

        return redirect()->route('staff.audits.show', $audit)->with('success', 'Audit created. Enter the physical counts, save your changes, and finalize when complete.');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'audit_date' => ['required', 'date'],
        ]);

        $staff = auth('staff')->user();

        $audit = DB::transaction(function () use ($data, $staff) {
            $audit = InventoryAudit::create([
                'audit_number' => 'TEMP-' . strtoupper(bin2hex(random_bytes(4))),
                'audit_date' => $data['audit_date'],
                'auditor_name' => $staff->full_name,
                'staff_id' => $staff->id,
                'status' => 'draft',
            ]);

            $audit->update(['audit_number' => 'AUD-' . str_pad((string) $audit->id, 6, '0', STR_PAD_LEFT)]);

            foreach (InventoryItem::orderBy('name')->get() as $item) {
                $audit->items()->create([
                    'inventory_item_id' => $item->id,
                    'item_code' => $item->item_code,
                    'item_name' => $item->name,
                    'unit' => $item->unit,
                    'recorded_quantity' => $item->quantity,
                    'counted_quantity' => 0,
                    'physical_quantity' => null,
                    'discrepancy' => 0,
                    'status' => 'Not Counted',
                ]);
            }

            return $audit;
        });

        return redirect()->route('staff.audits.show', $audit)->with('success', 'Audit created. Enter the physical counts, save your changes, and finalize when complete.');
    }

    public function staffShow(InventoryAudit $audit)
    {
        $this->ensureStaffOwnsAudit($audit);
        $audit->load(['items' => fn ($query) => $query->orderBy('item_name')]);

        return view('staff.audits.show', compact('audit'));
    }

    public function update(Request $request, InventoryAudit $audit)
    {
        $this->ensureStaffOwnsAudit($audit);

        $data = $request->validate([
            'items' => ['sometimes', 'array'],
            'items.*.physical_quantity' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'items.*.remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($audit, $data) {
            $lockedAudit = InventoryAudit::whereKey($audit->id)->lockForUpdate()->firstOrFail();

            if ($lockedAudit->isFinalized()) {
                abort(403, 'Finalized audits cannot be edited.');
            }

            foreach (($data['items'] ?? []) as $itemId => $values) {
                if (! is_numeric($itemId)) {
                    continue;
                }

                $item = $lockedAudit->items()->whereKey((int) $itemId)->first();

                if (! $item) {
                    continue;
                }

                $physical = isset($values['physical_quantity']) && $values['physical_quantity'] !== ''
                    ? (int) $values['physical_quantity']
                    : null;
                $wasPhysical = $item->physical_quantity;
                if (! is_null($physical) && (is_null($wasPhysical) || (int) $wasPhysical !== $physical)) {
                    $currentStock = InventoryItem::whereKey($item->inventory_item_id)->lockForUpdate()->value('quantity');
                    if ($currentStock !== null) {
                        $item->recorded_quantity = (int) $currentStock;
                    }
                }
                $difference = is_null($physical) ? 0 : $physical - (int) $item->recorded_quantity;
                $result = is_null($physical) ? 'Not Counted' : ($difference < 0 ? 'Shortage' : ($difference > 0 ? 'Excess' : 'Matched'));

                $item->update([
                    'recorded_quantity' => $item->recorded_quantity,
                    'physical_quantity' => $physical,
                    'counted_quantity' => $physical ?? 0,
                    'discrepancy' => $difference,
                    'status' => $result,
                    'counted_at' => is_null($physical) ? null : now(),
                    'remarks' => $values['remarks'] ?? null,
                ]);
            }
        });

        return redirect()->route('staff.audits.show', $audit)->with('success', 'Audit changes saved. You can continue editing until you finalize it.');
    }

    public function finalize(Request $request, InventoryAudit $audit)
    {
        $this->ensureStaffOwnsAudit($audit);

        $validated = $request->has('items')
            ? $request->validate([
                'items' => ['required', 'array'],
                'items.*.physical_quantity' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
                'items.*.remarks' => ['nullable', 'string', 'max:1000'],
            ])
            : null;

        DB::transaction(function () use ($audit, $validated) {
            $lockedAudit = InventoryAudit::whereKey($audit->id)->lockForUpdate()->firstOrFail();

            if ($lockedAudit->isFinalized()) {
                abort(403, 'This audit is already finalized and cannot be changed.');
            }

            if ($validated !== null) {
                $existingItems = $lockedAudit->items()->get()->keyBy('id');
                foreach ($validated['items'] as $itemId => $row) {
                    $item = $existingItems->get((int) $itemId);
                    if (! $item) {
                        continue;
                    }
                    $physical = array_key_exists('physical_quantity', $row) && $row['physical_quantity'] !== null && $row['physical_quantity'] !== ''
                        ? (int) $row['physical_quantity']
                        : null;
                    $item->update([
                        'physical_quantity' => $physical,
                        'counted_quantity' => $physical ?? 0,
                        'remarks' => isset($row['remarks']) ? (trim((string) $row['remarks']) ?: null) : $item->remarks,
                        'counted_at' => $physical !== null ? ($item->counted_at ?? now()) : null,
                    ]);
                }
            }

            if ($lockedAudit->items()->whereNull('physical_quantity')->exists()) {
                throw ValidationException::withMessages([
                    'items' => 'Enter a physical count for every listed item before finalizing this audit.',
                ]);
            }

            // Stock can move (sales, deliveries, material use) between the moment an item was
            // counted and the moment the audit is finalized. Compare every physical count against
            // the system stock as it is RIGHT NOW, so the saved shortage/excess is accurate.
            foreach ($lockedAudit->items()->get() as $item) {
                $currentStock = $item->inventory_item_id
                    ? InventoryItem::whereKey($item->inventory_item_id)->lockForUpdate()->value('quantity')
                    : null;

                $recorded = $currentStock !== null ? (int) $currentStock : (int) $item->recorded_quantity;
                $difference = (int) $item->physical_quantity - $recorded;

                $item->update([
                    'recorded_quantity' => $recorded,
                    'counted_quantity' => (int) $item->physical_quantity,
                    'discrepancy' => $difference,
                    'status' => $difference < 0 ? 'Shortage' : ($difference > 0 ? 'Excess' : 'Matched'),
                ]);
            }

            $lockedAudit->update([
                'status' => 'finalized',
                'finalized_at' => now(),
                'finalized_by' => auth('staff')->id(),
            ]);
        });

        return redirect()->route('staff.audits.show', $audit)->with('success', 'Audit finalized successfully. It is now read-only.');
    }

    private function ensureStaffOwnsAudit(InventoryAudit $audit): void
    {
        abort_unless((int) $audit->staff_id === (int) auth('staff')->id(), 403);
    }

    private function validDate(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $parsed && $parsed->format('Y-m-d') === $value ? $value : null;
    }
}
