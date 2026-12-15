<?php

namespace App\Http\Controllers;

use App\Models\CustomerTransaction;
use App\Models\InventoryAudit;
use App\Models\InventoryItem;
use App\Models\InventoryRequest;
use App\Models\Staff;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

// The two dashboards. They only READ data, nothing here changes any record.
class DashboardController extends Controller
{
    // How many lines each dashboard table shows per page
    private const RECENT = 5;

    // ---------- Branch manager ----------
    public function manager(Request $request)
    {
        // Completed sales this month (completed = fully paid and stock already deducted).
        // "Today" is picked out of the same list, so we only ask the database once.
        $monthSales = CustomerTransaction::with(['details', 'payments'])
            ->where('status', 'Completed')
            ->whereDate('transaction_date', '>=', now()->startOfMonth())
            ->get();
        $todaySales = $monthSales->filter(fn ($transaction) => $transaction->transaction_date->isToday());

        $sales = [
            'today' => $this->salesTotals($todaySales),
            'month' => $this->salesTotals($monthSales),
        ];

        // Items that need attention, most urgent first, paginated independently.
        $allAlerts = $this->stockAlerts();
        $alertsPage = max(1, (int) $request->query('alerts_page', 1));
        $stockAlerts = (new LengthAwarePaginator(
            $allAlerts->forPage($alertsPage, self::RECENT)->values(),
            $allAlerts->count(),
            self::RECENT,
            $alertsPage,
            ['path' => $request->url(), 'pageName' => 'alerts_page']
        ))->withQueryString();

        $summary = [
            'low_stock' => array_sum(InventoryItem::lowStockCounts()), // low + out of stock
            'pending_requests' => InventoryRequest::where('status', 'pending')->count(),
            'draft_audits' => InventoryAudit::where('status', 'draft')->count(),
            'staff' => Staff::count(),
        ];

        $recentTransactions = CustomerTransaction::with(['details', 'payments'])
            ->latest('transaction_date')->latest('id')
            ->paginate(self::RECENT, ['*'], 'transactions_page')
            ->withQueryString();

        $recentRequests = InventoryRequest::with('staff')
            ->latest()
            ->paginate(self::RECENT, ['*'], 'requests_page')
            ->withQueryString();

        $recentAudits = InventoryAudit::where('status', 'finalized')
            ->latest('audit_date')->latest('id')
            ->paginate(self::RECENT, ['*'], 'audits_page')
            ->withQueryString();

        return view('branch-manager.dashboard', [
            'sales' => $sales,
            'summary' => $summary,
            'stockAlertTotal' => $allAlerts->count(),
            'stockAlerts' => $stockAlerts,
            'recentTransactions' => $recentTransactions,
            'recentRequests' => $recentRequests,
            'recentAudits' => $recentAudits,
        ]);
    }

    // ---------- Staff (only the logged-in staff member's own records) ----------
    public function staff(Request $request)
    {
        $staff = auth('staff')->user();

        $pending = CustomerTransaction::with(['details', 'payments'])
            ->where('staff_id', $staff->id)
            ->where('status', 'Pending')
            ->get();

        $summary = [
            'pending_transactions' => $pending->count(),
            'balance_owed' => round($pending->sum('balance'), 2), // what customers still owe on those
            'completed_today' => CustomerTransaction::where('staff_id', $staff->id)
                ->where('status', 'Completed')
                ->whereDate('transaction_date', today())
                ->count(),
            'draft_audits' => InventoryAudit::where('staff_id', $staff->id)->where('status', 'draft')->count(),
            'pending_requests' => $staff->inventoryRequests()->where('status', 'pending')->count(),
        ];

        $recentTransactions = CustomerTransaction::with(['details', 'payments'])
            ->where('staff_id', $staff->id)
            ->latest('transaction_date')->latest('id')
            ->paginate(self::RECENT, ['*'], 'transactions_page')
            ->withQueryString();

        $recentRequests = $staff->inventoryRequests()
            ->latest()
            ->paginate(self::RECENT, ['*'], 'requests_page')
            ->withQueryString();

        $recentAudits = InventoryAudit::where('staff_id', $staff->id)
            ->latest('audit_date')->latest('id')
            ->paginate(self::RECENT, ['*'], 'audits_page')
            ->withQueryString();

        return view('staff.dashboard', compact('staff', 'summary', 'recentTransactions', 'recentRequests', 'recentAudits'));
    }

    // ---------- Helpers ----------

    // How many transactions, and the money on them (same rules as the Reports page)
    private function salesTotals($transactions): array
    {
        return [
            'count' => $transactions->count(),
            'billed' => round($transactions->sum('total_amount'), 2),    // after discounts
            'collected' => round($transactions->sum('amount_paid'), 2),  // payments received
        ];
    }

    // Every item with a warning (out of stock, low, expired, expiring soon), most urgent first
    private function stockAlerts()
    {
        $alerts = collect();

        foreach (InventoryItem::orderBy('name')->get() as $item) {
            $flags = $item->stockFlags();

            if (! $flags) {
                continue;
            }

            $item->flags = $flags;
            // 0 = most urgent
            $item->urgency = match (true) {
                in_array('Out of stock', $flags) => 0,
                in_array('Expired', $flags) => 1,
                in_array('Low stock', $flags) => 2,
                default => 3,
            };
            $alerts->push($item);
        }

        return $alerts->sortBy('urgency')->values();
    }
}
