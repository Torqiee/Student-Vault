<?php

use App\Models\User;
use App\Models\UserSigningKey;
use App\Services\Encryption\UserSigningKeyService;
use Illuminate\Support\Facades\Crypt;

it('creates and encrypts an RSA signing key pair for a user', function (): void {
    $user = User::factory()->create();

    $signingKey = app(UserSigningKeyService::class)->getOrCreateFor($user);

    $this->assertModelExists($signingKey);

    expect($signingKey->algorithm)->toBe('RSA-SHA256')
        ->and($signingKey->public_key)->toStartWith('-----BEGIN PUBLIC KEY-----')
        ->and($signingKey->encrypted_private_key)->not->toStartWith('-----BEGIN')
        ->and(Crypt::decryptString($signingKey->encrypted_private_key))
        ->toStartWith('-----BEGIN PRIVATE KEY-----')
        ->and($signingKey->toArray())->not->toHaveKey('encrypted_private_key');
});

it('returns the existing signing key for the same user', function (): void {
    $user = User::factory()->create();

    $service = app(UserSigningKeyService::class);
    $firstKey = $service->getOrCreateFor($user);
    $secondKey = $service->getOrCreateFor($user);

    expect($secondKey->id)->toBe($firstKey->id)
        ->and(UserSigningKey::query()->whereBelongsTo($user)->count())->toBe(1);
});
