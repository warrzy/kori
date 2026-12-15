<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Site commercial KORI CAISSE (LOT 01.4) : pages CMS, FAQ, médias, leads, intentions de souscription.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_pages', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('slug', 80)->unique();
            $table->string('title');
            $table->string('status', 20)->default('draft'); // draft | published
            $table->string('excerpt', 500)->nullable();
            $table->json('body')->nullable();
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->string('og_image_path')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('faq_items', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('question');
            $table->text('answer');
            $table->string('category', 80)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        Schema::create('site_media', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('disk', 40)->default('local');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime', 120);
            $table->unsignedBigInteger('size');
            $table->string('alt')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('site_leads', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('type', 40); // contact | demo | quote | partnership
            $table->string('name');
            $table->string('email');
            $table->string('phone', 40)->nullable();
            $table->string('company_name')->nullable();
            $table->text('message')->nullable();
            $table->json('payload')->nullable();
            $table->string('status', 20)->default('new'); // new | handled
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->index(['type', 'status']);
        });

        Schema::create('subscription_intents', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedTinyInteger('current_step')->default(1);
            $table->string('plan_code', 40)->nullable();
            $table->string('billing_cycle', 20)->nullable(); // monthly | yearly
            $table->json('data')->nullable();
            $table->string('status', 20)->default('in_progress'); // in_progress | submitted
            $table->string('email')->nullable();
            $table->string('company_name')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('site_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->json('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
        Schema::dropIfExists('subscription_intents');
        Schema::dropIfExists('site_leads');
        Schema::dropIfExists('site_media');
        Schema::dropIfExists('faq_items');
        Schema::dropIfExists('site_pages');
    }
};
