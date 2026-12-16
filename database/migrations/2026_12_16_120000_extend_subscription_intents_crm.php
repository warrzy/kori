<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Parcours CRM souscription : validation manuelle → activation (R-MSG-08 / R-MKT-06).
 * Statuts : in_progress | submitted | acknowledged | validated | activated | rejected.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_intents', function (Blueprint $table): void {
            $table->foreignId('company_id')->nullable()->after('ip_address')->constrained()->nullOnDelete();
            $table->timestamp('acknowledged_at')->nullable()->after('company_id');
            $table->timestamp('validated_at')->nullable()->after('acknowledged_at');
            $table->timestamp('activated_at')->nullable()->after('validated_at');
            $table->timestamp('rejected_at')->nullable()->after('activated_at');
            $table->text('admin_note')->nullable()->after('rejected_at');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::table('subscription_intents', function (Blueprint $table): void {
            $table->dropIndex(['status']);
            $table->dropConstrainedForeignId('company_id');
            $table->dropColumn([
                'acknowledged_at', 'validated_at', 'activated_at', 'rejected_at', 'admin_note',
            ]);
        });
    }
};
