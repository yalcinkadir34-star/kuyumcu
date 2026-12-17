<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\User;
use App\Models\WorkOrder;
use App\Support\Workshop;
use App\Support\WorkshopTotals;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RamatTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function giris(Account $firma, string $gram, string $milyem, string $tarih = '2026-10-01T10:00:00'): WorkOrder
    {
        $this->actingAs($this->user)->post(route('work-orders.store'), [
            'account_id' => $firma->id,
            'product' => '14 ayar',
            'received_at' => $tarih,
            'gross_in' => $gram,
            'purity' => $milyem,
        ])->assertSessionHasNoErrors();

        return WorkOrder::latest('id')->first();
    }

    private function cikis(WorkOrder $order, string $gram, string $milyem): void
    {
        $this->actingAs($this->user)->post(route('workshop-deliveries.store'), [
            'account_id' => $order->account_id,
            'delivered_at' => '2026-10-02T10:00:00',
            'lines' => [['gross_out' => $gram, 'purity_out' => $milyem]],
            'kind' => 'atolye',
        ])->assertSessionHasNoErrors();
    }

    public function test_kullanicinin_ornegi_musteri_bazinda_ramat(): void
    {
        $firma = Account::factory()->create(['name' => 'Örnek Döküm']);

        // 50 gr 0,585 ile girdi, 25 gr 0,625 ile çıktı → 25 gr ramatta
        $order = $this->giris($firma, '50', '0,585');
        $this->cikis($order, '25', '0,625');

        $this->actingAs($this->user)->get(route('ramat.index'))
            ->assertOk()
            ->assertSee('Örnek Döküm')
            ->assertSeeInOrder([
                '50,000',   // giren
                '25,000',   // çıkan
                '25,000',   // ramat gram
                '%50,0',
                '14,625',   // ramat has: 25 × 0,585
                '13,625',   // has borcu: 29,25 − 15,625
            ]);
    }

    public function test_ayar_urun_adindan_yoksa_milyemden_bulunur(): void
    {
        $this->assertSame(14, Workshop::ayarOf('14 AYAR', '0.5850'));
        $this->assertSame(18, Workshop::ayarOf('18 ayar yüzük', '0.7900'));
        $this->assertSame(8, Workshop::ayarOf('bilezik 8ayar', '0.3830'));
        $this->assertSame(22, Workshop::ayarOf('22k', '0.9160'));
        $this->assertSame(24, Workshop::ayarOf('24 ayar', '0.9950'));
        $this->assertSame(24, Workshop::ayarOf('külçe', '0.9950'));
        // Adda ayar yoksa milyeme en yakın ayar (işçilikli milyem ayarın biraz üstünde)
        $this->assertSame(14, Workshop::ayarOf(null, '0.6150'));
        $this->assertSame(18, Workshop::ayarOf('yüzük', '0.7750'));
        $this->assertSame(8, Workshop::ayarOf('', '0.3630'));
        $this->assertNull(Workshop::ayarOf(null, null));
    }

    public function test_ayar_bazinda_ramat(): void
    {
        $firma = Account::factory()->create(['name' => 'Örnek Döküm']);
        $diger = Account::factory()->create(['name' => 'Diğer Firma']);

        // 14 ayar: 100 gr girdi, 60 gr çıktı → 40 gr ramat · 18 ayar: 50 gr girdi, 20 gr çıktı → 30 gr ramat
        $this->giris($firma, '100', '0,585');
        $this->girisUrun($firma, '18 AYAR', '50', '0,750');
        $this->cikisSatirlar($firma, [
            ['product' => '14 ayar', 'gross_out' => '60', 'purity_out' => '0,615'],
            ['product' => '18 ayar', 'gross_out' => '20', 'purity_out' => '0,790'],
        ]);
        // Başka müşteri: 8 ayar 10 gr (ürün adında ayar yok, milyemden bulunur)
        $this->girisUrun($diger, 'küpe', '10', '0,343');

        $ayarlar = WorkshopTotals::byAyar();
        $this->assertSame([8, 14, 18], array_keys($ayarlar));
        $this->assertSame(40_000, $ayarlar[14]['ramat_gram']);
        $this->assertSame(23_400, $ayarlar[14]['ramat_has']); // 40 × 0,585
        $this->assertSame(30_000, $ayarlar[18]['ramat_gram']);
        $this->assertSame(22_500, $ayarlar[18]['ramat_has']); // 30 × 0,750
        $this->assertSame(10_000, $ayarlar[8]['ramat_gram']);

        // Sayfada ayar tablosu; müşteri seçilince sadece onun ayarları
        $this->actingAs($this->user)->get(route('ramat.index'))
            ->assertOk()
            ->assertSeeInOrder(['Ayar bazında ramat', '8 ayar', '14 ayar', '100,000', '60,000', '40,000', '23,400', '18 ayar', '50,000', '20,000', '30,000', '22,500', 'Müşteri bazında ramat']);

        $this->get(route('ramat.index', ['cari' => $firma->id]))
            ->assertSeeInOrder(['Ayar bazında ramat', 'Örnek Döküm', '14 ayar', '18 ayar', 'Müşteri bazında ramat'])
            ->assertDontSee('">8 ayar</td>', false); // diğer müşterinin 8 ayarı görünmez ("18 ayar" ayrı)
    }

    public function test_ramatta_kalan_has_satis_ve_has_altin_dahil_gercek_milyemle(): void
    {
        $has = \App\Models\Currency::firstWhere('code', 'HAS');
        $atolye = Account::factory()->create(['name' => 'Atölye Müşterisi']);
        $satis = Account::factory()->create(['name' => 'Satış Müşterisi']);

        // Atölye: 100 gr 14 ayar 0,595 ile girdi (gerçek 0,585 → 58,5 has), 80 gr 0,615 ile çıktı (gerçek 46,8 has)
        $this->girisUrun($atolye, '14 ayar', '100', '0,595');
        $this->cikisSatirlar($atolye, [['product' => '14 ayar', 'gross_out' => '80', 'purity_out' => '0,615']]);

        // Satış müşterisi: 100 has altın verdi (işaretli), 20 has devir (işaretsiz, ramata girmez)
        $hareket = fn (string $miktar, bool $ramat) => $this->actingAs($this->user)->post(route('transactions.store'), [
            'type' => 'cari_alacak', 'account_id' => $satis->id, 'currency_id' => $has->id,
            'amount' => $miktar, 'date' => '2026-10-01T09:00:00', 'ramat' => $ramat ? '1' : '0',
        ])->assertSessionHasNoErrors();
        $hareket('100', true);
        $hareket('20', false);

        // Satış: 150 gr 14 ayar 0,625 (gerçek 87,75 has) + 50 gr 14 ayar 0,015 (sadece işçilik, altın müşterinin → düşülmez)
        $this->actingAs($this->user)->post(route('workshop-deliveries.store'), [
            'account_id' => $satis->id, 'delivered_at' => '2026-10-02T10:00:00', 'kind' => 'satis',
            'lines' => [
                ['product' => '14 ayar', 'gross_out' => '150', 'purity_out' => '0,625'],
                ['product' => 'döküm', 'gross_out' => '50', 'purity_out' => '0,015'],
            ],
        ])->assertSessionHasNoErrors();

        $real = WorkshopTotals::realHas();
        $this->assertSame(58_500, $real[$atolye->id]['giris']);
        $this->assertSame(46_800, $real[$atolye->id]['cikis_atolye']);
        $this->assertSame(11_700, $real[$atolye->id]['kalan']);           // 58,5 − 46,8
        $this->assertSame(100_000, $real[$satis->id]['has_alinan']);      // devir sayılmaz
        $this->assertSame(87_750, $real[$satis->id]['cikis_satis']);     // 0,015 satırı düşülmez
        $this->assertSame(12_250, $real[$satis->id]['kalan']);            // 100 − 87,75

        // Sayfada: satış müşterisi de listede, toplam kalan 11,7 + 12,25 = 23,95
        $this->actingAs($this->user)->get(route('ramat.index'))
            ->assertOk()
            ->assertSeeInOrder(['Ramatta kalan has', '23,950 gr'])
            ->assertSee('Satış Müşterisi')
            ->assertSee('12,250')
            ->assertSee('11,700');

        // Ekstrede işaretli hareket görünür
        $this->get(route('accounts.show', $satis))->assertSee('Has altın · ramat');
    }

    public function test_ramat_isareti_sadece_has_hareketinde_kalir(): void
    {
        $firma = Account::factory()->create();

        $this->actingAs($this->user)->post(route('transactions.store'), [
            'type' => 'cari_alacak', 'account_id' => $firma->id,
            'currency_id' => \App\Models\Currency::firstWhere('code', 'TRY')->id,
            'amount' => '1000', 'date' => '2026-10-01T09:00:00', 'ramat' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertFalse(\App\Models\Transaction::first()->ramat);
    }

    private function girisUrun(Account $firma, string $urun, string $gram, string $milyem): void
    {
        $this->actingAs($this->user)->post(route('work-orders.store'), [
            'account_id' => $firma->id,
            'product' => $urun,
            'received_at' => '2026-10-01T11:00:00',
            'gross_in' => $gram,
            'purity' => $milyem,
        ])->assertSessionHasNoErrors();
    }

    private function cikisSatirlar(Account $firma, array $lines): void
    {
        $this->actingAs($this->user)->post(route('workshop-deliveries.store'), [
            'account_id' => $firma->id,
            'delivered_at' => '2026-10-02T10:00:00',
            'lines' => $lines,
            'kind' => 'atolye',
        ])->assertSessionHasNoErrors();
    }

    public function test_toplam_ve_musteri_detayi(): void
    {
        $a = Account::factory()->create(['name' => 'Birinci Firma']);
        $b = Account::factory()->create(['name' => 'İkinci Firma']);

        $this->cikis($this->giris($a, '50', '0,585'), '42', '0,625');   // 8 gr ramat
        $this->cikis($this->giris($a, '20', '0,585'), '18', '0,625');   // 2 gr ramat
        $this->giris($b, '10', '0,585');                                  // 10 gr ramat (hiç çıkmadı)

        $this->actingAs($this->user)->get(route('ramat.index'))
            ->assertOk()
            ->assertSee('Toplam')
            ->assertSee('20,000 gr'); // 8 + 2 + 10

        // Müşteri detayı: sadece o müşterinin fişleri
        $this->get(route('ramat.index', ['cari' => $a->id]))
            ->assertOk()
            ->assertSee('Birinci Firma · giriş ve çıkışlar')
            ->assertSee('A00001')
            ->assertSee('A00002')
            ->assertSee('T00001')
            ->assertSee('T00002')
            ->assertDontSee('A00003');
    }

    public function test_tarih_araligi_filtresi(): void
    {
        $firma = Account::factory()->create(['name' => 'Tarih Firma']);
        $this->giris($firma, '10', '0,585', '2026-09-15T10:00:00');
        $this->giris($firma, '30', '0,585', '2026-10-01T10:00:00');

        $this->actingAs($this->user)
            ->get(route('ramat.index', ['baslangic' => '2026-10-01', 'bitis' => '2026-10-31']))
            ->assertOk()
            ->assertSee('30,000 gr')
            ->assertDontSee('40,000');
    }
}
