<?php

namespace App\Services;

use App\Http\Resources\TransactionResource;
use App\Mail\TransactionMade;
use App\Models\Inventory;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class TransactionService
{
    public function list(array $filters, string $cacheKey, int $defaultPageSize = 10): array
    {
        return Cache::tags(['transactions'])->remember($cacheKey, 60, function () use ($filters, $defaultPageSize) {
            $limit = $filters['limit'] ?? $defaultPageSize;
            $applyFilters = fn (Builder $query): Builder => $this->applyFilters($query, $filters);

            $query = ! empty($filters['searchQuery'])
                ? Transaction::search($filters['searchQuery'])->query($applyFilters)
                : $applyFilters(Transaction::query());

            $paginated = $query->latest()->paginate($limit);

            return [
                'success' => true,
                'data' => TransactionResource::collection($paginated),
                'meta' => [
                    'pagination' => [
                        'total_pages' => $paginated->lastPage(),
                        'current_page' => $paginated->currentPage(),
                        'limit' => $paginated->perPage(),
                    ],
                ],
                'message' => 'Transactions retrieved successfully',
            ];
        });
    }

    public function create(array $validated, mixed $user): Transaction
    {
        $createdTransaction = DB::transaction(function () use ($validated, $user) {
            $syncData = [];

            foreach (collect($validated['items'])->all() as $transactedItem) {
                $item = Inventory::where('id', $transactedItem['inventory_id'])->first();

                if (! $item) {
                    throw new \Exception('Item does not exist');
                }

                $shelf = $item->shelves()->first();
                $stockQuantity = $shelf->pivot->stock_quantity;

                if ($stockQuantity < $transactedItem['quantity']) {
                    throw new \Exception('Quantity is greater than the available stock');
                }

                $syncData[$item->id] = ['quantity' => $transactedItem['quantity']];
                $item->shelves()->sync([$shelf->id => ['stock_quantity' => $stockQuantity - $transactedItem['quantity']]]);
            }

            $transaction = Transaction::create(collect($validated)->all());
            $transaction->inventories()->sync($syncData);

            Mail::to([$user])->send(new TransactionMade($transaction));

            Cache::tags(['transactions'])->flush();

            return $transaction;
        });

        return $createdTransaction->load(['inventories', 'warehouse', 'employee']);
    }

    public function show(Transaction $transaction): Transaction
    {
        return $transaction->load(['inventories', 'warehouse.bays.shelves', 'employee']);
    }

    public function summary(): array
    {
        $cacheKey = buildCacheKeyFromQuery('transactions_summary', []);

        return Cache::tags(['transactions'])->remember($cacheKey, 60, function () {
            return [
                'total_count' => Transaction::query()->count(),
            ];
        });
    }

    private function applyFilters(Builder $query, array $filters): Builder
    {
        return $query
            ->with(['inventories', 'employee', 'warehouse'])
            ->when($filters['transaction_date'] ?? null, function ($q, $v) {
                return $q->whereBetween('transaction_date', [$v, now()]);
            });
    }
}
