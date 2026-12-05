@extends('layouts.app')

@section('title', 'Atölye · Girişler')

@section('content')
    @use('App\Support\Amount')
    @use('App\Support\Workshop')
    @php $gr = new \App\Models\Currency(['symbol' => 'gr', 'decimals' => 3]); @endphp

    @include('work-orders._header', ['active' => 'giris'])

    @include('work-orders._filters', ['route' => 'work-orders.index', 'selected' => $selected ?? null, 'placeholder' => 'Fiş no, ürün, müşteri…'])

    @isset($customers)
        @include('work-orders._customers', ['route' => 'work-orders.index', 'label' => 'giriş'])
    @else
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Fiş</th>
                        <th>Tarih</th>
                        <th>Müşteri / Ürün</th>
                        <th class="text-right">Gram</th>
                        <th class="text-right">Milyem</th>
                        <th class="text-right">Has</th>
                        <th class="text-right" title="Bu girişten hemen sonra müşterinin has bakiyesi (B = borçlu, A = alacaklı)">Bakiye</th>
                        @if (auth()->user()->isAdmin())
                            <th class="w-12"></th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr class="cursor-pointer" onclick="window.location='{{ route('work-orders.show', $order) }}'">
                            <td>
                                <a href="{{ route('work-orders.show', $order) }}" class="font-mono text-xs font-medium text-stone-700 hover:text-gold-700">{{ $order->number }}</a>
                            </td>
                            <td class="whitespace-nowrap text-stone-600">{{ $order->received_at->format('d.m.Y H:i:s') }}</td>
                            <td>
                                <div class="font-medium text-stone-900">{{ $order->account->name }}</div>
                                <div class="max-w-64 truncate text-xs text-stone-500">{{ $order->product }}</div>
                            </td>
                            <td class="text-right tabular-nums whitespace-nowrap">{{ Amount::format($order->gross_in, $gr, false) }}</td>
                            <td class="text-right tabular-nums text-stone-600">{{ Workshop::formatPurity($order->purity) }}</td>
                            <td class="text-right font-medium tabular-nums whitespace-nowrap text-gold-800">{{ Amount::format($order->has_in, $gr, false) }}</td>
                            <td class="text-right"><x-cari-bakiye :milli="$balancesAfter[$order->in_transaction_id] ?? 0" :currency="$gr" /></td>
                            @if (auth()->user()->isAdmin())
                                <td class="text-right whitespace-nowrap" onclick="event.stopPropagation()">
                                    <form method="POST" action="{{ route('work-orders.destroy', $order) }}" class="inline"
                                          data-confirm="{{ $order->number }} giriş fişi silinsin mi? Carideki giriş kaydı da silinecek.">
                                        @csrf
                                        @method('DELETE')
                                        <button class="rounded p-1 text-stone-400 hover:bg-red-50 hover:text-red-600" title="Girişi sil" aria-label="Girişi sil">
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/></svg>
                                        </button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->isAdmin() ? 8 : 7 }}" class="py-12 text-center text-stone-500">
                                @if (request()->hasAny(['q', 'cari', 'baslangic', 'bitis']))
                                    Kayıt bulunamadı.
                                @else
                                    Henüz atölye girişi yok. <a href="{{ route('work-orders.create') }}" class="font-medium text-gold-700 hover:underline">Yeni giriş yapın</a>.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $orders->links() }}</div>
    @endisset
@endsection
