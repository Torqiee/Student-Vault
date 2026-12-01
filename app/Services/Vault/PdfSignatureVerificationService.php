<?php

namespace App\Services\Vault;

use App\Models\VaultFile;
use RuntimeException;

class PdfSignatureVerificationService
{
    public function __construct(
        private PdfSignatureMetadata $metadata
    ) {}

    /**
     * @return array{
     *     status: 'valid'|'invalid'|'not_signed',
     *     message: string,
     *     signed_at: ?string
     * }
     */
    public function verify(VaultFile $vaultFile, string $pdf): array
    {
        $databaseSignature = $vaultFile
            ->pdfSignature()
            ->with('signingKey')
            ->first();

        try {
            $metadata = $this->metadata->extract($pdf);
        } catch (RuntimeException) {
            return $this->invalid();
        }

        // No signature metadata and no database record means unsigned.
        if ($metadata === null) {
            return $databaseSignature
                ? $this->invalid()
                : $this->notSigned();
        }

        // Metadata without a trusted database record is not accepted.
        if ($databaseSignature === null) {
            return $this->invalid();
        }

        $ownerKey = $databaseSignature->signingKey;

        if (
            $ownerKey === null ||
            (int) $ownerKey->user_id !== (int) $vaultFile->user_id
        ) {
            return $this->invalid();
        }

        // Only the signing algorithm used by StudentVault is accepted.
        if (
            $metadata['algorithm'] !== 'RSA-SHA256' ||
            $databaseSignature->algorithm !== 'RSA-SHA256'
        ) {
            return $this->invalid();
        }

        // Validate the SHA-256 hash format.
        if (! preg_match('/\A[a-f0-9]{64}\z/i', $metadata['hash'])) {
            return $this->invalid();
        }

        // The signed length must point inside the PDF.
        if (
            $metadata['signed_length'] <= 0 ||
            $metadata['signed_length'] > strlen($pdf)
        ) {
            return $this->invalid();
        }

        // Compare the embedded hash with the database record.
        if (! hash_equals(
            $databaseSignature->document_hash,
            $metadata['hash']
        )) {
            return $this->invalid();
        }

        // The embedded public key must belong to the file owner.
        if (! hash_equals(
            trim($ownerKey->public_key),
            trim($metadata['public_key'])
        )) {
            return $this->invalid();
        }

        // Compare the embedded signature with the database record.
        $storedSignature = base64_decode(
            $databaseSignature->signature,
            true
        );

        if (
            $storedSignature === false ||
            ! hash_equals($storedSignature, $metadata['signature'])
        ) {
            return $this->invalid();
        }

        // Hash only the original bytes that were signed.
        $signedContent = substr(
            $pdf,
            0,
            $metadata['signed_length']
        );

        $calculatedHash = hash('sha256', $signedContent);

        if (! hash_equals($metadata['hash'], $calculatedHash)) {
            return $this->invalid();
        }


        // Rebuild the expected signed PDF from the original signed bytes
        // and extracted metadata. This detects extra bytes or revisions
        // appended after the StudentVault signature metadata.
        try {
            $expectedPdf = $this->metadata->embed($signedContent, [
                'hash' => $metadata['hash'],
                'signature' => $metadata['signature'],
                'public_key' => $metadata['public_key'],
                'algorithm' => $metadata['algorithm'],
                'signed_at' => $metadata['signed_at'],
            ]);
        } catch (RuntimeException) {
            return $this->invalid();
        }

        if (! hash_equals(
            hash('sha256', $expectedPdf),
            hash('sha256', $pdf)
        )) {
            return $this->invalid();
        }


        // Load the trusted public key.
        $publicKey = openssl_pkey_get_public(
            $metadata['public_key']
        );

        if ($publicKey === false) {
            return $this->invalid();
        }

        // Verify the RSA-SHA256 digital signature.
        $verificationResult = openssl_verify(
            $signedContent,
            $metadata['signature'],
            $publicKey,
            OPENSSL_ALGO_SHA256
        );

        if ($verificationResult !== 1) {
            return $this->invalid();
        }

        return [
            'status' => 'valid',
            'message' => 'Signature and document integrity verified.',
            'signed_at' => $databaseSignature->signed_at?->toIso8601String(),
        ];
    }

    private function invalid(): array
    {
        return [
            'status' => 'invalid',
            'message' => 'Signature is invalid or the document has been modified.',
            'signed_at' => null,
        ];
    }

    private function notSigned(): array
    {
        return [
            'status' => 'not_signed',
            'message' => 'This PDF has not been signed.',
            'signed_at' => null,
        ];
    }
}
