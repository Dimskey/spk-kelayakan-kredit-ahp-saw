<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spk_calculation_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('ahp_session_id')->nullable()->constrained('ahp_sessions')->nullOnDelete();
            $table->string('name', 150);
            $table->text('notes')->nullable();
            $table->string('ahp_session_name', 150);
            $table->unsignedTinyInteger('matrix_size');
            $table->decimal('lambda_max', 10, 6);
            $table->decimal('ci', 10, 6);
            $table->decimal('ri', 10, 6);
            $table->decimal('cr', 10, 6);
            $table->boolean('is_consistent')->default(true);
            $table->json('raw_matrix_snapshot');
            $table->json('normalized_matrix_snapshot');
            $table->json('weights_snapshot');
            $table->json('criteria_snapshot');
            $table->json('thresholds_snapshot');
            $table->json('macro_summary');
            $table->json('matrices_snapshot');
            $table->unsignedInteger('total_customers')->default(0);
            $table->timestamp('saved_at');
            $table->timestamps();
        });

        Schema::create('spk_calculation_history_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('history_id')->constrained('spk_calculation_histories')->cascadeOnDelete();
            $table->unsignedBigInteger('original_customer_id')->nullable();
            $table->string('customer_code', 50)->index();
            $table->string('customer_name', 255)->index();
            $table->string('business_entity', 50)->nullable();
            $table->string('business_entity_name', 255)->nullable();
            $table->string('customer_type', 50)->nullable();
            $table->string('current_payment_term', 50)->nullable();
            $table->string('pic', 255)->nullable();
            $table->string('npwp', 100)->nullable();
            $table->string('email', 255)->nullable();
            $table->json('customer_snapshot');
            $table->tinyInteger('c1_score')->nullable();
            $table->tinyInteger('c2_score')->nullable();
            $table->tinyInteger('c3_score')->nullable();
            $table->tinyInteger('c4_score')->nullable();
            $table->tinyInteger('c5_score')->nullable();
            $table->json('criteria_scores')->nullable();
            $table->json('normalized_scores')->nullable();
            $table->json('weighted_scores')->nullable();
            $table->json('evaluation_trace')->nullable();
            $table->decimal('preference_score', 10, 6);
            $table->unsignedInteger('rank');
            $table->string('recommended_top', 20);
            $table->timestamps();

            $table->index(['history_id', 'rank']);
            $table->index(['history_id', 'recommended_top']);
            $table->index(['history_id', 'c1_score']);
            $table->index(['history_id', 'c4_score', 'c5_score']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spk_calculation_history_items');
        Schema::dropIfExists('spk_calculation_histories');
    }
};
