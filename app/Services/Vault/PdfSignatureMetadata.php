<?php

namespace App\Services\Vault;

use RuntimeException;

/**
 * Writes StudentVault signature metadata into a PDF using an incremental update.
 *
 * The original PDF bytes are kept untouched; a new Info dictionary and trailer are
 * appended after them. The signed byte length is stored so verification can hash
 * exactly the bytes that were signed.
 */
class PdfSignatureMetadata
{
    public const SIGNATURE_KEY = 'SVSignature';

    public const HASH_KEY = 'SVDocumentHash';

    public const PUBLIC_KEY_KEY = 'SVPublicKey';

    public const ALGORITHM_KEY = 'SVSignatureAlgorithm';

    public const SIGNED_LENGTH_KEY = 'SVSignedLength';

    public const SIGNED_AT_KEY = 'SVSignedAt';

    public function isPdf(string $contents): bool
    {
        return str_contains(substr($contents, 0, 1024), '%PDF-');
    }

    /**
     * @param  array{hash: string, signature: string, public_key: string, algorithm: string, signed_at: string}  $metadata
     */
    public function embed(string $pdf, array $metadata): string
    {
        if (! $this->isPdf($pdf)) {
            throw new RuntimeException('File is not a PDF document.');
        }

        $trailer = $this->readLastTrailer($pdf);

        if (preg_match('/\/Encrypt\b/', $trailer['dictionary'])) {
            throw new RuntimeException('Encrypted PDF documents cannot be signed.');
        }

        $signedLength = strlen($pdf);
        $separator = str_ends_with($pdf, "\n") || str_ends_with($pdf, "\r") ? '' : "\n";
        $infoObjectNumber = $trailer['size'];
        $infoOffset = $signedLength + strlen($separator);

        $infoObject = $infoObjectNumber." 0 obj\n<<\n"
            .'/Producer (StudentVault)'."\n"
            .'/'.self::ALGORITHM_KEY.' '.$this->hexString($metadata['algorithm'])."\n"
            .'/'.self::HASH_KEY.' '.$this->hexString($metadata['hash'])."\n"
            .'/'.self::SIGNATURE_KEY.' '.$this->hexString($metadata['signature'])."\n"
            .'/'.self::PUBLIC_KEY_KEY.' '.$this->hexString($metadata['public_key'])."\n"
            .'/'.self::SIGNED_AT_KEY.' '.$this->hexString($metadata['signed_at'])."\n"
            .'/'.self::SIGNED_LENGTH_KEY.' '.$signedLength."\n"
            .">>\nendobj\n";

        $xrefOffset = $infoOffset + strlen($infoObject);

        $trailerEntries = '/Size '.($infoObjectNumber + 1)
            .' /Root '.$trailer['root']
            .' /Info '.$infoObjectNumber.' 0 R'
            .' /Prev '.$trailer['offset'];

        if ($trailer['id'] !== null) {
            $trailerEntries .= ' /ID ['.$trailer['id'].']';
        }

        $increment = $infoObject
            ."xref\n"
            .$infoObjectNumber." 1\n"
            .sprintf('%010d 00000 n', $infoOffset)."\r\n"
            ."trailer\n<< ".$trailerEntries." >>\n"
            ."startxref\n".$xrefOffset."\n%%EOF\n";

        return $pdf.$separator.$increment;
    }

    /**
     * @return array{offset: int, dictionary: string, size: int, root: string, id: ?string}
     */
    private function readLastTrailer(string $pdf): array
    {
        $tail = substr($pdf, -2048);

        if (! preg_match_all('/startxref\s+(\d+)/', $tail, $matches) || $matches[1] === []) {
            throw new RuntimeException('PDF cross-reference offset not found.');
        }

        $offset = (int) end($matches[1]);

        if ($offset <= 0 || $offset >= strlen($pdf)) {
            throw new RuntimeException('PDF cross-reference offset is invalid.');
        }

        $section = substr($pdf, $offset);

        if (str_starts_with($section, 'xref')) {
            $trailerStart = strpos($section, 'trailer');
            $trailerEnd = $trailerStart === false ? false : strpos($section, 'startxref', $trailerStart);

            if ($trailerStart === false || $trailerEnd === false) {
                throw new RuntimeException('PDF trailer not found.');
            }

            $dictionary = substr($section, $trailerStart, $trailerEnd - $trailerStart);
        } elseif (preg_match('/^\d+\s+\d+\s+obj\b/', $section)) {
            $streamStart = strpos($section, 'stream');

            if ($streamStart === false) {
                throw new RuntimeException('PDF cross-reference stream not found.');
            }

            $dictionary = substr($section, 0, $streamStart);
        } else {
            throw new RuntimeException('PDF cross-reference section is invalid.');
        }

        if (! preg_match('/\/Size\s+(\d+)/', $dictionary, $sizeMatch)) {
            throw new RuntimeException('PDF trailer size not found.');
        }

        if (! preg_match('/\/Root\s+(\d+\s+\d+\s+R)/', $dictionary, $rootMatch)) {
            throw new RuntimeException('PDF document catalog not found.');
        }

        $id = preg_match('/\/ID\s*\[\s*(<[0-9A-Fa-f\s]*>\s*<[0-9A-Fa-f\s]*>)\s*\]/', $dictionary, $idMatch)
            ? $idMatch[1]
            : null;

        return [
            'offset' => $offset,
            'dictionary' => $dictionary,
            'size' => (int) $sizeMatch[1],
            'root' => preg_replace('/\s+/', ' ', $rootMatch[1]),
            'id' => $id,
        ];
    }

    private function hexString(string $value): string
    {
        return '<'.strtoupper(bin2hex($value)).'>';
    }
}
