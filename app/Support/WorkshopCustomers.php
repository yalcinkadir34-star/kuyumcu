<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Atölye girişler/çıkışlar sayfasındaki müşteri listesi: işlemler karışık görünmesin diye
 * önce sadece isimler listelenir, isme tıklayınca o müşterinin işlemleri açılır.
 */
class WorkshopCustomers
{
    /**
     * @param  string  $table  'work_orders' (girişler) veya 'work_order_deliveries' (çıkışlar)
     * @param  string  $dateColumn  'received_at' veya 'delivered_at'
     * @return Collection<int, object{id:int, name:string, adet:int, son:Carbon}> isme göre sıralı
     */
    public static function list(string $table, string $dateColumn, ?string $from = null, ?string $to = null): Collection
    {
        return DB::table("{$table} as r")
            ->join('accounts as a', 'a.id', '=', 'r.account_id')
            ->when($from, fn ($q) => $q->where("r.{$dateColumn}", '>=', $from))
            ->when($to, fn ($q) => $q->where("r.{$dateColumn}", '<', Carbon::parse($to)->addDay()->toDateString()))
            ->groupBy('a.id', 'a.name')
            ->orderBy('a.name')
            ->selectRaw("a.id as id, a.name as name, COUNT(*) as adet, MAX(r.{$dateColumn}) as son")
            ->get()
            ->map(function (object $row) {
                $row->adet = (int) $row->adet;
                $row->son = Carbon::parse($row->son);

                return $row;
            });
    }
}
