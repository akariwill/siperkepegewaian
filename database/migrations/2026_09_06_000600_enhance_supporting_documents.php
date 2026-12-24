<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proposal_documents', function (Blueprint $table): void {
            $table->text('description')->nullable()->after('label');
        });

        Schema::table('proposal_requirements', function (Blueprint $table): void {
            $table->boolean('is_active')->default(true)->after('sort_order')->index();
        });
    }

    public function down(): void
    {
        Schema::table('proposal_requirements', function (Blueprint $table): void {
            $table->dropIndex(['is_active']);
            $table->dropColumn('is_active');
        });

        Schema::table('proposal_documents', function (Blueprint $table): void {
            $table->dropColumn('description');
        });
    }
};
