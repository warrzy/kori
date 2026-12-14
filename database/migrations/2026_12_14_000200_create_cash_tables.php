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
        Schema::create('cash_registers', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('code', 20);
            $table->string('name', 100);
            $table->string('description', 255)->nullable();
            $table->string('account_code', 8)->default('571')->comment('Compte de trésorerie SYSCOHADA classe 57 (R-CAI-02)');
            $table->char('currency', 3);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'code']); // R-CAI-01
            $table->unique(['company_id', 'id']);   // cible des clés étrangères composites
        });

        Schema::create('cash_register_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cash_register_id');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['cash_register_id', 'user_id']);
            $table->foreign(['company_id', 'cash_register_id'])
                ->references(['company_id', 'id'])->on('cash_registers')->cascadeOnDelete();
        });

        Schema::create('cash_sessions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('cash_register_id');
            $table->unsignedInteger('sequence');
            $table->string('status', 16);
            $table->char('currency', 3);
            $table->uuid('client_reference')->nullable()->comment('Clé d\'idempotence client (R-SES-10)');

            $table->foreignId('opened_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('opened_at');
            $table->bigInteger('opening_amount');
            $table->json('opening_denominations')->nullable();
            $table->bigInteger('opening_reference_amount')->nullable()->comment('Montant compté à la clôture précédente');
            $table->bigInteger('opening_difference')->default(0);
            $table->text('opening_note')->nullable();

            $table->foreignId('closed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->bigInteger('closing_expected_amount')->nullable();
            $table->bigInteger('closing_counted_amount')->nullable();
            $table->json('closing_denominations')->nullable();
            $table->bigInteger('closing_difference')->nullable();
            $table->text('closing_note')->nullable();

            $table->foreignId('validated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->text('validation_note')->nullable();

            $table->timestamps();

            $table->unique(['cash_register_id', 'sequence']);
            $table->unique(['company_id', 'client_reference']);
            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'opened_at']);
            $table->foreign(['company_id', 'cash_register_id'])
                ->references(['company_id', 'id'])->on('cash_registers')->restrictOnDelete();
        });

        // R-SES-01 : au plus une session ouverte par caisse, garanti par la base.
        DB::statement("CREATE UNIQUE INDEX cash_sessions_one_open_per_register ON cash_sessions (cash_register_id) WHERE status = 'open'");

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE cash_sessions ADD CONSTRAINT cash_sessions_status_check CHECK (status IN ('open', 'closed', 'validated'))");
            DB::statement('ALTER TABLE cash_sessions ADD CONSTRAINT cash_sessions_amounts_check CHECK (opening_amount >= 0 AND (closing_counted_amount IS NULL OR closing_counted_amount >= 0))');
            DB::statement("ALTER TABLE cash_registers ADD CONSTRAINT cash_registers_account_check CHECK (account_code ~ '^57[0-9]{0,6}$')");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_sessions');
        Schema::dropIfExists('cash_register_user');
        Schema::dropIfExists('cash_registers');
    }
};
