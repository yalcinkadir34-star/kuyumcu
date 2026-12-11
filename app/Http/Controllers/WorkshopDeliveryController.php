<?php

namespace App\Http\Controllers;

use App\Http\Requests\WorkshopDeliveryRequest;
use App\Models\Account;
use App\Models\Currency;
use App\Models\WorkOrderDelivery;
use App\Models\WorkOrderDeliveryLine;
use App\Support\Amount;
use App\Support\Balances;
use App\Support\Workshop;
use App\Support\WorkshopCustomers;
use App\Support\WorkshopTotals;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Atölyeden müşteriye çıkışlar. Bir giriş fişine bağlı değildir:
 * müşteri seçilir, gram ve çıkış milyemi girilir.
 */
class WorkshopDeliveryController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'cari' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
            'baslangic' => ['nullable', 'date'],
            'bitis' => ['nullable', 'date'],
        ]);

        // Müşteri seçilmediyse (ve arama yoksa) sadece isimler listelenir; isme tıklayınca işlemleri açılır
        if (empty($filters['cari']) && empty($filters['q'])) {
            return view('workshop-deliveries.index', [
                'customers' => WorkshopCustomers::list('work_order_deliveries', 'delivered_at', $filters['baslangic'] ?? null, $filters['bitis'] ?? null),
                'summary' => WorkOrderController::summary(),
            ]);
        }

        $deliveries = WorkOrderDelivery::query()
            ->with(['account', 'lines'])
            ->when($filters['cari'] ?? null, fn ($q, $id) => $q->where('account_id', $id))
            ->when($filters['baslangic'] ?? null, fn ($q, $d) => $q->where('delivered_at', '>=', $d))
            ->when($filters['bitis'] ?? null, fn ($q, $d) => $q->where('delivered_at', '<', Carbon::parse($d)->addDay()->toDateString()))
            ->when($filters['q'] ?? null, function ($q, $term) {
                $q->where(fn ($q) => $q->where('number', 'like', "%{$term}%")
                    ->orWhereHas('lines', fn ($l) => $l->where('product', 'like', "%{$term}%"))
                    ->orWhereHas('account', fn ($a) => $a->where('name', 'like', "%{$term}%")));
            })
            ->orderByDesc('delivered_at')
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        return view('workshop-deliveries.index', [
            'deliveries' => $deliveries,
            // Her çıkıştan (son satırından) hemen sonra müşterinin has bakiyesi (fişteki "Son durum" ile aynı)
            'balancesAfter' => Balances::hasAfterTransactions(
                $deliveries->map(fn (WorkOrderDelivery $d) => $d->lines->max('out_transaction_id'))->all(),
            ),
            'selected' => ($filters['cari'] ?? null) ? Account::find($filters['cari']) : null,
            'summary' => WorkOrderController::summary(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('workshop-deliveries.create', $this->formData($request->integer('cari') ?: null));
    }

    /** Çıkışı düzeltme (ör. yanlışlıkla Enter'a basılıp eksik kaydedilen çıkış): aynı form, satırları dolu. */
    public function edit(WorkOrderDelivery $delivery): View
    {
        $delivery->load('lines');

        return view('workshop-deliveries.create', $this->formData($delivery->account_id, $delivery));
    }

    public function update(WorkshopDeliveryRequest $request, WorkOrderDelivery $delivery): RedirectResponse
    {
        $delivery->fill($request->deliveryData());
        $delivery->saveWithLines($request->linesData(), $request->user()->id);

        $gr = new Currency(['symbol' => 'gr', 'decimals' => 3]);

        return redirect()->route('workshop-deliveries.index', ['cari' => $delivery->account_id])
            ->with('success', "{$delivery->number} çıkışı düzeltildi: toplam ".Amount::formatMilli($delivery->grossOutMilli(), $gr)
                .', '.Amount::formatMilli($delivery->hasOutMilli(), $gr).' has. Cari kaydı yeniden hesaplandı.')
            ->with('receipt_delivery_id', $delivery->id)
            ->with('bakiye_cari', $delivery->account_id);
    }

    private function formData(?int $selected, ?WorkOrderDelivery $delivery = null): array
    {
        $totals = WorkshopTotals::forAccounts();

        // Carisi kayıtlı tüm aktif müşteriler: atölyede ürünü olmayana da (satış) çıkış yapılabilir
        $accounts = Account::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        $gr = new Currency(['symbol' => 'gr', 'decimals' => 3]);

        // Formda müşteri seçilince gösterilecek bilgiler: atölyede kalan gram ve son çıkış milyemi
        $lastPurities = WorkOrderDeliveryLine::query()
            ->join('work_order_deliveries as d', 'd.id', '=', 'work_order_delivery_lines.work_order_delivery_id')
            ->whereIn('work_order_delivery_lines.id', WorkOrderDeliveryLine::query()
                ->join('work_order_deliveries as d2', 'd2.id', '=', 'work_order_delivery_lines.work_order_delivery_id')
                ->selectRaw('MAX(work_order_delivery_lines.id)')
                ->groupBy('d2.account_id'))
            ->pluck('work_order_delivery_lines.purity_out', 'd.account_id');

        $info = $accounts->mapWithKeys(function (Account $a) use ($totals, $gr, $lastPurities) {
            $ramat = max($totals[$a->id]['ramat_gram'] ?? 0, 0);

            return [$a->id => [
                'kalan' => Amount::formatMilli($ramat, $gr),
                'kalanSayi' => Amount::fromMilli($ramat),
                'sonMilyem' => isset($lastPurities[$a->id]) ? Workshop::formatPurity($lastPurities[$a->id]) : null,
            ]];
        });

        return [
            'accounts' => $accounts,
            'info' => $info,
            // Müşteri seçilince altında güncel bakiyesi görünür
            'balanceTexts' => Balances::textsForAccounts($accounts->pluck('id')->all()),
            'hasBalances' => Balances::hasForAccounts($accounts->pluck('id')->all()),
            'selected' => $selected,
            'delivery' => $delivery,
        ];
    }

    public function store(WorkshopDeliveryRequest $request): RedirectResponse
    {
        $delivery = new WorkOrderDelivery($request->deliveryData());
        $delivery->saveWithLines($request->linesData(), $request->user()->id);

        $gr = new Currency(['symbol' => 'gr', 'decimals' => 3]);
        $kalan = WorkshopTotals::forAccount($delivery->account_id)['ramat_gram'];
        $count = $delivery->lines->count();

        $message = "{$delivery->number} çıkışı kaydedildi ({$count} satır): toplam "
            .Amount::formatMilli($delivery->grossOutMilli(), $gr).', '
            .Amount::formatMilli($delivery->hasOutMilli(), $gr).' has müşterinin carisine borç yazıldı.'
            .($delivery->isSale() ? ' (Satış: ramatı etkilemez.)' : ' Müşterinin atölyede kalanı: '.Amount::formatMilli($kalan, $gr).'.');

        // Kayıttan sonra müşterinin çıkışları açılır
        return redirect()->route('workshop-deliveries.index', ['cari' => $delivery->account_id])
            ->with('success', $message)
            ->with('receipt_delivery_id', $delivery->id)
            ->with('ses', 'cikis')
            ->with('bakiye_cari', $delivery->account_id);
    }

    public function destroy(Request $request, WorkOrderDelivery $delivery): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $delivery->delete();

        return redirect()->route('workshop-deliveries.index', ['cari' => $delivery->account_id])
            ->with('success', "{$delivery->number} çıkışı silindi, cari kaydı geri alındı.");
    }

    /**
     * Müşteriye verilen bilgi fişi (80 mm fiş yazıcısı için). Ekranda iki nüsha görünür;
     * ?nusha=musteri|atolye tek nüsha verir (yazdırırken her nüsha ayrı iş → yazıcı arada keser).
     */
    public function receipt(Request $request, WorkOrderDelivery $delivery): View
    {
        $allCopies = ['musteri' => 'Müşteri Nüshası', 'atolye' => 'Atölye Nüshası'];
        $copy = $request->query('nusha');
        $copies = isset($allCopies[$copy]) ? [$allCopies[$copy]] : array_values($allCopies);

        $delivery->load(['account', 'lines']);

        // Müşterinin bu çıkıştan (son satırından) hemen sonraki bakiyesi; fiş sonradan yazdırılsa da değişmez
        $lastTransactionId = $delivery->lines->max('out_transaction_id');
        $balances = $lastTransactionId
            ? Balances::forAccountUntil($delivery->account_id, $delivery->delivered_at->format('Y-m-d H:i:s'), $lastTransactionId)
            : $delivery->account->balances();

        return view('workshop-deliveries.receipt', [
            'delivery' => $delivery,
            'balances' => $balances,
            'currencies' => Currency::query()->orderBy('sort')->get()->keyBy('id'),
            'firma' => config('kuyumcu.firma'),
            'copies' => $copies,
        ]);
    }
}
