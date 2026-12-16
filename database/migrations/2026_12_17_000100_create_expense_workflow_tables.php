<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_workflow_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained()->cascadeOnDelete();
            // R-WF-01 — seuils en unités mineures (FCFA).
            $table->unsignedBigInteger('tier_one_threshold')->default(10_000);
            $table->unsignedBigInteger('tier_two_threshold')->default(100_000);
            $table->boolean('prevent_self_approval')->default(true);
            $table->boolean('require_justificatif')->default(true);
            $table->timestamps();
        });

        Schema::create('expense_requests', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 32);
            $table->string('status', 32);
            $table->unsignedBigInteger('amount');
            $table->char('currency', 3);
            $table->string('label', 200);
            $table->text('description')->nullable();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('first_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('first_approved_at')->nullable();
            $table->foreignId('second_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('second_approved_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('cash_register_id')->nullable();
            $table->foreignId('cash_movement_id')->nullable();
            $table->foreignId('executed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('executed_at')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'reference']);
            $table->unique(['company_id', 'id']);
            $table->foreign(['company_id', 'cash_register_id'])
                ->references(['company_id', 'id'])->on('cash_registers')->nullOnDelete();
            $table->foreign(['company_id', 'cash_movement_id'])
                ->references(['company_id', 'id'])->on('cash_movements')->nullOnDelete();
        });

        Schema::create('expense_request_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('expense_request_id');
            $table->string('event_type', 40);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('comment')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign(['company_id', 'expense_request_id'])
                ->references(['company_id', 'id'])->on('expense_requests')->cascadeOnDelete();
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('documentable_type');
            $table->unsignedBigInteger('documentable_id');
            $table->string('disk', 32)->default('local');
            $table->string('path', 500);
            $table->string('original_name', 255);
            $table->string('mime', 120);
            $table->unsignedInteger('size');
            $table->char('content_hash', 64);
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'documentable_type', 'documentable_id'], 'documents_documentable_index');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE expense_requests ADD CONSTRAINT expense_requests_status_check CHECK (status IN ('draft', 'submitted', 'pending_second_approval', 'approved', 'rejected', 'executed'))");
            DB::statement('ALTER TABLE expense_requests ADD CONSTRAINT expense_requests_amount_check CHECK (amount > 0)');
            DB::statement("ALTER TABLE expense_request_events ADD CONSTRAINT expense_request_events_type_check CHECK (event_type IN ('created', 'document_added', 'submitted', 'approved', 'rejected', 'executed', 'comment'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
        Schema::dropIfExists('expense_request_events');
        Schema::dropIfExists('expense_requests');
        Schema::dropIfExists('expense_workflow_settings');
    }
};
