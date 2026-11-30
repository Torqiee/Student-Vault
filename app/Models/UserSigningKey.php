<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserSigningKey extends Model
{
    protected $fillable = [
        'user_id',
        'public_key',
        'encrypted_private_key',
        'algorithm',
    ];

    protected $hidden = [
        'encrypted_private_key',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pdfSignatures(): HasMany
    {
        return $this->hasMany(PdfSignature::class);
    }
}
