<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    private $PAGE = 1;
    private $PAGE_SIZE = 10;

    public function __construct(private readonly TransactionService $transactionService)
    {
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $data = [
            "searchQuery" => $request->input("searchQuery"),
            "page" => $request->input("page", $this->PAGE),
            "limit" => $request->input("limit", $this->PAGE_SIZE),
            "first_name" => $request->query("first_name"),
            "last_name" => $request->query("last_name"),
            "telephone" => $request->query("telephone"),
            "transaction_date" => $request->query("transaction_date"),
        ];

        $cacheKey = buildCacheKeyFromQuery("transactions", $request->query());

        try {
            $transactions = $this->transactionService->list($data, $cacheKey, $this->PAGE_SIZE);

            return response()->json($transactions);
        } catch (\Throwable $error) {
            return response()->json([
                "success" => false,
                "data" => $error->getMessage(),
                "message" => "Internal server error",
            ]);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(TransactionRequest $request)
    {
        try {
            $createdTransaction = $this->transactionService->create($request->validated(), $request->user());

            return response()->json([
                "success" => true,
                "data" => new TransactionResource($createdTransaction),
                "message" => "Transaction processed successfully",
            ]);
        } catch (\Throwable $error) {
            return [
                "success" => false,
                "data" => $error->getMessage(),
                "message" => "Internal server error",
            ];
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Transaction $transaction, Request $request)
    {
        try {
            $transaction = $this->transactionService->show($transaction);

            return response()->json([
                "success" => true,
                "data" => new TransactionResource($transaction),
                "message" => "Transaction details retrieved successfully",
            ]);
        } catch (\Throwable $error) {
            return response()->json([
                "success" => false,
                "data" => $error->getMessage(),
                "message" => "Internal server error",
            ]);
        }
    }

    public function summary()
    {
        try {
            $summary = $this->transactionService->summary();

            return response()->json([
                "success" => true,
                "data" => $summary,
                "message" => "Transaction details retrieved successfully",
            ]);
        } catch (\Throwable $error) {
            return response()->json([
                "success" => false,
                "data" => $error->getMessage(),
                "message" => "Internal server error",
            ]);
        }
    }
}
