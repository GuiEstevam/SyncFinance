<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Campos específicos do sistema financeiro
            $table->unsignedBigInteger('partner_id')->nullable()->after('id');
            $table->json('notification_preferences')->nullable()->after('email_verified_at');
            $table->string('theme_preference')->default('feminine')->after('notification_preferences');
            $table->decimal('monthly_budget', 10, 2)->nullable()->after('theme_preference');
            $table->boolean('auto_approve_limit')->default(false)->after('monthly_budget');
            $table->decimal('auto_approve_amount', 10, 2)->nullable()->after('auto_approve_limit');
            
            // Índices
            $table->index('partner_id');
            $table->foreign('partner_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['partner_id']);
            $table->dropIndex(['partner_id']);
            $table->dropColumn([
                'partner_id',
                'notification_preferences',
                'theme_preference',
                'monthly_budget',
                'auto_approve_limit',
                'auto_approve_amount'
            ]);
        });
    }
};
