<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * İşçilik kazancı (has), müşteri ve ayar bazında. Milyem = ayarın milyemi + işçilik (14 ayar: 0,585 + 0,040 = 0,625).
 *
 *   Alınan işçilik  (çıkış): gram × (çıkış milyemi − ayar milyemi)
 *   Verilen işçilik (giriş): gram × (giriş milyemi − ayar milyemi): girişte ayarın üstünde yazılan milyem (ör. 0,595)
 *                            müşteriye has olarak yazılır, atölyenin verdiği işçiliktir
 *   Net = alınan − verilen
 *
 * Satışta milyem ayarın altındaysa (ör. 14 ayar 0,015) altın müşterinindir, milyemin tamamı işçiliktir.
 * Değerler "binde bir" birimli tam sayılardır (bkz. Amount). Ayar: Workshop::ayarOf (bulunamazsa 0).
 */
class Labor
{
    /** @return array<int, array> account_id => toplamlar + 'ayarlar' => [ayar => toplamlar] */
    public static function forAccounts(?string $from = null, ?string $to = null): array
    {
        $until = $to ? Carbon::parse($to)->addDay()->toDateString() : null;
        $result = [];

        $addTo = function (array $bucket, string $kind, int $gram, int $labor): array {
            $bucket["{$kind}_gram"] += $gram;
            $bucket["{$kind}_iscilik"] += $labor;
            $bucket['net'] = $bucket['cikis_iscilik'] - $bucket['giris_iscilik'];

            return $bucket;
        };

        // Müşteri toplamına ve müşterinin o ayarına ekler
        $add = function (int $accountId, int $ayar, string $kind, int $gram, int $labor) use (&$result, $addTo) {
            $result[$accountId] ??= self::empty() + ['ayarlar' => []];
            $result[$accountId]['ayarlar'][$ayar] ??= self::empty();

            $result[$accountId] = $addTo($result[$accountId], $kind, $gram, $labor);
            $result[$accountId]['ayarlar'][$ayar] = $addTo($result[$accountId]['ayarlar'][$ayar], $kind, $gram, $labor);
        };

        DB::table('work_orders')
            ->when($from, fn ($q) => $q->where('received_at', '>=', $from))
            ->when($until, fn ($q) => $q->where('received_at', '<', $until))
            ->groupBy('account_id', 'product', 'purity')
            ->selectRaw('account_id, product, purity, SUM(gross_in) as gram')
            ->get()
            ->each(function ($row) use ($add) {
                $gram = Amount::toMilli($row->gram);
                $ayar = Workshop::ayarOf($row->product, $row->purity) ?? 0;
                $real = Workshop::realPurity($row->product, $row->purity);
                $add($row->account_id, $ayar, 'giris', $gram, Workshop::hasMilli($gram, $row->purity) - Workshop::hasMilli($gram, $real));
            });

        DB::table('work_order_deliveries as d')
            ->join('work_order_delivery_lines as l', 'l.work_order_delivery_id', '=', 'd.id')
            ->when($from, fn ($q) => $q->where('d.delivered_at', '>=', $from))
            ->when($until, fn ($q) => $q->where('d.delivered_at', '<', $until))
            ->groupBy('d.account_id', 'd.kind', 'l.product', 'l.purity_out')
            ->selectRaw('d.account_id as account_id, d.kind as kind, l.product as product, l.purity_out as purity, SUM(l.gross_out) as gram')
            ->get()
            ->each(function ($row) use ($add) {
                $gram = Amount::toMilli($row->gram);
                $ayar = Workshop::ayarOf($row->product, $row->purity) ?? 0;
                $real = Workshop::realPurity($row->product, $row->purity);
                $customersGold = $row->kind === 'satis' && Workshop::purityToInt($row->purity) < Workshop::purityToInt($real);

                $labor = $customersGold
                    ? Workshop::hasMilli($gram, $row->purity)
                    : Workshop::hasMilli($gram, $row->purity) - Workshop::hasMilli($gram, $real);

                $add($row->account_id, $ayar, 'cikis', $gram, $labor);
            });

        foreach ($result as $accountId => $row) {
            ksort($result[$accountId]['ayarlar']);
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
