<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PdfSignature extends Model
{
    protected $fillable = [
        'vault_file_id',
        'user_signing_key_id',
        'algorithm',
        'document_hash',
        'signature',
        'signed_at',
    ];

    protected function casts(): array
    {
        return [
            'signed_at' => 'datetime',
        ];
    }

    public function vaultFile(): BelongsTo
    {
        return $this->belongsTo(VaultFile::class);
    }

    public function signingKey(): BelongsTo
    {
        return $this->belongsTo(UserSigningKey::class, 'user_signing_key_id');
    }
}
