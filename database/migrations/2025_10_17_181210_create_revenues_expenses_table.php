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
        Schema::create('revenues_expenses', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['income', 'expense']); // نوع العملية
            $table->date('date');
            $table->decimal('amount', 12, 2);
            $table->text('description')->nullable();

            // مفاتيح خارجية
            $table->foreignId('entity_id')->nullable()->constrained('entities')->onDelete('cascade');
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('cascade');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('revenues_expenses');
    }
};
