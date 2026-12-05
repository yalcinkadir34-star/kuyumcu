<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Support\Labor;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** İşçilik kazancı: tüm atölye giriş/çıkış ve satışlardan, müşteri müşteri (hesap: App\Support\Labor). */
class LaborController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'baslangic' => ['nullable', 'date'],
            'bitis' => ['nullable', 'date'],
            'cari' => ['nullable', 'integer'],
        ]);

        $rows = Labor::forAccounts($filters['baslangic'] ?? null, $filters['bitis'] ?? null);
        $accounts = Account::query()->whereIn('id', array_keys($rows))->get()->keyBy('id');

        $customers = collect($rows)
            ->filter(fn (array $row, int $id) => isset($accounts[$id]))
            ->map(fn (array $row, int $id) => $row + ['account' => $accounts[$id]])
            ->sortByDesc('net')
            ->values();

        return view('labor.index', [
            'customers' => $customers,
            'total' => Labor::sum($customers->all()),
            'selected' => isset($filters['cari']) ? $customers->firstWhere('account.id', (int) $filters['cari']) : null,
        ]);
    }
}
