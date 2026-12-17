<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\User;
use App\Support\Labor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IscilikTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function giris(Account $firma, string $urun, string $gram, string $milyem): void
    {
        $this->actingAs($this->user)->post(route('work-orders.store'), [
            'account_id' => $firma->id, 'product' => $urun, 'received_at' => '2026-10-01T10:00:00',
            'gross_in' => $gram, 'purity' => $milyem,
        ])->assertSessionHasNoErrors();
    }

    private function cikis(Account $firma, array $lines, string $kind = 'atolye', string $tarih = '2026-10-02T10:00:00'): void
    {
        $this->actingAs($this->user)->post(route('workshop-deliveries.store'), [
            'account_id' => $firma->id, 'delivered_at' => $tarih, 'kind' => $kind, 'lines' => $lines,
        ])->assertSessionHasNoErrors();
    }

    public function test_iscilik_musteri_ve_ayar_bazinda_hesaplanir(): void
    {
        $minas = Account::factory()->create(['name' => 'Minas']);
        $altinay = Account::factory()->create(['name' => 'Altınay']);

        // Minas: 200 gr 14 ayar 0,595 ile girdi (verilen işçilik 200 × 0,010 = 2)
        $this->giris($minas, '14 AYAR', '200', '0,595');
        $this->giris($minas, '18 ayar', '50', '0,750');
        // Çıkış: 100 gr 14 ayar 0,625 (alınan 100 × 0,040 = 4) + 40 gr 18 ayar 0,790 (40 × 0,040 = 1,6)
        $this->cikis($minas, [
            ['product' => '14 ayar', 'gross_out' => '100', 'purity_out' => '0,625'],
            ['product' => '18 ayar', 'gross_out' => '40', 'purity_out' => '0,790'],
        ]);

        // Altınay satış: 10 gr 14 ayar 0,625 (10 × 0,040 = 0,4) + 20 gr döküm 0,015 (altın müşterinin: 20 × 0,015 = 0,3)
        $this->cikis($altinay, [
            ['product' => '14 ayar', 'gross_out' => '10', 'purity_out' => '0,625'],
            ['product' => 'döküm', 'gross_out' => '20', 'purity_out' => '0,015'],
        ], 'satis');

        $labor = Labor::forAccounts();

        // 14 ayar: 0,595 ile girip 0,625 ile çıktı → alınan 100 × 0,030 = 3;
        // verilen: ramatta kalan (200 − 100) × 0,010 = 1 (çıkan 100 gr'ın 0,010'u çıkışta geri alındı)
        $this->assertSame(3_000, $labor[$minas->id]['ayarlar'][14]['cikis_iscilik']);
        $this->assertSame(1_000, $labor[$minas->id]['ayarlar'][14]['giris_iscilik']);
        $this->assertSame(2_000, $labor[$minas->id]['ayarlar'][14]['net']);
        $this->assertSame(100, $labor[$minas->id]['ayarlar'][14]['giris_milyem']); // 0,0100
        // 18 ayar: 0,750 ile girdi (işçiliksiz), 0,790 ile çıktı → 40 × 0,040 = 1,6
        $this->assertSame(1_600, $labor[$minas->id]['ayarlar'][18]['net']);
        $this->assertSame(4_600, $labor[$minas->id]['cikis_iscilik']);
        $this->assertSame(1_000, $labor[$minas->id]['giris_iscilik']);
        $this->assertSame(3_600, $labor[$minas->id]['net']);
        $this->assertSame(700, $labor[$altinay->id]['net']);

        // Sayfa: en çok kazandıran üstte, toplam net 4,3
        $this->actingAs($this->user)->get(route('labor.index'))
            ->assertOk()
            ->assertSee('İşçilik')
            ->assertSeeInOrder(['Net işçilik kazancı', '4,300 gr has'])
            ->assertSeeInOrder(['Minas', '250,000', '140,000', '4,600', '1,000', '3,600', 'Altınay', '0,700']);

        // Müşteriye tıklayınca ayar ayar
        $this->get(route('labor.index', ['cari' => $minas->id]))
            ->assertSeeInOrder(['Minas · ayar bazında işçilik', '14 ayar', '200,000', '100,000', '0,0100', '3,000', '0,030', '1,000', '2,000', '18 ayar', '50,000', '40,000', '1,600', '0,040']);
    }

    public function test_kullanicinin_ornegi_verilen_iscilik_ramatta_kalan_gram_uzerinden(): void
    {
        // Kullanıcının MUSTAFA hesabı: giren − çıkan = 383,28 gr, 0,010 işçilik → 3,832 has verilen
        $mustafa = Account::factory()->create(['name' => 'Mustafa']);
        $this->giris($mustafa, '14 AYAR', '2016,61', '0,595');
        $this->cikis($mustafa, [['product' => '14 ayar', 'gross_out' => '1633,33', 'purity_out' => '0,625']]);

        $labor = Labor::forAccounts()[$mustafa->id];

        $this->assertSame(3_832, $labor['giris_iscilik']);            // 383,28 × 0,010
        $this->assertSame(48_999, $labor['cikis_iscilik']);           // 1633,33 × 0,030
        $this->assertSame(48_999 - 3_832, $labor['net']);

        // İade (A00293 örneği): işçiliği beğenilmedi, 71,24 gr 0,625 ile girdi ve 0,625 ile geri çıktı.
        // Normal giriş işçiliği 0,010 kalır; verilen, alınan ve net değişmez
        $this->giris($mustafa, '14 ayar', '71,24', '0,625');
        $this->cikis($mustafa, [['product' => '14 ayar', 'gross_out' => '71,24', 'purity_out' => '0,625']]);

        $labor = Labor::forAccounts()[$mustafa->id];
        $this->assertSame(100, $labor['ayarlar'][14]['giris_milyem']);
        $this->assertSame(3_832, $labor['giris_iscilik']);
        $this->assertSame(48_999 - 3_832, $labor['net']);
    }

    public function test_24_ayar_giriste_iscilik_verilmis_sayilmaz(): void
    {
        // HAKAN örneği (A00381): 24 ayar 0,995 girişi 22 ayar (0,916) sayılıp 4,650 işçilik verilmiş görünüyordu
        $hakan = Account::factory()->create(['name' => 'Hakan']);
        $this->giris($hakan, '24 ayar', '58,87', '0,995');
        $this->cikis($hakan, [['product' => '14 ayar', 'gross_out' => '26,91', 'purity_out' => '0,660']]);

        $labor = Labor::forAccounts()[$hakan->id];

        $this->assertSame([14, 24], array_keys($labor['ayarlar']));
        $this->assertSame(0, $labor['giris_iscilik']);
        $this->assertSame(0, $labor['ayarlar'][24]['net']);
        $this->assertSame($labor['ayarlar'][14]['net'], $labor['net']);
    }

    public function test_tarih_araligi_ve_menu(): void
    {
        $firma = Account::factory()->create(['name' => 'Firma']);
        $this->giris($firma, '14 ayar', '100', '0,585');
        $this->cikis($firma, [['product' => '14 ayar', 'gross_out' => '10', 'purity_out' => '0,625']], 'atolye', '2026-10-02T10:00:00');
        $this->cikis($firma, [['product' => '14 ayar', 'gross_out' => '20', 'purity_out' => '0,625']], 'atolye', '2026-11-05T10:00:00');

        // Sadece Kasım: 20 × 0,040 = 0,8
        $this->actingAs($this->user)->get(route('labor.index', ['baslangic' => '2026-11-01', 'bitis' => '2026-11-30']))
            ->assertOk()
            ->assertSeeInOrder(['Net işçilik kazancı', '0,800 gr has']);

        // Yan menüde
        $this->get(route('dashboard'))->assertSee(route('labor.index'), false);
    }
}
