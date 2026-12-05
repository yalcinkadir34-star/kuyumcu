<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * İşçilik kazancı (has), müşteri ve ayar bazında. Milyem = ayarın milyemi + işçilik (14 ayar: 0,585 + 0,040 = 0,625).
 *
 * Bazı müşterilerin ürünü ayarın üstünde bir milyemle girilir (ör. 14 ayar 0,595): aradaki 0,010 müşteriye
 * yazılan, atölyenin verdiği işçiliktir. Kullanıcının hesabı (MUSTAFA örneği, 05.12.2026):
 *
 *   Alınan işçilik  = çıkan gram × (çıkış milyemi − giriş milyemi)       0,595 ile girip 0,625 ile çıkan → 0,030
 *   Verilen işçilik = (giren gram − çıkan gram) × girişte verilen işçilik  ramatta kalan 383,28 gr × 0,010 = 3,832
 *   Net             = alınan − verilen
 *
 * Giriş işçiliği: müşterinin o ayarda en çok gramla kullandığı giriş işçiliği (iadeler oranı bozmasın diye ortalama değil).
 * Net = toplam çıkış fazlası − toplam giriş fazlası (ayarın gerçek milyemine göre); iade girişi ile çıkışı birbirini sıfırlar.
 * Satışta milyem ayarın altındaysa (ör. 14 ayar 0,015) altın müşterinindir, milyemin tamamı işçiliktir.
 * Değerler "binde bir" birimli tam sayılardır (bkz. Amount). Ayar: Workshop::ayarOf (bulunamazsa 0).
 */
class Labor
{
    /** @return array<int, array> account_id => toplamlar + 'ayarlar' => [ayar => toplamlar] */
    public static function forAccounts(?string $from = null, ?string $to = null): array
    {
        $until = $to ? Carbon::parse($to)->addDay()->toDateString() : null;

        // 1) Ham toplamlar, müşteri × ayar: işçilikler ayarın gerçek milyemine göre
        $raw = [];
        // giris_isciligi: giriş işçiliği milyemi (on binde bir; 0,595 − 0,585 → 100) => o işçilikle giren gram
        $bucket = fn () => ['giris_gram' => 0, 'giris_fazla' => 0, 'giris_isciligi' => [], 'atolye_gram' => 0, 'satis_gram' => 0, 'cikis_fazla' => 0];

        DB::table('work_orders')
            ->when($from, fn ($q) => $q->where('received_at', '>=', $from))
            ->when($until, fn ($q) => $q->where('received_at', '<', $until))
            ->groupBy('account_id', 'product', 'purity')
            ->selectRaw('account_id, product, purity, SUM(gross_in) as gram')
            ->get()
            ->each(function ($row) use (&$raw, $bucket) {
                $gram = Amount::toMilli($row->gram);
                $ayar = Workshop::ayarOf($row->product, $row->purity) ?? 0;
                $real = Workshop::realPurity($row->product, $row->purity);

                $raw[$row->account_id][$ayar] ??= $bucket();
                $raw[$row->account_id][$ayar]['giris_gram'] += $gram;
                // Girişte ayarın üstünde müşteriye yazılan has (0,595 − 0,585)
                $raw[$row->account_id][$ayar]['giris_fazla'] += Workshop::hasMilli($gram, $row->purity) - Workshop::hasMilli($gram, $real);

                $laborMilyem = Workshop::purityToInt($row->purity) - Workshop::purityToInt($real);
                $raw[$row->account_id][$ayar]['giris_isciligi'][$laborMilyem] = ($raw[$row->account_id][$ayar]['giris_isciligi'][$laborMilyem] ?? 0) + $gram;
            });

        DB::table('work_order_deliveries as d')
            ->join('work_order_delivery_lines as l', 'l.work_order_delivery_id', '=', 'd.id')
            ->when($from, fn ($q) => $q->where('d.delivered_at', '>=', $from))
            ->when($until, fn ($q) => $q->where('d.delivered_at', '<', $until))
            ->groupBy('d.account_id', 'd.kind', 'l.product', 'l.purity_out')
            ->selectRaw('d.account_id as account_id, d.kind as kind, l.product as product, l.purity_out as purity, SUM(l.gross_out) as gram')
            ->get()
            ->each(function ($row) use (&$raw, $bucket) {
                $gram = Amount::toMilli($row->gram);
                $ayar = Workshop::ayarOf($row->product, $row->purity) ?? 0;
                $real = Workshop::realPurity($row->product, $row->purity);
                $isSale = $row->kind === 'satis';
                $customersGold = $isSale && Workshop::purityToInt($row->purity) < Workshop::purityToInt($real);

                $raw[$row->account_id][$ayar] ??= $bucket();
                $raw[$row->account_id][$ayar][$isSale ? 'satis_gram' : 'atolye_gram'] += $gram;
                $raw[$row->account_id][$ayar]['cikis_fazla'] += $customersGold
                    ? Workshop::hasMilli($gram, $row->purity)
                    : Workshop::hasMilli($gram, $row->purity) - Workshop::hasMilli($gram, $real);
            });

        // 2) Girişte verilen işçiliğin çıkan gramlara düşen payı çıkışta geri alınmıştır:
        //    alınan işçilikten de verilen işçilikten de düşülür. Verilen sadece ramatta kalan gramlara kalır.
        $result = [];

        foreach ($raw as $accountId => $ayarlar) {
            ksort($ayarlar);
            $result[$accountId] = self::empty() + ['ayarlar' => []];

            foreach ($ayarlar as $ayar => $r) {
                // Normal giriş işçiliği: o ayarda en çok gramla kullanılan giriş işçiliği (MUSTAFA 14 ayar: 0,595 → 0,010).
                // İade gibi tek tük farklı girişler (ör. işçiliği beğenilmeyip 0,625 ile girip geri çıkan A00293) oranı bozmaz
                arsort($r['giris_isciligi']);
                $normalLabor = max(0, (int) array_key_first($r['giris_isciligi']));

                // Verilen = ramatta kalan gram × normal giriş işçiliği (küsurat atılır). Net = toplam çıkış fazlası −
                // toplam giriş fazlası; değişmez, alınan = net + verilen
                $ramatGram = max(0, $r['giris_gram'] - $r['atolye_gram']);
                $given = intdiv($ramatGram * $normalLabor, Workshop::PURITY_SCALE);
                $net = $r['cikis_fazla'] - $r['giris_fazla'];

                $row = [
                    'giris_gram' => $r['giris_gram'],
                    'giris_iscilik' => $given,
                    'cikis_gram' => $r['atolye_gram'] + $r['satis_gram'],
                    'cikis_iscilik' => $net + $given,
                    'net' => $net,
                    // Normal giriş işçiliği milyemi (on binde bir; 0,010 → 100)
                    'giris_milyem' => $normalLabor,
                ];

                $result[$accountId]['ayarlar'][$ayar] = $row;

                foreach (array_keys(self::empty()) as $key) {
                    $result[$accountId][$key] += $row[$key];
                }
            }
        }

        return $result;
    }

    public static function empty(): array
    {
        return ['giris_gram' => 0, 'giris_iscilik' => 0, 'cikis_gram' => 0, 'cikis_iscilik' => 0, 'net' => 0];
    }

    /** Müşteri satırlarının toplamı. */
    public static function sum(array $rows): array
    {
        $total = self::empty();

        foreach ($rows as $row) {
            foreach (array_keys($total) as $key) {
                $total[$key] += $row[$key];
            }
        }

        return $total;
    }
}
