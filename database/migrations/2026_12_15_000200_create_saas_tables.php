<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Plateforme SaaS : offres, abonnements, paiements KORI (distincts des finances des clients),
 * statut des entreprises, administration centrale.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_platform_admin')->default(false)->after('password');
            $table->timestamp('marketing_consent_at')->nullable()->after('is_platform_admin');
            $table->text('two_factor_secret')->nullable()->after('marketing_consent_at')->comment('Secret TOTP chiffré');
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_secret');
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->string('status', 20)->default('active')->after('timezone');
            $table->timestamp('suspended_at')->nullable()->after('status');
            $table->string('suspension_reason', 255)->nullable()->after('suspended_at');
            $table->index('status');
        });

        // Offres commerciales configurables depuis le Super Admin. Tarifs facultatifs (validation métier).
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('code', 40)->unique();
            $table->string('name', 80);
            $table->string('description', 500)->nullable();
            $table->char('currency', 3)->default('XOF');
            $table->bigInteger('monthly_price')->nullable()->comment('Unités mineures ; null = tarif non défini');
            $table->bigInteger('yearly_price')->nullable();
            $table->unsignedSmallInteger('trial_days')->default(0);
            $table->json('limits')->comment('users, registers, establishments, storage_mb : entier ou null = illimité');
            $table->json('features')->comment('advanced_reports, api, offline : booléens');
            $table->json('modules')->nullable()->comment('Modules activés par l\'offre (LOT 12)');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_public')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->comment('trialing, active, past_due, suspended, expired, cancelled');
            $table->string('billing_cycle', 10)->default('monthly');
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('current_period_starts_at')->nullable();
            $table->timestamp('current_period_ends_at')->nullable();
            $table->boolean('auto_renew')->default(true);
            $table->timestamp('suspended_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('expired_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'current_period_ends_at']);
        });
        // Un seul abonnement courant par entreprise.
        DB::statement("CREATE UNIQUE INDEX subscriptions_one_current_per_company ON subscriptions (company_id) WHERE status IN ('trialing', 'active', 'past_due', 'suspended')");

        // Paiements des abonnements KORI : aucune relation avec les caisses des clients.
        Schema::create('subscription_payments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('subscription_id')->constrained()->restrictOnDelete();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->bigInteger('amount');
            $table->char('currency', 3);
            $table->string('status', 20)->comment('pending, succeeded, failed, refunded');
            $table->string('provider', 40)->nullable()->comment('Aucun prestataire réel au LOT 01.2');
            $table->string('provider_reference', 120)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        // Paramètres plateforme (dont SMTP). Les valeurs sensibles sont chiffrées (cast encrypted).
        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->json('value')->nullable();
            $table->text('secret')->nullable()->comment('Valeur chiffrée (APP_KEY), jamais renvoyée au frontend');
            $table->timestamps();
        });

        // Journal de la plateforme (actions du Super Admin), séparé du journal des entreprises.
        Schema::create('platform_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 80);
            $table->string('subject_type', 120)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('subject_label', 255)->nullable();
            $table->json('properties')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_audit_logs');
        Schema::dropIfExists('platform_settings');
        Schema::dropIfExists('subscription_payments');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('plans');
        Schema::table('companies', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn(['status', 'suspended_at', 'suspension_reason']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_platform_admin', 'marketing_consent_at', 'two_factor_secret', 'two_factor_confirmed_at']);
        });
    }
};
