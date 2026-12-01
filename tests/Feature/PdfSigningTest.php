<?php

use App\Models\PdfSignature;
use App\Models\User;
use App\Models\VaultFile;
use App\Services\Vault\FileVaultService;
use App\Services\Vault\PdfSignatureMetadata;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use App\Services\Vault\PdfSignatureVerificationService;

beforeEach(function (): void {
    config()->set('studentvault.encryption.aes.key', base64_encode(str_repeat('a', 32)));
    config()->set('studentvault.encryption.des.key', base64_encode(str_repeat('b', 8)));
    config()->set('studentvault.encryption.rc4.key', base64_encode(str_repeat('c', 16)));
    Storage::fake('local');
});

function minimalPdf(): string
{
    $objects = [
        "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
        "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
        "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] >>\nendobj\n",
    ];

    $pdf = "%PDF-1.4\n";
    $offsets = [];

    foreach ($objects as $object) {
        $offsets[] = strlen($pdf);
        $pdf .= $object;
    }

    $xrefOffset = strlen($pdf);
    $pdf .= "xref\n0 4\n0000000000 65535 f\r\n";

    foreach ($offsets as $offset) {
        $pdf .= sprintf('%010d 00000 n', $offset)."\r\n";
    }

    return $pdf."trailer\n<< /Size 4 /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";
}

function uploadPdf(User $user, string $name = 'thesis.pdf', ?string $content = null): VaultFile
{
    test()->actingAs($user)->post(route('vault.store'), [
        'category' => 'documents',
        'file' => UploadedFile::fake()->createWithContent($name, $content ?? minimalPdf()),
    ])->assertRedirect(route('vault.index'));

    return $user->vaultFiles()->latest('id')->firstOrFail();
}

/**
 * @return array<string, string>
 */
function signatureMetadataFrom(string $pdf): array
{
    preg_match_all('/\/(SV\w+)\s+(?:<([0-9A-F]*)>|(\d+))/', $pdf, $matches, PREG_SET_ORDER);

    return collect($matches)->mapWithKeys(fn (array $match): array => [
        $match[1] => isset($match[3]) && $match[3] !== '' ? $match[3] : hex2bin($match[2]),
    ])->all();
}

it('signs a PDF and embeds the hash, signature, and public key in its metadata', function (): void {
    $user = User::factory()->create();
    $originalPdf = minimalPdf();
    $vaultFile = uploadPdf($user, content: $originalPdf);
    $previousStoredName = $vaultFile->stored_name;

    $this->actingAs($user)->post(route('vault.sign', $vaultFile))
        ->assertRedirect(route('vault.show', $vaultFile))
        ->assertSessionHas('success');

    $vaultFile->refresh();
    $signature = PdfSignature::query()->whereBelongsTo($vaultFile)->sole();
    $signedPdf = app(FileVaultService::class)->decrypt($vaultFile);
    $metadata = signatureMetadataFrom($signedPdf);
    $publicKey = $user->signingKey->public_key;

    expect($signedPdf)->toStartWith($originalPdf)
        ->and($signature->document_hash)->toBe(hash('sha256', $originalPdf))
        ->and($metadata[PdfSignatureMetadata::HASH_KEY])->toBe($signature->document_hash)
        ->and($metadata[PdfSignatureMetadata::PUBLIC_KEY_KEY])->toBe($publicKey)
        ->and((int) $metadata[PdfSignatureMetadata::SIGNED_LENGTH_KEY])->toBe(strlen($originalPdf))
        ->and($metadata[PdfSignatureMetadata::SIGNATURE_KEY])->toBe(base64_decode($signature->signature))
        ->and(openssl_verify($originalPdf, $metadata[PdfSignatureMetadata::SIGNATURE_KEY], $publicKey, OPENSSL_ALGO_SHA256))->toBe(1)
        ->and($signedPdf)->not->toContain('PRIVATE KEY')
        ->and($vaultFile->original_hash)->toBe(hash('sha256', $signedPdf));

    Storage::disk('local')->assertMissing('vault/'.$previousStoredName);
    Storage::disk('local')->assertExists('vault/'.$vaultFile->stored_name);

    $this->actingAs($user)->get(route('vault.download', $vaultFile))->assertOk()
        ->assertStreamedContent($signedPdf);
});

it('shows the sign button only for unsigned PDFs owned by the user', function (): void {
    $user = User::factory()->create();
    $vaultFile = uploadPdf($user);

    $this->actingAs($user)->get(route('vault.show', $vaultFile))
        ->assertOk()
        ->assertSee(route('vault.sign', $vaultFile))
        ->assertSee('Not signed');

    $this->actingAs($user)->post(route('vault.sign', $vaultFile));

    $this->actingAs($user)->get(route('vault.show', $vaultFile))
        ->assertOk()
        ->assertDontSee(route('vault.sign', $vaultFile))
        ->assertSee('Valid');
});

it('does not sign the same PDF twice', function (): void {
    $user = User::factory()->create();
    $vaultFile = uploadPdf($user);

    $this->actingAs($user)->post(route('vault.sign', $vaultFile));
    $storedNameAfterFirstSign = $vaultFile->refresh()->stored_name;

    $this->actingAs($user)->from(route('vault.show', $vaultFile))->post(route('vault.sign', $vaultFile))
        ->assertRedirect(route('vault.show', $vaultFile))
        ->assertSessionHasErrors('file');

    expect(PdfSignature::query()->whereBelongsTo($vaultFile)->count())->toBe(1)
        ->and($vaultFile->refresh()->stored_name)->toBe($storedNameAfterFirstSign);
});

it('forbids other users and guests from signing or viewing a PDF', function (): void {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $vaultFile = uploadPdf($owner);
    $storedName = $vaultFile->stored_name;
    auth()->guard('web')->logout();

    $this->post(route('vault.sign', $vaultFile))->assertRedirect(route('login'));
    $this->actingAs($intruder)->post(route('vault.sign', $vaultFile))->assertForbidden();
    $this->actingAs($intruder)->get(route('vault.show', $vaultFile))->assertForbidden();

    expect(PdfSignature::query()->count())->toBe(0)
        ->and($intruder->signingKey()->exists())->toBeFalse()
        ->and($vaultFile->refresh()->stored_name)->toBe($storedName);
});

it('rejects signing files that are not PDFs', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('vault.store'), [
        'category' => 'documents',
        'file' => UploadedFile::fake()->createWithContent('notes.txt', 'plain text notes'),
    ]);
    $vaultFile = $user->vaultFiles()->sole();

    $this->actingAs($user)->post(route('vault.sign', $vaultFile))->assertStatus(422);

    $this->actingAs($user)->get(route('vault.show', $vaultFile))
        ->assertOk()
        ->assertDontSee(route('vault.sign', $vaultFile));

    expect(PdfSignature::query()->count())->toBe(0);
});


it('extracts signature metadata embedded in a signed PDF', function (): void {
    $user = User::factory()->create();
    $originalPdf = minimalPdf();
    $vaultFile = uploadPdf($user, content: $originalPdf);

    $this->actingAs($user)
        ->post(route('vault.sign', $vaultFile))
        ->assertRedirect(route('vault.show', $vaultFile));

    $signedPdf = app(FileVaultService::class)->decrypt($vaultFile->refresh());

    $metadata = app(PdfSignatureMetadata::class)->extract($signedPdf);

    expect($metadata)->not->toBeNull()
        ->and($metadata['hash'])->toBe(hash('sha256', $originalPdf))
        ->and($metadata['signed_length'])->toBe(strlen($originalPdf))
        ->and($metadata['algorithm'])->toBe('RSA-SHA256')
        ->and($metadata['public_key'])->toBe($user->fresh()->signingKey->public_key)
        ->and(openssl_verify(
            substr($signedPdf, 0, $metadata['signed_length']),
            $metadata['signature'],
            $metadata['public_key'],
            OPENSSL_ALGO_SHA256
        ))->toBe(1);
});

it('returns null when extracting metadata from an unsigned PDF', function (): void {
    $metadata = app(PdfSignatureMetadata::class)->extract(minimalPdf());

    expect($metadata)->toBeNull();
});


it('verifies an original signed PDF as valid', function (): void {
    $user = User::factory()->create();
    $vaultFile = uploadPdf($user);

    $this->actingAs($user)
        ->post(route('vault.sign', $vaultFile))
        ->assertRedirect(route('vault.show', $vaultFile))
        ->assertSessionHas('success');

    $signedPdf = app(FileVaultService::class)
        ->decrypt($vaultFile->refresh());

    $result = app(PdfSignatureVerificationService::class)
        ->verify($vaultFile, $signedPdf);

    expect($result['status'])->toBe('valid')
        ->and($result['message'])->toBe(
            'Signature and document integrity verified.'
        )
        ->and($result['signed_at'])->not->toBeNull();
});

it('verifies a modified signed PDF as invalid', function (): void {
    $user = User::factory()->create();
    $vaultFile = uploadPdf($user);

    $this->actingAs($user)
        ->post(route('vault.sign', $vaultFile))
        ->assertRedirect(route('vault.show', $vaultFile));

    $signedPdf = app(FileVaultService::class)
        ->decrypt($vaultFile->refresh());

    // Change the original PDF content without changing its length.
    $tamperedPdf = str_replace(
        '/Count 1',
        '/Count 2',
        $signedPdf
    );

    expect($tamperedPdf)->not->toBe($signedPdf);

    $result = app(PdfSignatureVerificationService::class)
        ->verify($vaultFile, $tamperedPdf);

    expect($result['status'])->toBe('invalid')
        ->and($result['signed_at'])->toBeNull();
});

it('reports an unsigned PDF as not signed', function (): void {
    $user = User::factory()->create();
    $vaultFile = uploadPdf($user);

    $result = app(PdfSignatureVerificationService::class)
        ->verify($vaultFile, minimalPdf());

    expect($result['status'])->toBe('not_signed')
        ->and($result['message'])->toBe(
            'This PDF has not been signed.'
        )
        ->and($result['signed_at'])->toBeNull();
});


it('denies another user from viewing or signing an already signed PDF', function (): void {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();

    $vaultFile = uploadPdf($owner);

    // Owner signs the PDF.
    $this->actingAs($owner)
        ->post(route('vault.sign', $vaultFile))
        ->assertRedirect(route('vault.show', $vaultFile))
        ->assertSessionHas('success');

    expect(PdfSignature::query()->whereBelongsTo($vaultFile)->count())
        ->toBe(1);

    // Another user must not view or sign the owner's PDF.
    $this->actingAs($intruder)
        ->get(route('vault.show', $vaultFile))
        ->assertForbidden();

    $this->actingAs($intruder)
        ->post(route('vault.sign', $vaultFile))
        ->assertForbidden();

    // The original signature must remain unchanged.
    expect(PdfSignature::query()->whereBelongsTo($vaultFile)->count())
        ->toBe(1);
});


it('shows invalid status when a signed PDF ciphertext is tampered with', function (): void {
    $user = User::factory()->create();
    $vaultFile = uploadPdf($user);

    // Owner signs the PDF.
    $this->actingAs($user)
        ->post(route('vault.sign', $vaultFile))
        ->assertRedirect(route('vault.show', $vaultFile));

    $vaultFile->refresh();

    // Corrupt the encrypted file in private storage.
    $path = 'vault/'.$vaultFile->stored_name;

    $ciphertext = Storage::disk('local')->get($path);

    Storage::disk('local')->put(
        $path,
        $ciphertext.'tampered'
    );

    // The detail page must report an invalid signature.
    $this->actingAs($user)
        ->get(route('vault.show', $vaultFile))
        ->assertOk()
        ->assertSee('Invalid')
        ->assertSee('Unable to verify this PDF');
});


it('rejects data appended after the signed PDF metadata', function (): void {
    $user = User::factory()->create();
    $vaultFile = uploadPdf($user);

    $this->actingAs($user)
        ->post(route('vault.sign', $vaultFile))
        ->assertRedirect(route('vault.show', $vaultFile));

    $signedPdf = app(FileVaultService::class)
        ->decrypt($vaultFile->refresh());

    // Simulate an additional revision appended after signing.
    $modifiedPdf = $signedPdf."\n% Additional unauthorized revision\n";

    $result = app(PdfSignatureVerificationService::class)
        ->verify($vaultFile, $modifiedPdf);

    expect($result['status'])->toBe('invalid');
});
