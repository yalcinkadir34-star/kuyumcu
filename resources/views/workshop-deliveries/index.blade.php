@extends('layouts.app')

@section('title', 'Atölye · Çıkışlar')

@section('content')
    @use('App\Support\Amount')
    @use('App\Support\Workshop')
    @php $gr = new \App\Models\Currency(['symbol' => 'gr', 'decimals' => 3]); @endphp

    {{-- Yeni çıkıştan sonra: müşteri fişi --}}
    @if (session('receipt_delivery_id') && ($justDelivered = \App\Models\WorkOrderDelivery::find(session('receipt_delivery_id'))))
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gold-200 bg-gold-50 px-5 py-4">
            <div class="text-sm text-gold-900">
                <span class="font-semibold">Müşteri fişi hazır.</span>
                {{ $justDelivered->number }} · {{ $justDelivered->account->name }} · {{ Amount::formatMilli($justDelivered->grossOutMilli(), $gr) }} ({{ $justDelivered->lines->count() }} satır)
            </div>
            <a href="{{ route('workshop-deliveries.receipt', $justDelivered) }}" data-print-receipt class="btn btn-gold">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6z"/></svg>
                Fişi Yazdır
            </a>
        </div>
    @endif

    @include('work-orders._header', ['active' => 'cikis'])

    @include('work-orders._filters', ['route' => 'workshop-deliveries.index', 'selected' => $selected ?? null, 'placeholder' => 'Çıkış no, ürün, müşteri…'])

    @isset($customers)
        @include('work-orders._customers', ['route' => 'workshop-deliveries.index', 'label' => 'çıkış'])
    @else
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tarih</th>
                        <th>Müşteri / Ürün</th>
                        <th class="text-right">Gram</th>
                        <th class="text-right">Milyem</th>
                        <th class="text-right">Has</th>
                        <th class="text-right" title="Bu çıkıştan hemen sonra müşterinin has bakiyesi, fişteki Son durum (B = borçlu, A = alacaklı)">Bakiye</th>
                        <th class="w-24"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($deliveries as $delivery)
                        <tr>
                            <td class="whitespace-nowrap">
                                <span class="font-mono text-xs font-medium text-stone-700">{{ $delivery->number }}</span>
                                @if ($delivery->isSale())
                                    <div><span class="badge bg-violet-50 text-violet-700 ring-violet-600/20" title="Atölyenin kendi ürünü, ramatı etkilemez">Satış</span></div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-stone-600">{{ $delivery->delivered_at->format('d.m.Y H:i:s') }}</td>
                            <td>
                                <div class="font-medium text-stone-900">{{ $delivery->account->name }}</div>
                                @if ($delivery->productsLabel() || $delivery->notes)
                                    <div class="max-w-64 truncate text-xs text-stone-500">{{ collect([$delivery->productsLabel(), $delivery->notes])->filter()->join(' · ') }}</div>
                                @endif
                            </td>
                            {{-- Birden fazla satırlı çıkışta her satır alt alta, altında toplam --}}
                            @php $multi = $delivery->lines->count() > 1; @endphp
                            <td class="text-right tabular-nums whitespace-nowrap">
                                @if ($multi)
                                    @foreach ($delivery->lines as $line)
                                        <div>{{ Amount::format($line->gross_out, $gr, false) }}</div>
                                    @endforeach
                                    <div class="mt-0.5 border-t border-stone-300 pt-0.5 font-medium">{{ Amount::formatMilli($delivery->grossOutMilli(), $gr, false) }}</div>
                                @else
                                    {{ Amount::formatMilli($delivery->grossOutMilli(), $gr, false) }}
                                @endif
                            </td>
                            <td class="text-right tabular-nums whitespace-nowrap text-stone-600">
                                @foreach ($delivery->lines as $line)
                                    <div>{{ Workshop::formatPurity($line->purity_out) }}</div>
                                @endforeach
                            </td>
                            <td class="text-right tabular-nums whitespace-nowrap text-gold-800">
                                @if ($multi)
                                    @foreach ($delivery->lines as $line)
                                        <div>{{ Amount::format($line->has_out, $gr, false) }}</div>
                                    @endforeach
                                    <div class="mt-0.5 border-t border-gold-300 pt-0.5 font-medium">{{ Amount::formatMilli($delivery->hasOutMilli(), $gr, false) }}</div>
                                @else
                                    <span class="font-medium">{{ Amount::formatMilli($delivery->hasOutMilli(), $gr, false) }}</span>
                                @endif
                            </td>
                            {{-- Çok satırlı çıkışta toplam satırının hizasında --}}
                            <td class="text-right align-bottom">
                                <x-cari-bakiye :milli="$balancesAfter[$delivery->lines->max('out_transaction_id')] ?? 0" :currency="$gr" />
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <a href="{{ route('workshop-deliveries.edit', $delivery) }}"
                                   class="inline-flex items-center gap-1 rounded px-1.5 py-1 text-xs font-medium text-stone-500 hover:bg-gold-50 hover:text-gold-800" title="Çıkışı düzelt">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9M16.5 3.5a2.12 2.12 0 013 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>
                                    Düzelt
                                </a>
                                <a href="{{ route('workshop-deliveries.receipt', $delivery) }}" data-print-receipt
                                   class="inline-flex items-center gap-1 rounded px-1.5 py-1 text-xs font-medium text-stone-500 hover:bg-gold-50 hover:text-gold-800" title="Müşteri fişini yazdır">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6z"/></svg>
                                    Fiş
                                </a>
                                @if (auth()->user()->isAdmin())
                                    <form method="POST" action="{{ route('workshop-deliveries.destroy', $delivery) }}" class="inline"
                                          data-confirm="{{ $delivery->number }} çıkışı silinsin mi? Cari kaydı da geri alınacak.">
                                        @csrf
                                        @method('DELETE')
                                        <button class="rounded p-1 text-stone-400 hover:bg-red-50 hover:text-red-600" title="Çıkışı sil" aria-label="Çıkışı sil">
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/></svg>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-stone-500">
                                @if (request()->hasAny(['q', 'cari', 'baslangic', 'bitis']))
                                    Kayıt bulunamadı.
                                @else
                                    Henüz çıkış yok. <a href="{{ route('workshop-deliveries.create') }}" class="font-medium text-gold-700 hover:underline">Atölyeden çıkış yapın</a>.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $deliveries->links() }}</div>
    @endisset
@endsection
