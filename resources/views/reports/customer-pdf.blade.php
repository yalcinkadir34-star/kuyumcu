{{--
    Müşteri hesap raporu, PDF (dompdf). İçerik reports/customer.blade.php ile aynı; dompdf Tailwind'i
    tanımadığı için sade CSS ile. Türkçe karakterler için DejaVu Sans (dompdf ile gelir).
--}}
@use('App\Support\Amount')
@use('App\Support\Workshop')
@php
    $gr = new \App\Models\Currency(['symbol' => 'gr', 'decimals' => 3]);
    $g = fn (?int $milli) => $milli ? Amount::formatMilli($milli, $gr, false) : '—';
    $balance = fn (int $milli) => $milli === 0
        ? '0,000 gr'
        : ($milli < 0 ? 'Alacağınız ' : 'Borcunuz ').Amount::formatMilli(abs($milli), $gr);
    $period = $custom
        ? $from->format('d.m.Y').' – '.$to->format('d.m.Y')
        : $year.' yılı (01.01.'.$year.' – 31.12.'.$year.')';
@endphp
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>{{ $account->name }} · Hesap Raporu</title>
    <style>
        @page { margin: 12mm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; color: #111; }
        .muted { color: #555; }
        .small { font-size: 7.5pt; }
        .right { text-align: right; }
        .nowrap { white-space: nowrap; }
        .bold { font-weight: bold; }
        .header { width: 100%; border-bottom: 2px solid #111; padding-bottom: 6px; }
        .header td { vertical-align: top; }
        .title { font-size: 13pt; font-weight: bold; }
        .doc-title { font-weight: bold; letter-spacing: 1px; text-transform: uppercase; }
        .summary { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .summary td { border: 1px solid #bbb; padding: 6px; width: 25%; vertical-align: top; }
        .summary .label { font-size: 7.5pt; color: #555; }
        .summary .value { font-weight: bold; margin-top: 2px; }
        .summary .last { background: #fbf6e6; }
        h3 { font-size: 9.5pt; text-transform: uppercase; margin: 14px 0 4px; }
        table.list { width: 100%; border-collapse: collapse; }
        table.list th { text-align: left; font-size: 7.5pt; color: #444; border-top: 1px solid #888; border-bottom: 1px solid #888; padding: 3px 4px; font-weight: normal; }
        table.list td { border-bottom: 1px solid #ddd; padding: 2.5px 4px; }
        table.list tr { page-break-inside: avoid; }
        table.list tr.total td { border-top: 2px solid #111; border-bottom: 2px solid #111; font-weight: bold; }
        table.list tr.empty td { color: #aaa; }
        .sign { width: 100%; margin-top: 24px; }
        .sign td { width: 50%; text-align: center; padding: 0 20px; }
        .sign .line { height: 36px; border-bottom: 1px solid #888; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                <div class="title">{{ $firma['name'] }}</div>
                @if ($firma['address']) <div class="muted">{{ $firma['address'] }}</div> @endif
                @if ($firma['phone']) <div class="muted">Tel: {{ $firma['phone'] }}</div> @endif
            </td>
            <td class="right">
                <div class="doc-title">Müşteri Hesap Raporu</div>
                <div class="muted">Dönem: {{ $period }}</div>
                <div class="muted">Düzenlenme: {{ now()->format('d.m.Y H:i') }}</div>
            </td>
        </tr>
    </table>

    <p style="font-size: 10.5pt; margin: 8px 0 0;">
        Müşteri: <b>{{ $account->name }}</b> <span class="muted">({{ $account->code }})</span>
    </p>

    <table class="summary">
        <tr>
            <td>
                <div class="label">Dönem başı</div>
                <div class="value">{{ $balance($opening) }}</div>
            </td>
            <td>
                <div class="label">Atölyeye verilen</div>
                <div class="value">{{ $g($totals['in_has']) }} gr has</div>
                <div class="small muted">{{ $g($totals['in_gram']) }} gr ürün</div>
            </td>
            <td>
                <div class="label">Size teslim edilen</div>
                <div class="value">{{ $g($totals['out_has']) }} gr has</div>
                <div class="small muted">{{ $g($totals['out_gram']) }} gr ürün</div>
            </td>
            <td class="last">
                <div class="label">Dönem sonu</div>
                <div class="value" style="font-size: 10.5pt;">{{ $balance($closing) }}</div>
            </td>
        </tr>
    </table>

    @if ($months)
        <h3>Aylık Özet</h3>
        <table class="list">
            <thead>
                <tr>
                    <th>Ay</th>
                    <th class="right">Verilen ürün (gr)</th>
                    <th class="right">Verilen has</th>
                    <th class="right">Teslim ürün (gr)</th>
                    <th class="right">Teslim has</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($months as $m)
                    <tr @class(['empty' => $m['count'] === 0])>
                        <td>{{ $m['name'] }}</td>
                        <td class="right">{{ $g($m['in_gram']) }}</td>
                        <td class="right">{{ $g($m['in_has']) }}</td>
                        <td class="right">{{ $g($m['out_gram']) }}</td>
                        <td class="right">{{ $g($m['out_has']) }}</td>
                    </tr>
                @endforeach
                <tr class="total">
                    <td>Toplam</td>
                    <td class="right">{{ $g($totals['in_gram']) }}</td>
                    <td class="right">{{ $g($totals['in_has']) }}</td>
                    <td class="right">{{ $g($totals['out_gram']) }}</td>
                    <td class="right">{{ $g($totals['out_has']) }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    <h3>Hareket Dökümü</h3>
    <table class="list">
        <thead>
            <tr>
                <th>Tarih</th>
                <th>Fiş</th>
                <th>Açıklama</th>
                <th class="right">Gram</th>
                <th class="right">Milyem</th>
                <th class="right">Verilen has</th>
                <th class="right">Teslim has</th>
                <th class="right">Bakiye</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="nowrap muted">{{ $from->format('d.m.Y') }}</td>
                <td colspan="6" class="muted">Devreden bakiye</td>
                <td class="right nowrap">{{ $balance($opening) }}</td>
            </tr>
            @forelse ($rows as $row)
                <tr>
                    <td class="nowrap">{{ $row->date->format('d.m.Y H:i') }}</td>
                    <td class="nowrap small">{{ $row->document_no ?: '—' }}</td>
                    <td>{{ $row->label }}</td>
                    <td class="right">{{ $g($row->gram_milli) }}</td>
                    <td class="right">{{ $row->purity ? Workshop::formatPurity($row->purity) : '—' }}</td>
                    <td class="right">{{ $row->is_in ? $g(abs($row->effect_milli)) : '' }}</td>
                    <td class="right">{{ $row->is_in ? '' : $g(abs($row->effect_milli)) }}</td>
                    <td class="right nowrap">{{ $balance($row->running_milli) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="muted" style="text-align: center; padding: 12px;">Bu dönemde hareket yok.</td>
                </tr>
            @endforelse
            <tr class="total">
                <td colspan="5">Dönem toplamı ({{ $totals['count'] }} hareket)</td>
                <td class="right">{{ $g($totals['in_has']) }}</td>
                <td class="right">{{ $g($totals['out_has']) }}</td>
                <td class="right nowrap">{{ $balance($closing) }}</td>
            </tr>
        </tbody>
    </table>

    <table class="sign">
        <tr>
            <td><div class="line"></div><div class="muted">{{ $firma['name'] }}</div></td>
            <td><div class="line"></div><div class="muted">{{ $account->name }}</div></td>
        </tr>
    </table>

    <p class="small muted" style="margin-top: 14px;">
        "Alacağınız": atölyenin size olan has borcu. "Borcunuz": sizin atölyeye olan has borcunuz.
        Has = gram × milyem. Bu rapor bilgi amaçlıdır.
    </p>
</body>
</html>
