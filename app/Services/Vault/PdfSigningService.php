<?php

namespace App\Services\Vault;

use App\Models\PdfSignature;
use App\Models\User;
use App\Models\VaultFile;
use App\Services\Encryption\UserSigningKeyService;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PdfSigningService
{
    public function __construct(
        private FileVaultService $fileVaultService,
        private UserSigningKeyService $userSigningKeyService,
        private PdfSignatureMetadata $pdfSignatureMetadata
    ) {}

    /**
     * Sign a PDF owned by the user and embed the signature metadata in the PDF.
     *
     * The SHA-256 hash covers the PDF bytes before the metadata is appended; the signed
     * length is stored in the metadata so the signed bytes can be hashed again later.
     */
    public function sign(VaultFile $vaultFile, User $user): PdfSignature
    {
        if ($vaultFile->user_id !== $user->id) {
            throw new RuntimeException('Only the file owner can sign this PDF.');
        }

        if (! $vaultFile->isPdf()) {
            throw new RuntimeException('Only PDF files can be signed.');
        }

        $signingKey = $this->userSigningKeyService->getOrCreateFor($user);

        return DB::transaction(function () use ($vaultFile, $signingKey): PdfSignature {
            $lockedFile = VaultFile::query()->whereKey($vaultFile->id)->lockForUpdate()->firstOrFail();

            if ($lockedFile->pdfSignature()->exists()) {
                throw new RuntimeException('This PDF has already been signed.');
            }

            $pdf = $this->fileVaultService->decrypt($lockedFile);

            if (! $this->pdfSignatureMetadata->isPdf($pdf)) {
                throw new RuntimeException('File is not a PDF document.');
            }

            $documentHash = hash('sha256', $pdf);
            $signature = $this->signDocument($pdf, $signingKey->encrypted_private_key);
            $signedAt = now();

            $signedPdf = $this->pdfSignatureMetadata->embed($pdf, [
                'hash' => $documentHash,
                'signature' => $signature,
                'public_key' => $signingKey->public_key,
                'algorithm' => $signingKey->algorithm,
                'signed_at' => $signedAt->toIso8601String(),
            ]);

            unset($pdf);

            $this->fileVaultService->replaceContents($lockedFile, $signedPdf);

            return $lockedFile->pdfSignature()->create([
                'user_signing_key_id' => $signingKey->id,
                'algorithm' => $signingKey->algorithm,
                'document_hash' => $documentHash,
                'signature' => base64_encode($signature),
                'signed_at' => $signedAt,
            ]);
        });
    }

    private function signDocument(string $pdf, string $encryptedPrivateKey): string
    {
        $privateKey = openssl_pkey_get_private(Crypt::decryptString($encryptedPrivateKey));

        if ($privateKey === false) {
            throw new RuntimeException('Unable to load signing key.');
        }

        $signature = '';

        if (! openssl_sign($pdf, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Unable to sign PDF.');
        }

        return $signature;
    }
}
