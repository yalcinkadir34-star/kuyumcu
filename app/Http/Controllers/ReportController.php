<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Currency;
use App\Models\Transaction;
use App\Models\WorkOrder;
use App\Models\WorkOrderDeliveryLine;
use App\Support\Amount;
use App\Support\Ledger;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Müşteri raporu (has hesabı): müşteriye verilebilecek, yazdırılabilir dönem dökümü.
 * Dönem: bir yıl (varsayılan bu yıl) veya özel tarih aralığı.
 * Ramat bilgisi atölyenin iç bilgisi olduğu için raporda yer almaz.
 */
class ReportController extends Controller
{
    public function customer(Request $request): View
    {
        return view('reports.customer', $this->customerData($request));
    }

    /**
     * Müşteri raporunu PDF olarak indirir (müşteriye WhatsApp/e-posta ile göndermek için).
     * Ekrandaki raporla aynı veri; "Yazdır" fiş yazıcısına doğrudan gittiği için ayrı bir dosya gerekir.
     */
    public function customerPdf(Request $request): Response
    {
        $data = $this->customerData($request);
        abort_unless($data['account'], 404);

        $period = $data['custom']
            ? $data['from']->format('d.m.Y').'-'.$data['to']->format('d.m.Y')
            : (string) $data['year'];
        $fileName = Str::slug($data['account']->name, '-', 'tr').'-hesap-raporu-'.$period.'.pdf';

        return Pdf::loadView('reports.customer-pdf', $data)
            ->setPaper('a4')
            // Yazı tipinin sadece kullanılan harfleri gömülür: dosya küçük kalır (WhatsApp ile göndermek için)
            ->setOption('isFontSubsettingEnabled', true)
            ->download($fileName);
    }

    private function customerData(Request $request): array
    {
        $filters = $request->validate([
            'cari' => ['nullable', 'integer', 'exists:accounts,id'],
            'yil' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'baslangic' => ['nullable', 'date'],
            'bitis' => ['nullable', 'date', 'after_or_equal:baslangic'],
        ]);

        $accounts = Account::query()->orderBy('name')->get(['id', 'code', 'name']);
        $years = $this->availableYears();
        $year = (int) ($filters['yil'] ?? now()->year);

        // Özel aralık verilmişse o, yoksa seçilen yılın tamamı
        $custom = ! empty($filters['baslangic']) || ! empty($filters['bitis']);
        $from = $custom ? ($filters['baslangic'] ?? '2000-01-01') : "{$year}-01-01";
        $to = $custom ? ($filters['bitis'] ?? now()->toDateString()) : "{$year}-12-31";

        $data = [
            'accounts' => $accounts,
            'years' => $years,
            'year' => $year,
            'custom' => $custom,
            'from' => Carbon::parse($from),
            'to' => Carbon::parse($to),
            'account' => null,
            'firma' => config('kuyumcu.firma'),
        ];

        if (empty($filters['cari'])) {
            return $data;
        }

        $account = Account::findOrFail($filters['cari']);
        $has = Currency::firstWhere('code', 'HAS');

        $ledger = Ledger::build(
            Transaction::query()->where('account_id', $account->id)->where('currency_id', $has->id),
            'account_direction',
            $from,
            $to,
        );

        $rows = $this->withWorkshopDetails($ledger['rows']);

        return [
            ...$data,
            'account' => $account,
            'has' => $has,
            'rows' => $rows,
            'opening' => $ledger['opening'][$has->id] ?? 0,
            'closing' => $ledger['closing'][$has->id] ?? ($ledger['opening'][$has->id] ?? 0),
            'totals' => $this->totals($rows),
            'months' => $custom ? null : $this->monthly($rows, $year),
        ];
    }

    /**
     * Hareket satırlarına atölye bilgisi ekler: giriş/çıkış gramı, milyem, fiş no.
     * Elle girilen cari hareketlerde gram ve milyem boş kalır.
     */
    private function withWorkshopDetails($rows)
    {
        $ids = $rows->pluck('id');
        $entries = WorkOrder::query()->whereIn('in_transaction_id', $ids)->get()->keyBy('in_transaction_id');
        $exits = WorkOrderDeliveryLine::query()->with('delivery')->whereIn('out_transaction_id', $ids)->get()->keyBy('out_transaction_id');

        return $rows->map(function (Transaction $row) use ($entries, $exits) {
            // Yön: -1 = müşteri bize has verdi (giriş), +1 = müşteriye has verildi (çıkış)
            $row->is_in = $row->account_direction < 0;
            $row->gram_milli = null;
            $row->purity = null;
            $row->label = $row->description ?: $row->type->label();

            if ($order = $entries->get($row->id)) {
                $row->gram_milli = Amount::toMilli($order->gross_in);
                $row->purity = $order->purity;
                $row->label = 'Atölye girişi · '.$order->product;
                $row->document_no = $order->number;
            } elseif ($line = $exits->get($row->id)) {
                $row->gram_milli = Amount::toMilli($line->gross_out);
                $row->purity = $line->purity_out;
                $row->label = ($line->delivery->isSale() ? 'Satış' : 'Teslim').($line->product ? ' · '.$line->product : '');
                $row->document_no = $line->delivery->number;
            }

            return $row;
        });
    }

    private function totals($rows): array
    {
        return [
            'in_gram' => $rows->where('is_in', true)->sum('gram_milli'),
            'in_has' => $rows->where('is_in', true)->sum(fn ($r) => abs($r->effect_milli)),
            'out_gram' => $rows->where('is_in', false)->sum('gram_milli'),
            'out_has' => $rows->where('is_in', false)->sum(fn ($r) => abs($r->effect_milli)),
            'count' => $rows->count(),
        ];
    }

    /** Yıllık raporda ay ay giriş/çıkış toplamları (1–12). */
    private function monthly($rows, int $year): array
    {
        $months = [];

        foreach (range(1, 12) as $m) {
            $monthRows = $rows->filter(fn ($r) => (int) $r->date->format('n') === $m);
            $months[$m] = [
                'name' => Carbon::create($year, $m, 1)->locale('tr')->translatedFormat('F'),
            ] + $this->totals($monthRows);
        }

        return $months;
    }

    /** Raporlanabilecek yıllar: ilk hareketten bu yıla. */
    private function availableYears(): array
    {
        $first = Transaction::query()->min('date');
        $start = $first ? (int) Carbon::parse($first)->format('Y') : now()->year;

        return range(now()->year, min($start, now()->year));
    }
}
