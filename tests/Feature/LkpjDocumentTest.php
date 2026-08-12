<?php

use App\Models\Agency;
use App\Models\LkpjDocument;
use App\Models\SystemSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');

    $this->agency = Agency::create(['name' => 'Dinas Pendidikan dan Kebudayaan']);
    $this->user = userWithRole('User', $this->agency);
});

function unggahLkpj(string $jenis, string $nama = 'dokumen.pdf'): array
{
    return [
        'jenis' => $jenis,
        'file' => UploadedFile::fake()->create($nama, 100, 'application/pdf'),
    ];
}

test('skpd dapat mengunggah dua dokumen secara terpisah', function () {
    $this->actingAs($this->user)->post('/lkpj/store', unggahLkpj('lkpj'));

    $document = LkpjDocument::first();
    expect($document->file_lkpj)->not->toBeNull()
        ->and($document->file_rekomendasi)->toBeNull();

    $this->actingAs($this->user)->post('/lkpj/store', unggahLkpj('rekomendasi'));

    $document->refresh();
    expect($document->file_rekomendasi)->not->toBeNull();
    Storage::disk('local')->assertExists($document->file_lkpj);
    Storage::disk('local')->assertExists($document->file_rekomendasi);
    expect(LkpjDocument::count())->toBe(1);
});

test('halaman lkpj dapat dirender sebelum dan sesudah ada dokumen', function () {
    $this->actingAs($this->user)->get('/lkpj')->assertOk()->assertSee('Belum diunggah');

    $this->actingAs($this->user)->post('/lkpj/store', unggahLkpj('lkpj'));

    $this->actingAs($this->user)->get('/lkpj')->assertOk()->assertSee('Sudah diunggah');
});

test('unggah ulang mengganti berkas lama', function () {
    $this->actingAs($this->user)->post('/lkpj/store', unggahLkpj('lkpj'));
    $pathAwal = LkpjDocument::first()->file_lkpj;

    $this->actingAs($this->user)->post('/lkpj/store', unggahLkpj('lkpj', 'dokumen-baru.pdf'));

    Storage::disk('local')->assertExists(LkpjDocument::first()->file_lkpj);
    expect(Storage::disk('local')->allFiles('lkpj'))->toHaveCount(1)
        ->and(LkpjDocument::first()->file_lkpj)->toBe($pathAwal);
});

test('berkas selain pdf ditolak', function () {
    $this->actingAs($this->user)
        ->post('/lkpj/store', [
            'jenis' => 'lkpj',
            'file' => UploadedFile::fake()->create('dokumen.docx', 100),
        ])
        ->assertSessionHasErrors('file');

    expect(LkpjDocument::count())->toBe(0);
});

test('berkas melebihi batas ukuran ditolak', function () {
    $this->actingAs($this->user)
        ->post('/lkpj/store', [
            'jenis' => 'lkpj',
            'file' => UploadedFile::fake()->create('dokumen.pdf', config('upload.max_size_kb') + 1, 'application/pdf'),
        ])
        ->assertSessionHasErrors('file');

    expect(LkpjDocument::count())->toBe(0);
});

test('menghapus dokumen mengosongkan slot dan menghapus berkas', function () {
    $this->actingAs($this->user)->post('/lkpj/store', unggahLkpj('lkpj'));
    $document = LkpjDocument::first();
    $path = $document->file_lkpj;

    $this->actingAs($this->user)
        ->from('/lkpj')
        ->get('/lkpj/delete/' . $document->id . '/lkpj')
        ->assertRedirect('/lkpj');

    expect($document->fresh()->file_lkpj)->toBeNull();
    Storage::disk('local')->assertMissing($path);
});

test('skpd lain tidak dapat menghapus maupun mengunduh dokumen', function () {
    $this->actingAs($this->user)->post('/lkpj/store', unggahLkpj('lkpj'));
    $document = LkpjDocument::first();

    $agencyLain = Agency::create(['name' => 'Dinas Kesehatan']);
    $userLain = userWithRole('User', $agencyLain);

    $this->actingAs($userLain)->get('/lkpj/delete/' . $document->id . '/lkpj')->assertForbidden();
    $this->actingAs($userLain)->get(route('lkpj.file.download', [$document->id, 'lkpj']))->assertForbidden();
});

test('super admin dapat mengunduh dokumen skpd mana pun', function () {
    $this->actingAs($this->user)->post('/lkpj/store', unggahLkpj('lkpj'));
    $document = LkpjDocument::first();

    $admin = userWithRole('Super Admin');

    $this->actingAs($admin)
        ->get(route('lkpj.file.download', [$document->id, 'lkpj']))
        ->assertOk();
});

test('unggahan ditolak saat lkpj dikunci', function () {
    SystemSetting::create(['key' => 'lkpj_lock_status', 'value' => 'Locked']);

    $this->actingAs($this->user)->from('/lkpj')->post('/lkpj/store', unggahLkpj('lkpj'))->assertRedirect('/lkpj');

    expect(LkpjDocument::count())->toBe(0);
});

test('kunci lkpj tidak memengaruhi spm dan sebaliknya', function () {
    SystemSetting::create(['key' => 'spm_lock_status', 'value' => 'Locked']);

    $this->actingAs($this->user)->post('/lkpj/store', unggahLkpj('lkpj'));

    expect(LkpjDocument::count())->toBe(1);
});

test('role apip tidak dapat mengakses halaman lkpj', function () {
    $apip = userWithRole('APIP');

    $this->actingAs($apip)->get('/lkpj')->assertForbidden();
});

test('super admin dapat membuka rekap lkpj', function () {
    $admin = userWithRole('Super Admin');

    $this->actingAs($admin)->get('/rekap/lkpj')->assertOk();
});
