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
 * Giriş milyemi: müşterinin o ayardaki girişlerinin ortalaması. Girişi olmayan ayarda (ve satışta) ayarın kendi milyemi.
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
        $bucket = fn () => ['giris_gram' => 0, 'giris_fazla' => 0, 'atolye_gram' => 0, 'satis_gram' => 0, 'cikis_fazla' => 0];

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
                // Verilen = ramatta kalan gram × ortalama giriş işçiliği (küsurat atılır); kalanı çıkışta geri alınmış pay
                $ramatGram = max(0, $r['giris_gram'] - $r['atolye_gram']);
                $given = $r['giris_gram'] > 0 ? intdiv($ramatGram * $r['giris_fazla'], $r['giris_gram']) : 0;
                $share = $r['giris_fazla'] - $given;

                $row = [
                    'giris_gram' => $r['giris_gram'],
                    'giris_iscilik' => $given,
                    'cikis_gram' => $r['atolye_gram'] + $r['satis_gram'],
                    'cikis_iscilik' => $r['cikis_fazla'] - $share,
                    // Ortalama giriş işçiliği milyemi (on binde bir; 0,010 → 100)
                    'giris_milyem' => $r['giris_gram'] > 0 ? intdiv($r['giris_fazla'] * Workshop::PURITY_SCALE, $r['giris_gram']) : 0,
                ];
                $row['net'] = $row['cikis_iscilik'] - $row['giris_iscilik'];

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
