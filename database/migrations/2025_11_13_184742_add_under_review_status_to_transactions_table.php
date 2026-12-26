<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // SQLite não suporta MODIFY COLUMN ENUM; já aceita qualquer string
        if (DB::getDriverName() === 'sqlite') {
            return;
        }
        // Adicionar status 'under_review' ao enum (MySQL)
        DB::statement("ALTER TABLE transactions MODIFY COLUMN status ENUM('pending', 'approved', 'rejected', 'under_review') DEFAULT 'pending'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Atualizar transações com status 'under_review' para 'pending'
        DB::table('transactions')
            ->where('status', 'under_review')
            ->update(['status' => 'pending']);

        if (DB::getDriverName() === 'sqlite') {
            return;
        }
        // Remover o valor do enum (MySQL)
        DB::statement("ALTER TABLE transactions MODIFY COLUMN status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending'");
    }
};
