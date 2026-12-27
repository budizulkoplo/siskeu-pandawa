<?php

namespace App\Services;

use App\Models\DeliveryOrder;
use App\Models\Invoice;
use App\Models\Purchase;
use App\Models\StockOpname;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StockOpnameCalculator
{
    public function refresh(StockOpname $opname, ?Collection $lines = null): void
    {
        $lines ??= $opname->items()->get();
        if ($lines->isEmpty()) {
            return;
        }

        $periodStart = $opname->opname_date->copy()->startOfMonth();
        $periodEnd = $opname->opname_date->copy()->endOfMonth()->toDateString();
        $previousEnd = $periodStart->copy()->subDay()->toDateString();
        $previousOpname = StockOpname::query()
            ->where('location_id', $opname->location_id)
            ->whereDate('opname_date', $periodStart->copy()->subMonth()->startOfMonth())
            ->where('status', 'closed')
            ->with('items')
            ->first();

        $previousItems = $previousOpname?->items->keyBy('item_id') ?? collect();
        $movements = DB::table('inventory_movements as movements')
            ->leftJoin('invoices', function ($join) {
                $join->on('movements.reference_id', '=', 'invoices.id')
                    ->where('movements.reference_type', '=', Invoice::class);
            })
            ->leftJoin('delivery_orders', function ($join) {
                $join->on('movements.reference_id', '=', 'delivery_orders.id')
                    ->where('movements.reference_type', '=', DeliveryOrder::class);
            })
            ->leftJoin('purchases', function ($join) {
                $join->on('movements.reference_id', '=', 'purchases.id')
                    ->where('movements.reference_type', '=', Purchase::class);
            })
            ->where('movements.location_id', $opname->location_id)
            ->whereIn('movements.item_id', $lines->pluck('item_id'))
            ->whereIn('movements.movement_type', [
                'opening_balance',
                'delivery_in',
                'pembelian',
                'invoice_usage',
                'invoice_edit',
            ])
            ->select([
                'movements.item_id',
                'movements.movement_type',
                'movements.direction',
                'movements.quantity',
                DB::raw("CASE WHEN movements.movement_type = 'invoice_edit' THEN DATE(movements.created_at) ELSE COALESCE(invoices.invoice_date, delivery_orders.delivery_date, purchases.transaction_date, DATE(movements.created_at)) END as effective_date"),
            ])
            ->get()
            ->groupBy('item_id');

        $calculatedAt = now();
        $updates = [];
        foreach ($lines as $line) {
            $itemMovements = $movements->get($line->item_id, collect());
            $incomingThroughPrevious = $this->incomingThrough($itemMovements, $previousEnd);
            $usageThroughPrevious = $this->usageBetween($itemMovements, null, $previousEnd);
            $incomingThisPeriod = $this->incomingBetween($itemMovements, $periodStart->toDateString(), $periodEnd);
            $usageThisPeriod = $this->usageBetween($itemMovements, $periodStart->toDateString(), $periodEnd);

            if ($previousOpname) {
                $previousLine = $previousItems->get($line->item_id);
                $opening = $previousLine && $previousLine->actual_quantity !== null
                    ? (float) $previousLine->actual_quantity
                    : ($previousLine ? (float) $previousLine->system_quantity : $incomingThroughPrevious - $usageThroughPrevious);
                $opening += $incomingThisPeriod;
                $usage = $usageThisPeriod;
            } else {
                $opening = $this->incomingThrough($itemMovements, $periodEnd);
                $usage = $this->usageBetween($itemMovements, null, $periodEnd);
            }

            $updates[] = [
                'id' => $line->id,
                'stock_opname_id' => $line->stock_opname_id,
                'item_id' => $line->item_id,
                'opening_quantity' => $opening,
                'usage_quantity' => $usage,
                'system_quantity' => $opening - $usage,
                'actual_quantity' => $line->actual_quantity,
                'is_manual' => $line->is_manual,
                'calculated_at' => $calculatedAt,
                'created_at' => $line->created_at,
                'updated_at' => $calculatedAt,
            ];
        }

        foreach (array_chunk($updates, 500) as $chunk) {
            DB::table('stock_opname_items')->upsert(
                $chunk,
                ['id'],
                ['opening_quantity', 'usage_quantity', 'system_quantity', 'calculated_at', 'updated_at']
            );
        }
    }

    private function incomingThrough(Collection $movements, string $endDate): float
    {
        return $this->incomingBetween($movements, null, $endDate);
    }

    private function incomingBetween(Collection $movements, ?string $startDate, string $endDate): float
    {
        return (float) $movements
            ->filter(fn ($movement) => in_array($movement->movement_type, ['opening_balance', 'delivery_in', 'pembelian'], true)
                && $movement->direction === 'in'
                && $this->isInDateRange($movement->effective_date, $startDate, $endDate))
            ->sum(fn ($movement) => (float) $movement->quantity);
    }

    private function usageBetween(Collection $movements, ?string $startDate, string $endDate): float
    {
        return (float) $movements
            ->filter(fn ($movement) => in_array($movement->movement_type, ['invoice_usage', 'invoice_edit'], true)
                && $this->isInDateRange($movement->effective_date, $startDate, $endDate))
            ->sum(fn ($movement) => ($movement->direction === 'out' ? 1 : -1) * (float) $movement->quantity);
    }

    private function isInDateRange(string $date, ?string $startDate, string $endDate): bool
    {
        return $date <= $endDate && ($startDate === null || $date >= $startDate);
    }
}
