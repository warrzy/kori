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
        Schema::table('cash_registers', function (Blueprint $table) {
            $table->bigInteger('cash_ceiling')->nullable()->after('is_active')->comment('Plafond espèces (R-MOV-10)');
            $table->bigInteger('cash_alert_threshold')->nullable()->after('cash_ceiling')->comment('Seuil d\'alerte espèces (R-MOV-10)');
        });

        Schema::create('movement_categories', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('code', 20);
            $table->string('name', 120);
            $table->string('direction', 16)->default('both'); // inflow | outflow | both
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'code']);
            $table->unique(['company_id', 'id']);
        });

        Schema::create('parties', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('type', 16); // customer | supplier | other
            $table->string('name', 160);
            $table->string('reference', 40)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email', 160)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['company_id', 'type', 'name']);
            $table->unique(['company_id', 'id']);
        });

        Schema::create('cash_transfers', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->char('currency', 3);
            $table->bigInteger('amount');
            $table->foreignId('from_register_id');
            $table->foreignId('to_register_id');
            $table->foreignId('from_session_id')->nullable();
            $table->foreignId('to_session_id')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('recorded_at');
            $table->string('note', 500)->nullable();
            $table->timestamps();

            $table->foreign(['company_id', 'from_register_id'])
                ->references(['company_id', 'id'])->on('cash_registers')->restrictOnDelete();
            $table->foreign(['company_id', 'to_register_id'])
                ->references(['company_id', 'id'])->on('cash_registers')->restrictOnDelete();
        });

        Schema::create('cash_movements', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('cash_register_id');
            $table->foreignId('cash_session_id')->nullable();
            $table->unsignedInteger('sequence');
            $table->string('number', 32);
            $table->string('type', 16); // inflow | outflow
            $table->string('payment_method', 16); // cash | mobile_money | bank
            $table->char('currency', 3);
            $table->bigInteger('amount');
            $table->string('label', 200);
            $table->text('note')->nullable();
            $table->string('status', 16)->default('posted'); // posted | reversed
            $table->foreignId('category_id')->nullable();
            $table->foreignId('party_id')->nullable();
            $table->foreignId('transfer_id')->nullable();
            $table->foreignId('reverses_id')->nullable();
            $table->foreignId('reversed_by_id')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('recorded_at');
            $table->uuid('client_reference')->nullable();
            $table->timestamps();

            $table->unique(['cash_register_id', 'sequence']);
            $table->unique(['company_id', 'number']);
            $table->unique(['company_id', 'client_reference']);
            $table->unique(['company_id', 'id']);
            $table->index(['company_id', 'recorded_at']);
            $table->index(['company_id', 'cash_session_id', 'payment_method', 'status']);
            $table->index(['company_id', 'type', 'status']);

            $table->foreign(['company_id', 'cash_register_id'])
                ->references(['company_id', 'id'])->on('cash_registers')->restrictOnDelete();
            $table->foreign(['company_id', 'category_id'])
                ->references(['company_id', 'id'])->on('movement_categories')->nullOnDelete();
            $table->foreign(['company_id', 'party_id'])
                ->references(['company_id', 'id'])->on('parties')->nullOnDelete();
            $table->foreign('cash_session_id')->references('id')->on('cash_sessions')->restrictOnDelete();
            $table->foreign('transfer_id')->references('id')->on('cash_transfers')->nullOnDelete();
            $table->foreign('reverses_id')->references('id')->on('cash_movements')->nullOnDelete();
            $table->foreign('reversed_by_id')->references('id')->on('cash_movements')->nullOnDelete();
        });

        Schema::create('cash_movement_attachments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cash_movement_id');
            $table->string('disk', 32)->default('local');
            $table->string('path', 500);
            $table->string('original_name', 255);
            $table->string('mime', 120);
            $table->unsignedInteger('size');
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->foreign(['company_id', 'cash_movement_id'])
                ->references(['company_id', 'id'])->on('cash_movements')->cascadeOnDelete();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE movement_categories ADD CONSTRAINT movement_categories_direction_check CHECK (direction IN ('inflow', 'outflow', 'both'))");
            DB::statement("ALTER TABLE parties ADD CONSTRAINT parties_type_check CHECK (type IN ('customer', 'supplier', 'other'))");
            DB::statement("ALTER TABLE cash_movements ADD CONSTRAINT cash_movements_type_check CHECK (type IN ('inflow', 'outflow'))");
            DB::statement("ALTER TABLE cash_movements ADD CONSTRAINT cash_movements_method_check CHECK (payment_method IN ('cash', 'mobile_money', 'bank'))");
            DB::statement("ALTER TABLE cash_movements ADD CONSTRAINT cash_movements_status_check CHECK (status IN ('posted', 'reversed'))");
            DB::statement('ALTER TABLE cash_movements ADD CONSTRAINT cash_movements_amount_check CHECK (amount > 0)');
            DB::statement('ALTER TABLE cash_transfers ADD CONSTRAINT cash_transfers_amount_check CHECK (amount > 0)');
            DB::statement('ALTER TABLE cash_registers ADD CONSTRAINT cash_registers_ceiling_check CHECK (cash_ceiling IS NULL OR cash_ceiling >= 0)');
            DB::statement('ALTER TABLE cash_registers ADD CONSTRAINT cash_registers_alert_check CHECK (cash_alert_threshold IS NULL OR cash_alert_threshold >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_movement_attachments');
        Schema::dropIfExists('cash_movements');
        Schema::dropIfExists('cash_transfers');
        Schema::dropIfExists('parties');
        Schema::dropIfExists('movement_categories');

        Schema::table('cash_registers', function (Blueprint $table) {
            $table->dropColumn(['cash_ceiling', 'cash_alert_threshold']);
        });
    }
};
