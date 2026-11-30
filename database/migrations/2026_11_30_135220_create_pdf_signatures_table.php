<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pdf_signatures', function (Blueprint $table) {
            $table->id();

            $table->foreignId('vault_file_id')
                ->unique()
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('user_signing_key_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('algorithm', 50)->default('RSA-SHA256');
            $table->string('document_hash', 64);
            $table->longText('signature');
            $table->timestamp('signed_at');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pdf_signatures');
    }
};
