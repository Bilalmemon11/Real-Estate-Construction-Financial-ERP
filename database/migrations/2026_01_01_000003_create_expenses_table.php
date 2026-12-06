<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('vendor_name', 255);
            $table->string('category', 100)->index();
            $table->string('payment_mode', 20)->index(); // cash | bank
            $table->string('voucher_no', 100)->nullable();
            $table->decimal('amount', 15, 2);
            $table->date('transaction_date')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
