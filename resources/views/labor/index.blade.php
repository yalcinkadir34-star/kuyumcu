@extends('layouts.app')

@section('title', 'İşçilik')

@section('content')
    @use('App\Support\Amount')
    @php
        $gr = new \App\Models\Currency(['symbol' => 'gr', 'decimals' => 3]);
        $f = fn (int $milli) => Amount::formatMilli($milli, $gr, false);
        $dateQuery = request()->only(['baslangic', 'bitis']);
        $filtered = request()->hasAny(['baslangic', 'bitis']);
    @endphp

    <x-page-header title="İşçilik" subtitle="Atölye ve satış işlemlerinden kazanılan işçilik (has), müşteri müşteri">
        <x-slot:actions>
            <form method="GET" class="flex flex-wrap items-center gap-2">
                @if ($selected)
                    <input type="hidden" name="cari" value="{{ $selected['account']->id }}">
                @endif
                <input type="date" name="baslangic" value="{{ request('baslangic') }}" class="input w-auto py-1.5" aria-label="Başlangıç">
                <span class="text-stone-400">–</span>
                <input type="date" name="bitis" value="{{ request('bitis') }}" class="input w-auto py-1.5" aria-label="Bitiş">
                <button class="btn btn-secondary py-1.5">Göster</button>
                @if ($filtered)
                    <a href="{{ route('labor.index', $selected ? ['cari' => $selected['account']->id] : []) }}" class="btn py-1.5 text-stone-500 hover:text-stone-800">Tümü</a>
                @endif
            </form>
        </x-slot:actions>
    </x-page-header>

    {{-- Toplamlar --}}
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="card p-5">
            <div class="text-sm font-medium text-stone-500">Net işçilik kazancı</div>
            <div class="mt-2 text-2xl font-semibold tabular-nums text-emerald-700">{{ $f($total['net']) }} gr has</div>
            <div class="mt-1 text-xs text-stone-500">{{ $filtered ? 'Seçili tarih aralığı' : 'Tüm zamanlar' }} · alınan − verilen</div>
        </div>
        <div class="card p-5">
            <div class="text-sm font-medium text-stone-500">Alınan işçilik</div>
            <div class="mt-2 text-2xl font-semibold tabular-nums text-gold-800">{{ $f($total['cikis_iscilik']) }} gr</div>
            <div class="mt-1 text-xs text-stone-500">Çıkan gram × (çıkış milyemi − giriş milyemi) · {{ $f($total['cikis_gram']) }} gr ürün</div>
        </div>
        <div class="card p-5">
            <div class="text-sm font-medium text-stone-500">Verilen işçilik</div>
            <div class="mt-2 text-2xl font-semibold tabular-nums text-stone-700">{{ $f($total['giris_iscilik']) }} gr</div>
            <div class="mt-1 text-xs text-stone-500">(Giren − çıkan gram) × girişte verilen işçilik (ör. 0,595 → 0,010)</div>
        </div>
    </div>

    {{-- Müşteri bazında --}}
    <div class="card mt-6 overflow-hidden">
        <div class="card-header">
            <h3 class="font-semibold text-stone-900">Müşteri bazında işçilik</h3>
            <span class="text-xs text-stone-500">Ayar ayar döküm için müşteriye tıklayın</span>
        </div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Müşteri</th>
                        <th class="text-right">Giren gr</th>
                        <th class="text-right">Çıkan gr</th>
                        <th class="text-right">Alınan işçilik</th>
                        <th class="text-right">Verilen işçilik</th>
                        <th class="text-right">Net işçilik (has)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customers as $row)
                        @php $url = route('labor.index', $dateQuery + ['cari' => $row['account']->id]); @endphp
                        <tr @class(['cursor-pointer', 'bg-gold-50/60' => $selected && $selected['account']->id === $row['account']->id])
                            onclick="window.location='{{ $url }}'">
                            <td><a href="{{ $url }}" class="font-medium text-stone-900 hover:text-gold-700">{{ $row['account']->name }}</a></td>
                            <td class="text-right tabular-nums">{{ $f($row['giris_gram']) }}</td>
                            <td class="text-right tabular-nums">{{ $f($row['cikis_gram']) }}</td>
                            <td class="text-right tabular-nums text-gold-800">{{ $f($row['cikis_iscilik']) }}</td>
                            <td class="text-right tabular-nums text-stone-600">{{ $row['giris_iscilik'] ? $f($row['giris_iscilik']) : '—' }}</td>
                            <td @class(['text-right font-semibold tabular-nums', 'text-emerald-700' => $row['net'] >= 0, 'text-red-700' => $row['net'] < 0])>{{ $f($row['net']) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-stone-500">Bu aralıkta atölye işlemi yok.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($customers->count() > 1)
                    <tfoot>
                        <tr class="bg-stone-50 font-semibold">
                            <td class="px-4 py-2.5">Toplam</td>
                            <td class="px-4 py-2.5 text-right tabular-nums">{{ $f($total['giris_gram']) }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums">{{ $f($total['cikis_gram']) }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-gold-800">{{ $f($total['cikis_iscilik']) }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums">{{ $f($total['giris_iscilik']) }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-emerald-700">{{ $f($total['net']) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    {{-- Seçili müşteri: ayar ayar --}}
    @if ($selected)
        <div class="card mt-6 overflow-hidden">
            <div class="card-header">
                <h3 class="font-semibold text-stone-900">{{ $selected['account']->name }} · ayar bazında işçilik</h3>
                <a href="{{ route('labor.index', $dateQuery) }}" class="text-sm text-stone-500 hover:text-stone-800">Kapat ✕</a>
            </div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Ayar</th>
                            <th class="text-right">Giren gr</th>
                            <th class="text-right">Çıkan gr</th>
                            <th class="text-right" title="Girişte ayarın üstünde yazılan milyem, en çok kullanılan (ör. 0,595 − 0,585 = 0,010); iadeler sayılmaz">Giriş işçiliği</th>
                            <th class="text-right">Alınan işçilik</th>
                            <th class="text-right" title="Alınan işçilik ÷ çıkan gram">Ort. alınan milyem</th>
                            <th class="text-right" title="(Giren − çıkan gram) × giriş işçiliği">Verilen işçilik</th>
                            <th class="text-right">Net</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($selected['ayarlar'] as $ayar => $row)
                            <tr>
                                <td class="font-semibold text-stone-900">{{ $ayar ? $ayar.' ayar' : 'Ayarı belirsiz' }}</td>
                                <td class="text-right tabular-nums">{{ $f($row['giris_gram']) }}</td>
                                <td class="text-right tabular-nums">{{ $f($row['cikis_gram']) }}</td>
                                <td class="text-right tabular-nums text-stone-600">{{ $row['giris_milyem'] ? number_format($row['giris_milyem'] / 10000, 4, ',', '.') : '—' }}</td>
                                <td class="text-right tabular-nums text-gold-800">{{ $f($row['cikis_iscilik']) }}</td>
                                <td class="text-right tabular-nums text-stone-600">
                                    {{ $row['cikis_gram'] ? number_format($row['cikis_iscilik'] / $row['cikis_gram'], 3, ',', '.') : '—' }}
                                </td>
                                <td class="text-right tabular-nums text-stone-600">{{ $row['giris_iscilik'] ? $f($row['giris_iscilik']) : '—' }}</td>
                                <td @class(['text-right font-semibold tabular-nums', 'text-emerald-700' => $row['net'] >= 0, 'text-red-700' => $row['net'] < 0])>{{ $f($row['net']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <p class="mt-4 text-xs text-stone-500">
        Milyem = ayarın milyemi + işçilik (14 ayar: 0,585 + 0,040 = 0,625). Alınan işçilik: çıkan gram × (çıkış milyemi − giriş milyemi),
        ör. 0,595 ile girip 0,625 ile çıkan üründe 0,030. Verilen işçilik: ramatta kalan gram (giren − çıkan) × girişte ayarın üstünde yazılan milyem (0,595 → 0,010).
        Giriş işçiliği, müşterinin o ayarda en çok kullandığı giriş milyemidir (iade gibi farklı girişler oranı bozmaz). Satışta sadece işçilik alındıysa (ör. 0,015) milyemin tamamı işçiliktir.
        Ayar ürün adından okunur (ör. "14 AYAR").
    </p>
@endsection
