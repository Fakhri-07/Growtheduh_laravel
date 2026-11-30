<?php

namespace App\Http\Controllers\Patient;

use App\Enums\Payments\TransactionStatus;
use App\Enums\Payments\TransactionType;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** The signed-in patient's own transactions, with filters and pagination. */
class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'jenis' => ['nullable', Rule::enum(TransactionType::class)],
            'status' => ['nullable', Rule::enum(TransactionStatus::class)],
        ]);

        return view('dashboard.transactions', [
            'transactions' => $request->user()->transactions()
                ->when($filters['jenis'] ?? null, fn ($q, $t) => $q->where('type', $t))
                ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
                ->latest()->latest('id')->paginate(10, ['*'], 'halaman')->withQueryString(),
            'filters' => $filters,
        ]);
    }
}
