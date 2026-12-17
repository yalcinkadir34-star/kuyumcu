<?php

namespace App\Support;

/**
 * Atölye hesapları. Gramlar "binde bir" birimli tam sayı (Amount), milyem ise
 * "on binde bir" birimli tam sayı olarak hesaplanır: 0,585 → 5850.
 */
class Workshop
{
    public const PURITY_SCALE = 10000;

    /**
     * Kullanıcının girdiği milyemi "0.5850" biçimine çevirir; geçersizse null.
     * Kabul edilenler: "0,585", "0.585", ",585", "585" (binde olarak), "0,9165"
     */
    public static function parsePurity(?string $input): ?string
    {
        $value = str_replace(' ', '', trim((string) $input));

        if (str_starts_with($value, ',') || str_starts_with($value, '.')) {
            $value = '0'.$value;
        }

        $value = str_replace(',', '.', $value);

        if (! preg_match('/^\d+(\.\d{1,4})?$/', $value)) {
            return null;
        }

        // "585" gibi binde yazılmış değerler
        if (! str_contains($value, '.') && (int) $value > 1 && (int) $value <= 1000) {
            $value = '0.'.str_pad($value, 3, '0', STR_PAD_LEFT);

            if ($value === '0.1000') {
                $value = '1';
            }
        }

        $scaled = self::purityToInt($value);

        if ($scaled <= 0 || $scaled > self::PURITY_SCALE) {
            return null;
        }

        return intdiv($scaled, self::PURITY_SCALE).'.'.str_pad((string) ($scaled % self::PURITY_SCALE), 4, '0', STR_PAD_LEFT);
    }

    public static function purityToInt(string|float|null $purity): int
    {
        [$int, $frac] = array_pad(explode('.', (string) ($purity ?? '0')), 2, '');

        return (int) $int * self::PURITY_SCALE + (int) str_pad(substr($frac, 0, 4), 4, '0');
    }

    /** Ekranda milyem: "0.5850" → "0,585" */
    public static function formatPurity(string|float|null $purity): string
    {
        $scaled = self::purityToInt(is_float($purity) ? sprintf('%.4F', $purity) : $purity);
        $frac = rtrim(str_pad((string) ($scaled % self::PURITY_SCALE), 4, '0', STR_PAD_LEFT), '0');

        return intdiv($scaled, self::PURITY_SCALE).','.str_pad($frac, 3, '0');
    }

    /**
     * Has karşılığı: gram × milyem, binde bir grama kadar. Küsurat atılır (kuyumcu usulü aşağı yuvarlama):
     * 26,25 × 0,595 = 15,61875 → 15,618
     */
    public static function hasMilli(int $gramMilli, string|float $purity): int
    {
        $product = $gramMilli * self::purityToInt($purity);

        return $product >= 0
            ? intdiv($product, self::PURITY_SCALE)
            : -intdiv(-$product, self::PURITY_SCALE);
    }

    /**
     * Ürünün ayarı (8, 10, 14, 18, 22, 24). Önce ürün adına bakılır ("14 AYAR bilezik", "18k");
     * adda ayar yoksa milyeme en yakın ayar alınır (milyem işçilik içerdiği için ayarın biraz üstündedir).
     * Tablo: config/kuyumcu.php → ayar_milyem
     */
    public static function ayarOf(?string $product, string|float|null $purity): ?int
    {
        $table = config('kuyumcu.ayar_milyem');
        $keys = implode('|', array_keys($table));

        if ($product && preg_match('/(?:^|\D)('.$keys.')\s*(?:ayar|ayr|k)(?![a-zçğıöşü])/iu', $product, $m)) {
            return (int) $m[1];
        }

        $scaled = self::purityToInt(is_float($purity) ? sprintf('%.4F', $purity) : $purity);

        if ($scaled <= 0) {
            return null;
        }

        return collect($table)
            ->map(fn (string $milyem) => abs(self::purityToInt(str_replace(',', '.', $milyem)) - $scaled))
            ->sort()
            ->keys()
            ->first();
    }

    /**
     * Ürünün içindeki gerçek altının milyemi: ayarın milyemi (14 ayar → "0.5850"), işçilik hariç.
     * Ayar bulunamazsa girilen milyem kullanılır.
     */
    public static function realPurity(?string $product, string|float|null $purity): string
    {
        $ayar = self::ayarOf($product, $purity);

        return $ayar
            ? self::parsePurity(config('kuyumcu.ayar_milyem')[$ayar])
            : (string) $purity;
    }

    /**
     * Atölye girişinde önerilen ayar milyemleri, müşterinin giriş işçiliği eklenmiş olarak:
     * 10 milyem → [14 => '0,595', 18 => '0,760', ...]. 24 ayar (has) değişmez.
     *
     * @return array<int, string>
     */
    public static function entryPurities(int $laborMilyem): array
    {
        return collect(config('kuyumcu.ayar_milyem'))
            ->map(fn (string $milyem, int $ayar) => $ayar === 24 ? $milyem : self::formatPurity(
                sprintf('%.4F', (self::purityToInt(self::parsePurity($milyem)) + $laborMilyem * 10) / self::PURITY_SCALE)
            ))
            ->all();
    }

    /** Fire yüzdesi (ör. 20.0). Giriş sıfırsa 0. */
    public static function fireRate(int $fireMilli, int $grossInMilli): float
    {
        return $grossInMilli > 0 ? round($fireMilli * 100 / $grossInMilli, 2) : 0.0;
    }
}
