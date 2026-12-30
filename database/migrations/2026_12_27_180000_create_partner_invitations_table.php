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
        Schema::create('partner_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inviter_id')->constrained('users')->onDelete('cascade');
            // Nulo quando o convite não chega a ninguém: quem convidou não fica sabendo
            $table->foreignId('invitee_id')->nullable()->constrained('users')->onDelete('cascade');
            $table->string('email'); // como quem convidou digitou, em minúsculas
            $table->string('status', 20)->default('pending'); // pending, accepted, declined, cancelled
            $table->dateTime('expires_at');
            $table->dateTime('responded_at')->nullable();
            $table->timestamps();

            $table->index(['inviter_id', 'status']);
            $table->index(['invitee_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('partner_invitations');
    }
};
