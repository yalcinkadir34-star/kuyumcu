{{--
    Atölye girişler/çıkışlar üst çubuğu. Müşteri seçiliyse: "← Tüm müşteriler" ve müşteri adı.
    $route: 'work-orders.index' | 'workshop-deliveries.index' · $selected: ?Account · $placeholder: arama ipucu
--}}
<div class="mt-4 mb-4 flex flex-wrap items-center justify-between gap-3">
    <div class="flex min-w-0 items-center gap-3">
        @if ($selected ?? null)
            <a href="{{ route($route, request()->only(['baslangic', 'bitis'])) }}" class="btn btn-secondary py-1.5">← Tüm müşteriler</a>
            <h2 class="truncate text-lg font-semibold text-stone-900">{{ $selected->name }}</h2>
            {{-- Müşterinin şu anki has bakiyesi (girişler ve çıkışlar dahil, en son işlemden sonra) --}}
            @php
                $hasCurrency = \App\Models\Currency::firstWhere('code', 'HAS');
                $currentHas = \App\Support\Balances::forAccounts([$selected->id])[$selected->id][$hasCurrency->id] ?? 0;
            @endphp
            <span class="rounded-lg border border-stone-200 bg-white px-3 py-1 text-sm shadow-sm" data-current-balance>
                <span class="text-stone-500">Güncel bakiye:</span>
                <x-cari-bakiye :milli="$currentHas" :currency="$hasCurrency" />
            </span>
        @elseif (request('q'))
            <a href="{{ route($route, request()->only(['baslangic', 'bitis'])) }}" class="btn btn-secondary py-1.5">← Tüm müşteriler</a>
            <span class="text-sm text-stone-500">Arama: <b class="text-stone-800">{{ request('q') }}</b></span>
        @endif
    </div>

    <form method="GET" class="flex flex-wrap items-center justify-end gap-2">
        @if ($selected ?? null)
            <input type="hidden" name="cari" value="{{ $selected->id }}">
        @endif
        <input name="q" value="{{ request('q') }}" class="input w-48 py-1.5" placeholder="{{ $placeholder }}" aria-label="Ara">
        <input type="date" name="baslangic" value="{{ request('baslangic') }}" class="input w-auto py-1.5" aria-label="Başlangıç">
        <input type="date" name="bitis" value="{{ request('bitis') }}" class="input w-auto py-1.5" aria-label="Bitiş">
        <button class="btn btn-secondary py-1.5">Filtrele</button>
    </form>
</div>
