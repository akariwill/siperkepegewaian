<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proposal_types', function (Blueprint $table): void {
            $table->boolean('requires_letter')->default(false)->after('requires_approval');
            $table->boolean('requires_forwarding')->default(false)->after('requires_letter');
            $table->boolean('requires_external_result')->default(false)->after('requires_forwarding');
        });

        Schema::table('proposals', function (Blueprint $table): void {
            $table->foreignId('origin_work_unit_id')->nullable()->after('proposal_type_id')->constrained('work_units')->nullOnDelete();
            $table->foreignId('handler_id')->nullable()->after('origin_work_unit_id')->constrained('users')->nullOnDelete();
            $table->text('processing_note')->nullable()->after('description');
            $table->text('result_summary')->nullable()->after('processing_note');
        });

        Schema::table('proposal_status_histories', function (Blueprint $table): void {
            $table->string('actor_role', 50)->nullable()->after('changed_by');
            $table->string('actor_position')->nullable()->after('actor_role');
            $table->string('actor_capacity')->nullable()->after('actor_position');
            $table->string('legal_basis')->nullable()->after('actor_capacity');
            $table->foreignId('authority_assignment_id')->nullable()->after('legal_basis')->constrained('authority_assignments')->nullOnDelete();
        });

        Schema::table('approvals', function (Blueprint $table): void {
            $table->string('official_name')->nullable()->after('decided_by');
            $table->string('official_position')->nullable()->after('official_name');
            $table->string('capacity')->nullable()->after('official_position');
            $table->string('legal_basis')->nullable()->after('capacity');
            $table->string('approval_document_path')->nullable()->after('note');
        });

        Schema::table('letters', function (Blueprint $table): void {
            $table->date('letter_date')->nullable()->after('number');
            $table->string('letter_type')->nullable()->after('letter_date');
            $table->foreignId('authority_assignment_id')->nullable()->after('finalized_by')->constrained('authority_assignments')->nullOnDelete();
            $table->string('signer_name')->nullable()->after('authority_assignment_id');
            $table->string('signer_position')->nullable()->after('signer_name');
            $table->string('signer_capacity')->nullable()->after('signer_position');
            $table->string('signer_legal_basis')->nullable()->after('signer_capacity');
        });

        Schema::table('performance_assessments', function (Blueprint $table): void {
            $table->foreignId('assessor_employee_id')->nullable()->after('employee_id')->constrained('employees')->nullOnDelete();
            $table->string('assessor_name')->nullable()->after('assessor_employee_id');
            $table->date('assessment_date')->nullable()->after('assessment_year');
            $table->string('position_snapshot')->nullable()->after('predicate');
            $table->string('work_unit_snapshot')->nullable()->after('position_snapshot');
        });

        Schema::create('proposal_forwardings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proposal_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('destination_institution');
            $table->dateTime('forwarded_at');
            $table->string('reference_number')->nullable();
            $table->foreignId('handler_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->string('document_path')->nullable();
            $table->timestamps();
        });

        Schema::create('proposal_results', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proposal_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('result_status');
            $table->date('result_date');
            $table->string('reference_number')->nullable();
            $table->text('notes')->nullable();
            $table->string('document_path')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('promotion_periods', function (Blueprint $table): void {
            $table->id();
            $table->unsignedTinyInteger('month_number')->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_periods');
        Schema::dropIfExists('proposal_results');
        Schema::dropIfExists('proposal_forwardings');

        Schema::table('performance_assessments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('assessor_employee_id');
            $table->dropColumn(['assessor_name', 'assessment_date', 'position_snapshot', 'work_unit_snapshot']);
        });

        Schema::table('letters', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('authority_assignment_id');
            $table->dropColumn(['letter_date', 'letter_type', 'signer_name', 'signer_position', 'signer_capacity', 'signer_legal_basis']);
        });

        Schema::table('approvals', function (Blueprint $table): void {
            $table->dropColumn(['official_name', 'official_position', 'capacity', 'legal_basis', 'approval_document_path']);
        });

        Schema::table('proposal_status_histories', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('authority_assignment_id');
            $table->dropColumn(['actor_role', 'actor_position', 'actor_capacity', 'legal_basis']);
        });

        Schema::table('proposals', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('origin_work_unit_id');
            $table->dropConstrainedForeignId('handler_id');
            $table->dropColumn(['processing_note', 'result_summary']);
        });

        Schema::table('proposal_types', function (Blueprint $table): void {
            $table->dropColumn(['requires_letter', 'requires_forwarding', 'requires_external_result']);
        });
    }
};
