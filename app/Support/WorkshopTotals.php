<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Atölye toplamları, müşteri bazında. Giriş (work_orders) ve çıkış (work_order_deliveries)
 * birbirinden bağımsızdır; ramat = müşterinin girişleri − atölye çıkışları.
 * "Satış" türündeki çıkışlar (atölyenin kendi ürünü) bu toplamlara girmez.
 *
 * Değerler "binde bir" birimli tam sayılardır (bkz. Amount).
 *   ramat_has: ramat gramı × müşterinin ortalama giriş milyemi (giriş has / giriş gram)
 *   has_borcu: giriş has − çıkış has (müşterinin carisinde biriken has borcumuz)
 */
class WorkshopTotals
{
    /**
     * @param  array<int>|null  $accountIds  null = tüm müşteriler
     * @return array<int, array> account_id => toplamlar
     */
    public static function forAccounts(?array $accountIds = null, ?string $from = null, ?string $to = null): array
    {
        $until = $to ? Carbon::parse($to)->addDay()->toDateString() : null;

        $in = DB::table('work_orders')
            ->when($accountIds !== null, fn ($q) => $q->whereIn('account_id', $accountIds))
            ->when($from, fn ($q) => $q->where('received_at', '>=', $from))
            ->when($until, fn ($q) => $q->where('received_at', '<', $until))
            ->groupBy('account_id')
            ->selectRaw('account_id, COUNT(*) as adet, SUM(gross_in) as gram, SUM(has_in) as has')
            ->get()->keyBy('account_id');

        // Sadece atölyedeki üründen yapılan çıkışlar ramatı etkiler (satış çıkışları hariç)
        // Gram ve has satırlardan toplanır; adet = çıkış (başlık) sayısı
        $out = DB::table('work_order_deliveries as d')
            ->join('work_order_delivery_lines as l', 'l.work_order_delivery_id', '=', 'd.id')
            ->where('d.kind', 'atolye')
            ->when($accountIds !== null, fn ($q) => $q->whereIn('d.account_id', $accountIds))
            ->when($from, fn ($q) => $q->where('d.delivered_at', '>=', $from))
            ->when($until, fn ($q) => $q->where('d.delivered_at', '<', $until))
            ->groupBy('d.account_id')
            ->selectRaw('d.account_id as account_id, COUNT(DISTINCT d.id) as adet, SUM(l.gross_out) as gram, SUM(l.has_out) as has')
            ->get()->keyBy('account_id');

        $result = [];

        foreach ($in->keys()->merge($out->keys())->unique() as $accountId) {
            $result[$accountId] = self::build($in->get($accountId), $out->get($accountId));
        }

        return $result;
    }

    /**
     * Ayar bazında toplamlar (8, 14, 18 ayar...). Ayar ürün adından, yoksa milyemden bulunur (Workshop::ayarOf).
     * Farklı ayarların gramları birbirine eklenemeyeceği için ramat her ayar için ayrı izlenir.
     *
     * @return array<int, array> ayar => toplamlar (build() ile aynı anahtarlar), ayara göre sıralı
     */
    public static function byAyar(?int $accountId = null, ?string $from = null, ?string $to = null): array
    {
        $until = $to ? Carbon::parse($to)->addDay()->toDateString() : null;

        $in = DB::table('work_orders')
            ->when($accountId, fn ($q) => $q->where('account_id', $accountId))
            ->when($from, fn ($q) => $q->where('received_at', '>=', $from))
            ->when($until, fn ($q) => $q->where('received_at', '<', $until))
            ->groupBy('product', 'purity')
            ->selectRaw('product, purity, COUNT(*) as adet, SUM(gross_in) as gram, SUM(has_in) as has')
            ->get();

        $out = DB::table('work_order_deliveries as d')
            ->join('work_order_delivery_lines as l', 'l.work_order_delivery_id', '=', 'd.id')
            ->where('d.kind', 'atolye')
            ->when($accountId, fn ($q) => $q->where('d.account_id', $accountId))
            ->when($from, fn ($q) => $q->where('d.delivered_at', '>=', $from))
            ->when($until, fn ($q) => $q->where('d.delivered_at', '<', $until))
            ->groupBy('l.product', 'l.purity_out')
            ->selectRaw('l.product as product, l.purity_out as purity, COUNT(*) as adet, SUM(l.gross_out) as gram, SUM(l.has_out) as has')
            ->get();

        // Aynı ayara düşen grupları topla (milli birimde, kayan nokta yok)
        $collect = function ($rows) {
            $sums = [];

            foreach ($rows as $row) {
                $ayar = Workshop::ayarOf($row->product, $row->purity) ?? 0;
                $sums[$ayar] ??= ['adet' => 0, 'gram' => 0, 'has' => 0];
                $sums[$ayar]['adet'] += (int) $row->adet;
                $sums[$ayar]['gram'] += Amount::toMilli($row->gram);
                $sums[$ayar]['has'] += Amount::toMilli($row->has);
            }

            return $sums;
        };

        $inSums = $collect($in);
        $outSums = $collect($out);
        $result = [];

        foreach (array_unique([...array_keys($inSums), ...array_keys($outSums)]) as $ayar) {
            $result[$ayar] = self::fromMilli(
                $inSums[$ayar]['adet'] ?? 0, $inSums[$ayar]['gram'] ?? 0, $inSums[$ayar]['has'] ?? 0,
                $outSums[$ayar]['adet'] ?? 0, $outSums[$ayar]['gram'] ?? 0, $outSums[$ayar]['has'] ?? 0,
            );
        }

        ksort($result);

        return $result;
    }

    /**
     * Ramatta kalan gerçek has, müşteri bazında: atölyeye giren altının gerçek hası − çıkan ürünlerin gerçek hası.
     * "Gerçek" = ayarın milyemiyle (14 ayar → 0,585), işçilik hariç; işçilik farkı ramata karışmaz.
     *
     *   + atölye girişleri (gram × ayar milyemi)
     *   + müşteriden teslim alınan has altın (cari has hareketi, "Fiziksel has altın" işaretli)
     *   − müşteriye verilen has altın (aynı işaretle)
     *   − atölye çıkışları ve satış çıkışları (gram × ayar milyemi)
     *
     * Satış satırı ayarın milyeminden düşük milyemle çıktıysa (ör. 14 ayar 0,015) müşteriden sadece işçilik
     * alınmıştır, altın müşterinindir: bu satır ramattan düşülmez.
     *
     * @param  array<int>|null  $accountIds  null = tüm müşteriler
     * @return array<int, array{giris:int, has_alinan:int, has_verilen:int, cikis_atolye:int, cikis_satis:int, kalan:int}>
     */
    public static function realHas(?array $accountIds = null, ?string $from = null, ?string $to = null): array
    {
        $until = $to ? Carbon::parse($to)->addDay()->toDateString() : null;
        $result = [];
        $add = function (int $accountId, string $key, int $milli) use (&$result) {
            $result[$accountId] ??= ['giris' => 0, 'has_alinan' => 0, 'has_verilen' => 0, 'cikis_atolye' => 0, 'cikis_satis' => 0, 'kalan' => 0];
            $result[$accountId][$key] += $milli;
        };

        DB::table('work_orders')
            ->when($accountIds !== null, fn ($q) => $q->whereIn('account_id', $accountIds))
            ->when($from, fn ($q) => $q->where('received_at', '>=', $from))
            ->when($until, fn ($q) => $q->where('received_at', '<', $until))
            ->groupBy('account_id', 'product', 'purity')
            ->selectRaw('account_id, product, purity, SUM(gross_in) as gram')
            ->get()
            ->each(fn ($row) => $add($row->account_id, 'giris',
                Workshop::hasMilli(Amount::toMilli($row->gram), Workshop::realPurity($row->product, $row->purity))));

        DB::table('work_order_deliveries as d')
            ->join('work_order_delivery_lines as l', 'l.work_order_delivery_id', '=', 'd.id')
            ->when($accountIds !== null, fn ($q) => $q->whereIn('d.account_id', $accountIds))
            ->when($from, fn ($q) => $q->where('d.delivered_at', '>=', $from))
            ->when($until, fn ($q) => $q->where('d.delivered_at', '<', $until))
            ->groupBy('d.account_id', 'd.kind', 'l.product', 'l.purity_out')
            ->selectRaw('d.account_id as account_id, d.kind as kind, l.product as product, l.purity_out as purity, SUM(l.gross_out) as gram')
            ->get()
            ->each(function ($row) use ($add) {
                $real = Workshop::realPurity($row->product, $row->purity);
                $isSale = $row->kind === 'satis';

                // Satışta sadece işçilik alındıysa altın müşterinindir
                if ($isSale && Workshop::purityToInt($row->purity) < Workshop::purityToInt($real)) {
                    return;
                }

                $add($row->account_id, $isSale ? 'cikis_satis' : 'cikis_atolye', Workshop::hasMilli(Amount::toMilli($row->gram), $real));
            });

        // İşaretli has altın hareketleri: alacak yönü (-1) = müşteriden alındı, borç yönü (+1) = müşteriye verildi
        DB::table('transactions as t')
            ->join('currencies as c', 'c.id', '=', 't.currency_id')
            ->where('c.code', 'HAS')
            ->where('t.ramat', true)
            ->whereNotNull('t.account_id')
            ->when($accountIds !== null, fn ($q) => $q->whereIn('t.account_id', $accountIds))
            ->when($from, fn ($q) => $q->where('t.date', '>=', $from))
            ->when($until, fn ($q) => $q->where('t.date', '<', $until))
            ->groupBy('t.account_id', 't.account_direction')
            ->selectRaw('t.account_id as account_id, t.account_direction as direction, SUM(t.amount) as has')
            ->get()
            ->each(fn ($row) => $add($row->account_id, (int) $row->direction < 0 ? 'has_alinan' : 'has_verilen', Amount::toMilli($row->has)));

        foreach ($result as &$row) {
            $row['kalan'] = $row['giris'] + $row['has_alinan'] - $row['has_verilen'] - $row['cikis_atolye'] - $row['cikis_satis'];
        }

        return $result;
    }

    /** Tek müşterinin toplamları (hareketi yoksa sıfırlar). */
    public static function forAccount(int $accountId): array
    {
        return self::forAccounts([$accountId])[$accountId] ?? self::empty();
    }

    /** Hareketsiz müşteri için sıfır toplamlar. */
    public static function empty(): array
    {
        return self::build(null, null);
    }

    /** Birden fazla müşterinin toplamlarını birleştirir (toplam satırı için). */
    public static function sum(array $rows): array
    {
        $total = self::build(null, null);

        foreach ($rows as $row) {
            foreach (['giris_adet', 'giris_gram', 'giris_has', 'cikis_adet', 'cikis_gram', 'cikis_has', 'ramat_gram', 'ramat_has', 'has_borcu'] as $key) {
                $total[$key] += $row[$key];
            }
        }

        $total['oran'] = Workshop::fireRate($total['ramat_gram'], $total['giris_gram']);

        return $total;
    }

    private static function build(?object $in, ?object $out): array
    {
        return self::fromMilli(
            (int) ($in->adet ?? 0), Amount::toMilli($in->gram ?? 0), Amount::toMilli($in->has ?? 0),
            (int) ($out->adet ?? 0), Amount::toMilli($out->gram ?? 0), Amount::toMilli($out->has ?? 0),
        );
    }

    private static function fromMilli(int $inCount, int $inGram, int $inHas, int $outCount, int $outGram, int $outHas): array
    {
        $ramatGram = $inGram - $outGram;

        return [
            'giris_adet' => $inCount,
            'giris_gram' => $inGram,
            'giris_has' => $inHas,
            'cikis_adet' => $outCount,
            'cikis_gram' => $outGram,
            'cikis_has' => $outHas,
            'ramat_gram' => $ramatGram,
            // Ortalama giriş milyemiyle (küsurat atılır, has hesabındaki gibi)
            'ramat_has' => $inGram > 0 ? intdiv($ramatGram * $inHas, $inGram) : 0,
            'has_borcu' => $inHas - $outHas,
            'oran' => Workshop::fireRate($ramatGram, $inGram),
        ];
    }
}
