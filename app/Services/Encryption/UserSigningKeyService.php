<?php

namespace App\Services\Encryption;

use App\Models\User;
use App\Models\UserSigningKey;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class UserSigningKeyService
{
    public function getOrCreateFor(User $user): UserSigningKey
    {
        return DB::transaction(function () use ($user): UserSigningKey {
            $lockedUser = User::query()
                ->whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $existingKey = $lockedUser->signingKey;

            if ($existingKey) {
                return $existingKey;
            }

            $keyPair = openssl_pkey_new([
                'private_key_type' => OPENSSL_KEYTYPE_RSA,
                'private_key_bits' => 2048,
            ]);

            if ($keyPair === false) {
                throw new RuntimeException('Unable to generate RSA signing key pair.');
            }

            $privateKey = '';

            if (! openssl_pkey_export($keyPair, $privateKey)) {
                throw new RuntimeException('Unable to export RSA signing private key.');
            }

            $details = openssl_pkey_get_details($keyPair);

            if ($details === false || ! isset($details['key'])) {
                throw new RuntimeException('Unable to retrieve RSA signing public key.');
            }

            return $lockedUser->signingKey()->create([
                'public_key' => $details['key'],
                'encrypted_private_key' => Crypt::encryptString($privateKey),
                'algorithm' => 'RSA-SHA256',
            ]);
        });
    }
}
