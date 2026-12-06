<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receivables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('payer_name', 255);
            $table->string('unit_reference', 100)->nullable();
            $table->string('category', 100)->index();
            $table->string('payment_mode', 20)->index(); // cash | bank
            $table->string('reference_no', 100)->nullable();
            $table->decimal('amount', 15, 2);
            $table->date('transaction_date')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receivables');
    }
};
