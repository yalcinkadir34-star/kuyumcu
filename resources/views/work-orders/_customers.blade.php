{{--
    Atölye girişler/çıkışlar: önce sadece müşteri isimleri. İsme tıklayınca o müşterinin işlemleri açılır.
    $customers: WorkshopCustomers::list() · $route: 'work-orders.index' | 'workshop-deliveries.index' · $label: 'giriş' | 'çıkış'
--}}
@php $dateQuery = request()->only(['baslangic', 'bitis']); @endphp

@if ($customers->isEmpty())
    <div class="card py-12 text-center text-stone-500">
        @if (request()->hasAny(['baslangic', 'bitis']))
            Bu tarih aralığında {{ $label }} yok.
        @else
            Henüz {{ $label }} yok.
        @endif
    </div>
@else
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @foreach ($customers as $customer)
            <a href="{{ route($route, $dateQuery + ['cari' => $customer->id]) }}"
               class="card group flex items-center justify-between gap-3 px-5 py-4 transition hover:border-gold-300 hover:bg-gold-50/60">
                <div class="min-w-0">
                    <div class="truncate text-base font-semibold text-stone-900 group-hover:text-gold-800">{{ $customer->name }}</div>
                    <div class="mt-0.5 text-xs text-stone-500">{{ $customer->adet }} {{ $label }} · son {{ $customer->son->format('d.m.Y') }}</div>
                </div>
                <svg class="size-5 shrink-0 text-stone-300 group-hover:text-gold-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18l6-6-6-6"/></svg>
            </a>
        @endforeach
    </div>
@endif
