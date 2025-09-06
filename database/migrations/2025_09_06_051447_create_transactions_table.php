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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->decimal('amount', 10, 2);
            $table->string('description');
            $table->text('notes')->nullable();
            $table->date('transaction_date');
            $table->enum('type', ['income', 'expense']);
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->boolean('approval_required')->default(true);
            $table->unsignedBigInteger('user_id'); // Usuário que criou a transação
            $table->unsignedBigInteger('category_id');
            $table->unsignedBigInteger('approved_by')->nullable(); // Usuário que aprovou
            $table->timestamp('approved_at')->nullable();
            $table->json('metadata')->nullable(); // Dados extras (recibo, localização, etc.)
            $table->timestamps();
            
            // Índices
            $table->index(['user_id', 'transaction_date']);
            $table->index(['category_id', 'type']);
            $table->index(['status', 'approval_required']);
            $table->index('transaction_date');
            
            // Foreign keys
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('category_id')->references('id')->on('categories')->onDelete('restrict');
            $table->foreign('approved_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
