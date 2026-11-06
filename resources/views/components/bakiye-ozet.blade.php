@props(['accountId'])
{{-- Atölye girişi/çıkışı kaydedilince müşterinin güncel bakiyesi (session('bakiye_cari')) --}}
@php
    $account = \App\Models\Account::find($accountId);
    $balances = $account?->balances() ?? [];
    $currencies = \App\Models\Currency::query()->orderBy('sort')->get()
        ->filter(fn ($c) => ($balances[$c->id] ?? 0) !== 0 || $c->code === 'HAS');
@endphp

@if ($account)
    <div class="mb-5 rounded-xl border-2 border-gold-300 bg-gold-50 px-5 py-4" data-bakiye-ozet>
        <div class="text-sm font-medium text-gold-800">
            Güncel bakiye: <a href="{{ route('accounts.show', $account) }}" class="font-semibold text-stone-900 hover:underline">{{ $account->name }}</a>
        </div>
        <div class="mt-2 flex flex-wrap gap-x-8 gap-y-2">
            @foreach ($currencies as $currency)
                @php $milli = $balances[$currency->id] ?? 0; @endphp
                <div>
                    <div class="text-3xl font-semibold tabular-nums text-stone-900">{{ \App\Support\Amount::formatMilli(abs($milli), $currency) }}</div>
                    <div class="text-sm">
                        @if ($milli > 0)
                            <span class="font-medium text-amber-700">Borçlu: müşteri bize borçlu</span>
                        @elseif ($milli < 0)
                            <span class="font-medium text-sky-700">Alacaklı: biz müşteriye borçluyuz</span>
                        @else
                            <span class="text-stone-500">Bakiye yok</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif
