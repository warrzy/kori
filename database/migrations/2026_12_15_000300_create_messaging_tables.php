<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Messagerie transactionnelle : historique (sans contenu sensible), préférences, invitations.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mail_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->nullable()->constrained()->cascadeOnDelete()->comment('null = message plateforme');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 80)->comment('Clé de la notification (ex. cash.session_closed)');
            $table->string('recipient', 255);
            $table->string('subject', 255)->nullable();
            $table->string('status', 20)->comment('queued, sent, failed, skipped');
            $table->string('dedup_key', 191)->nullable()->unique();
            $table->string('mailer', 40)->nullable();
            $table->boolean('sandbox')->default(false);
            $table->string('error', 500)->nullable()->comment('Message d\'erreur nettoyé, sans secret');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });

        // Préférences : user_id null = valeur par défaut de l'entreprise.
        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('type', 80);
            $table->boolean('mail')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'user_id', 'type']);
        });

        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 255);
            $table->string('email', 255);
            $table->string('role', 20);
            $table->char('token_hash', 64)->unique()->comment('SHA-256 du jeton ; le jeton n\'est jamais stocké');
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitations');
        Schema::dropIfExists('notification_preferences');
        Schema::dropIfExists('mail_logs');
    }
};
