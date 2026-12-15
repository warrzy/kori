<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Matériel POS (fondations, phase 1) : terminaux, périphériques, événements, ouvertures du tiroir.
 * Établissements et points de vente : LOT 12 (colonnes prévues, nullables).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pos_terminals', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('cash_register_id')->nullable();
            $table->unsignedBigInteger('establishment_id')->nullable()->comment('LOT 12');
            $table->unsignedBigInteger('point_of_sale_id')->nullable()->comment('LOT 12');
            $table->string('name', 100);
            $table->string('serial_number', 100)->nullable();
            $table->string('os', 60)->nullable();
            $table->string('app_version', 30)->nullable();
            $table->string('agent_version', 30)->nullable();
            $table->string('status', 20)->default('pending')->comment('pending, active, suspended, revoked');
            $table->char('activation_code_hash', 64)->nullable()->unique();
            $table->timestamp('activation_expires_at')->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('last_sync_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->json('hardware_config')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'id']);
            $table->index(['company_id', 'status']);
            $table->foreign(['company_id', 'cash_register_id'])->references(['company_id', 'id'])->on('cash_registers')->restrictOnDelete();
        });

        Schema::create('pos_peripherals', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pos_terminal_id');
            $table->string('type', 30);
            $table->string('driver', 40)->comment('virtual, escpos_network, escpos_usb, agent, android_native, browser…');
            $table->string('connection', 20);
            $table->string('name', 100);
            $table->string('model', 100)->nullable();
            $table->string('serial_number', 100)->nullable();
            $table->json('config')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_status_at')->nullable();
            $table->string('last_status', 20)->nullable();
            $table->timestamps();

            $table->foreign(['company_id', 'pos_terminal_id'])->references(['company_id', 'id'])->on('pos_terminals')->cascadeOnDelete();
        });

        Schema::create('pos_terminal_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pos_terminal_id');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 60);
            $table->json('payload')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['pos_terminal_id', 'created_at']);
            $table->foreign(['company_id', 'pos_terminal_id'])->references(['company_id', 'id'])->on('pos_terminals')->cascadeOnDelete();
        });

        // Historique des ouvertures du tiroir-caisse (identification caissier, terminal, session).
        Schema::create('cash_drawer_openings', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('cash_register_id');
            $table->foreignId('cash_session_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('pos_terminal_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('reason', 30)->comment('manual, cash_sale, session_open, session_close, test');
            $table->text('justification')->nullable();
            $table->string('result', 20)->comment('ok, failed, uncertain, unsupported');
            $table->string('error_code', 60)->nullable();
            $table->boolean('simulated')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['company_id', 'created_at']);
            $table->foreign(['company_id', 'cash_register_id'])->references(['company_id', 'id'])->on('cash_registers')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_drawer_openings');
        Schema::dropIfExists('pos_terminal_events');
        Schema::dropIfExists('pos_peripherals');
        Schema::dropIfExists('pos_terminals');
    }
};
