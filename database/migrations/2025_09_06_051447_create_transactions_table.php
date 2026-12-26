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
            $table->date('date');
            $table->enum('type', ['income', 'expense']);
            $table->enum('status', ['pending', 'approved', 'rejected', 'under_review'])->default('pending');
            $table->unsignedBigInteger('created_by'); // Usuário que criou a transação
            $table->unsignedBigInteger('category_id');
            $table->unsignedBigInteger('approved_by')->nullable(); // Usuário que aprovou
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            
            // Índices
            $table->index(['created_by', 'date']);
            $table->index(['category_id', 'type']);
            $table->index(['status']);
            $table->index('date');
            
            // Foreign keys
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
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
