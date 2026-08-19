<?php

use App\Models\Agency;
use App\Models\LkpjDocument;
use App\Models\SystemSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');

    $this->year = (int) date('Y');
    $this->agency = Agency::create(['name' => 'Dinas Pendidikan dan Kebudayaan']);
    $this->admin = userWithRole('Super Admin');
    $this->user = userWithRole('User', $this->agency);
    $this->apip = userWithRole('APIP');
});

function unggahLkpj(string $jenis, string $nama = 'dokumen.pdf'): array
{
    return [
        'jenis' => $jenis,
        'file' => UploadedFile::fake()->create($nama, 100, 'application/pdf'),
    ];
}

function terbitkanLkpj(int $year): void
{
    SystemSetting::updateOrCreate(['key' => 'lkpj_publish_' . $year], ['value' => 'Terbit']);
}

test('super admin dapat mengunggah dua slot secara terpisah', function () {
    $this->actingAs($this->admin)->post('/lkpj/store', unggahLkpj('lkpj'));

    $document = LkpjDocument::first();
    expect($document->file_lkpj)->not->toBeNull()
        ->and($document->file_rekomendasi)->toBeNull()
        ->and($document->agency_id)->toBeNull()
        ->and((int) $document->year)->toBe($this->year);

    $this->actingAs($this->admin)->post('/lkpj/store', unggahLkpj('rekomendasi'));

    $document->refresh();
    expect($document->file_rekomendasi)->not->toBeNull();
    Storage::disk('local')->assertExists($document->file_lkpj);
    Storage::disk('local')->assertExists($document->file_rekomendasi);
    expect(LkpjDocument::count())->toBe(1);
});

test('unggah ulang mengganti berkas lama tanpa menyisakan berkas yatim', function () {
    $this->actingAs($this->admin)->post('/lkpj/store', unggahLkpj('lkpj'));
    $pathAwal = LkpjDocument::first()->file_lkpj;

    $this->actingAs($this->admin)->post('/lkpj/store', unggahLkpj('lkpj', 'dokumen-baru.pdf'));

    Storage::disk('local')->assertExists(LkpjDocument::first()->file_lkpj);
    expect(Storage::disk('local')->allFiles('lkpj'))->toHaveCount(1)
        ->and(LkpjDocument::first()->file_lkpj)->toBe($pathAwal);
});

test('menghapus satu slot tidak memengaruhi slot lain', function () {
    $this->actingAs($this->admin)->post('/lkpj/store', unggahLkpj('lkpj'));
    $this->actingAs($this->admin)->post('/lkpj/store', unggahLkpj('rekomendasi'));

    $document = LkpjDocument::first();
    $pathRekomendasi = $document->file_rekomendasi;

    $this->actingAs($this->admin)
        ->from('/lkpj')
        ->get('/lkpj/delete/' . $document->id . '/rekomendasi')
        ->assertRedirect('/lkpj');

    $document->refresh();
    expect($document->file_rekomendasi)->toBeNull()
        ->and($document->file_lkpj)->not->toBeNull();
    Storage::disk('local')->assertMissing($pathRekomendasi);
    Storage::disk('local')->assertExists($document->file_lkpj);
});

test('berkas selain pdf ditolak', function () {
    $this->actingAs($this->admin)
        ->post('/lkpj/store', [
            'jenis' => 'lkpj',
            'file' => UploadedFile::fake()->create('dokumen.docx', 100),
        ])
        ->assertSessionHasErrors('file');

    expect(LkpjDocument::count())->toBe(0);
});

test('berkas melebihi batas ukuran ditolak', function () {
    $this->actingAs($this->admin)
        ->post('/lkpj/store', [
            'jenis' => 'lkpj',
            'file' => UploadedFile::fake()->create('dokumen.pdf', config('upload.max_size_kb') + 1, 'application/pdf'),
        ])
        ->assertSessionHasErrors('file');

    expect(LkpjDocument::count())->toBe(0);
});

test('user skpd mendapat 403 pada seluruh aksi tulis', function () {
    $this->actingAs($this->admin)->post('/lkpj/store', unggahLkpj('lkpj'));
    $document = LkpjDocument::first();

    $this->actingAs($this->user)->post('/lkpj/store', unggahLkpj('lkpj'))->assertForbidden();
    $this->actingAs($this->user)->get('/lkpj/delete/' . $document->id . '/lkpj')->assertForbidden();
    $this->actingAs($this->user)
        ->post('/lkpj/publish', ['year' => $this->year, 'status' => 'Terbit'])
        ->assertForbidden();

    expect($document->fresh()->file_lkpj)->not->toBeNull();
});

test('apip mendapat 403 pada seluruh aksi tulis', function () {
    $this->actingAs($this->admin)->post('/lkpj/store', unggahLkpj('lkpj'));
    $document = LkpjDocument::first();

    $this->actingAs($this->apip)->post('/lkpj/store', unggahLkpj('lkpj'))->assertForbidden();
    $this->actingAs($this->apip)->get('/lkpj/delete/' . $document->id . '/lkpj')->assertForbidden();
    $this->actingAs($this->apip)
        ->post('/lkpj/publish', ['year' => $this->year, 'status' => 'Terbit'])
        ->assertForbidden();
});

test('saat terbit skpd dan apip dapat melihat serta mengunduh', function () {
    $this->actingAs($this->admin)->post('/lkpj/store', unggahLkpj('lkpj'));
    terbitkanLkpj($this->year);

    $document = LkpjDocument::first();

    foreach ([$this->user, $this->apip] as $pembaca) {
        $this->actingAs($pembaca)->get('/lkpj')->assertOk()->assertSee('Sudah tersedia');
        $this->actingAs($pembaca)
            ->get(route('lkpj.file.download', [$document->id, 'lkpj']))
            ->assertOk();
    }
});

test('saat sembunyi skpd dan apip tidak melihat maupun mengunduh dokumen', function () {
    $this->actingAs($this->admin)->post('/lkpj/store', unggahLkpj('lkpj'));

    $document = LkpjDocument::first();

    foreach ([$this->user, $this->apip] as $pembaca) {
        $this->actingAs($pembaca)->get('/lkpj')->assertOk()->assertSee('Belum tersedia')->assertDontSee('Sudah tersedia');
        $this->actingAs($pembaca)
            ->get(route('lkpj.file.download', [$document->id, 'lkpj']))
            ->assertForbidden();
    }
});

test('saat sembunyi super admin tetap melihat dan mengunduh dokumen', function () {
    $this->actingAs($this->admin)->post('/lkpj/store', unggahLkpj('lkpj'));
    $document = LkpjDocument::first();

    $this->actingAs($this->admin)->get('/lkpj')->assertOk()->assertSee('Sudah tersedia');
    $this->actingAs($this->admin)
        ->get(route('lkpj.file.download', [$document->id, 'lkpj']))
        ->assertOk();
});

test('dua skpd berbeda melihat dokumen yang sama', function () {
    $this->actingAs($this->admin)->post('/lkpj/store', unggahLkpj('lkpj'));
    terbitkanLkpj($this->year);

    $document = LkpjDocument::first();
    $userLain = userWithRole('User', Agency::create(['name' => 'Dinas Kesehatan']));

    foreach ([$this->user, $userLain] as $pembaca) {
        $this->actingAs($pembaca)
            ->get(route('lkpj.file.download', [$document->id, 'lkpj']))
            ->assertOk();
    }
});

test('jenis dokumen yang tidak dikenal dan slot kosong menghasilkan 404', function () {
    $this->actingAs($this->admin)->post('/lkpj/store', unggahLkpj('lkpj'));
    $document = LkpjDocument::first();

    $this->actingAs($this->admin)->get('/lkpj/file/' . $document->id . '/lampiran')->assertNotFound();
    $this->actingAs($this->admin)->get('/lkpj/delete/' . $document->id . '/lampiran')->assertNotFound();
    $this->actingAs($this->admin)
        ->get(route('lkpj.file.download', [$document->id, 'rekomendasi']))
        ->assertNotFound();
});

test('kunci lkpj lama tidak lagi memblokir unggahan', function () {
    SystemSetting::create(['key' => 'lkpj_lock_status', 'value' => 'Locked']);

    $this->actingAs($this->admin)->post('/lkpj/store', unggahLkpj('lkpj'));

    expect(LkpjDocument::count())->toBe(1);
});

test('tahun di luar active_years tidak memblokir unggahan', function () {
    SystemSetting::create(['key' => 'active_years', 'value' => json_encode([$this->year - 1])]);

    $this->actingAs($this->admin)->post('/lkpj/store', unggahLkpj('lkpj'));

    expect(LkpjDocument::count())->toBe(1);
});

test('kunci spm tidak memengaruhi lkpj', function () {
    SystemSetting::create(['key' => 'spm_lock_status', 'value' => 'Locked']);

    $this->actingAs($this->admin)->post('/lkpj/store', unggahLkpj('lkpj'));

    expect(LkpjDocument::count())->toBe(1);
});

test('super admin dapat mengubah status publikasi per tahun', function () {
    $this->actingAs($this->admin)->post('/lkpj/store', unggahLkpj('lkpj'));

    $this->actingAs($this->admin)
        ->from('/lkpj')
        ->post('/lkpj/publish', ['year' => $this->year, 'status' => 'Terbit'])
        ->assertRedirect('/lkpj');

    expect(SystemSetting::where('key', 'lkpj_publish_' . $this->year)->first()->value)->toBe('Terbit');

    $document = LkpjDocument::first();
    $this->actingAs($this->user)->get(route('lkpj.file.download', [$document->id, 'lkpj']))->assertOk();

    $this->actingAs($this->admin)
        ->post('/lkpj/publish', ['year' => $this->year, 'status' => 'Sembunyi']);

    $this->actingAs($this->user)->get(route('lkpj.file.download', [$document->id, 'lkpj']))->assertForbidden();
});

test('status publikasi satu tahun tidak memengaruhi tahun lain', function () {
    terbitkanLkpj($this->year - 1);

    $this->actingAs($this->admin)->post('/lkpj/store', unggahLkpj('lkpj'));
    $document = LkpjDocument::first();

    $this->actingAs($this->user)->get(route('lkpj.file.download', [$document->id, 'lkpj']))->assertForbidden();
});

test('publikasi menolak status dan tahun yang tidak valid', function () {
    SystemSetting::create(['key' => 'available_years', 'value' => json_encode([$this->year])]);

    $this->actingAs($this->admin)
        ->post('/lkpj/publish', ['year' => $this->year, 'status' => 'Entah'])
        ->assertSessionHasErrors('status');

    $this->actingAs($this->admin)
        ->post('/lkpj/publish', ['year' => $this->year - 5, 'status' => 'Terbit'])
        ->assertSessionHasErrors('year');
});

test('rekap lkpj sudah tidak tersedia', function () {
    $this->actingAs($this->admin)->get('/rekap/lkpj')->assertNotFound();
});
