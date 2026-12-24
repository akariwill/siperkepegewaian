<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('letter_document_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('letter_id')->constrained('letters')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('kind', 20);
            $table->string('template_code', 100)->nullable();
            $table->string('template_hash', 64)->nullable();
            $table->string('path')->unique();
            $table->string('original_name');
            $table->string('sha256', 64);
            $table->json('metadata')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['letter_id', 'version']);
        });
    }
    public function down(): void { Schema::dropIfExists('letter_document_versions'); }
};
