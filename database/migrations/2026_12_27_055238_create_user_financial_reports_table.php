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
        Schema::create('user_financial_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->integer('amount_purchase_avoided');
            $table->integer('amount_spent');
            $table->integer('amount_pending');
            $table->text('ai_comment')->nullable();
            $table->string('period_type');
            $table->date('period_start');
            $table->date('period_end');
            $table->timestampTz('mail_sent_at')->nullable();
            $table->timestampsTz();

            $table->unique(['user_id', 'period_type', 'period_start']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_financial_reports');
    }
};
