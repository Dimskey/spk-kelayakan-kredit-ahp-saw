<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('criteria', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('sort_order');
            $table->string('rule_type')->default('builtin_c1')->after('type');
            $table->json('rule_config')->nullable()->after('rubric');
            $table->decimal('target_value', 10, 4)->nullable()->after('rule_type');
        });

        // Backfill rule_type for seeded C1..C5 criteria
        foreach (['C1' => 'builtin_c1', 'C2' => 'builtin_c2', 'C3' => 'builtin_c3', 'C4' => 'builtin_c4', 'C5' => 'builtin_c5'] as $code => $ruleType) {
            DB::table('criteria')->where('code', $code)->update([
                'rule_type' => $ruleType,
                'is_active' => true,
            ]);
        }

        Schema::table('customer_assessments', function (Blueprint $table) {
            $table->unsignedTinyInteger('c1_score')->nullable()->change();
            $table->unsignedTinyInteger('c2_score')->nullable()->change();
            $table->unsignedTinyInteger('c3_score')->nullable()->change();
            $table->unsignedTinyInteger('c4_score')->nullable()->change();
            $table->unsignedTinyInteger('c5_score')->nullable()->change();

            $table->decimal('r1', 10, 6)->nullable()->change();
            $table->decimal('r2', 10, 6)->nullable()->change();
            $table->decimal('r3', 10, 6)->nullable()->change();
            $table->decimal('r4', 10, 6)->nullable()->change();
            $table->decimal('r5', 10, 6)->nullable()->change();

            $table->decimal('w1_r1', 10, 6)->nullable()->change();
            $table->decimal('w2_r2', 10, 6)->nullable()->change();
            $table->decimal('w3_r3', 10, 6)->nullable()->change();
            $table->decimal('w4_r4', 10, 6)->nullable()->change();
            $table->decimal('w5_r5', 10, 6)->nullable()->change();

            $table->json('criteria_scores')->nullable()->after('c5_score');
            $table->json('normalized_scores')->nullable()->after('r5');
            $table->json('weighted_scores')->nullable()->after('w5_r5');
        });

        Schema::create('spk_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('value');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spk_settings');

        Schema::table('customer_assessments', function (Blueprint $table) {
            $table->dropColumn(['criteria_scores', 'normalized_scores', 'weighted_scores']);
        });

        Schema::table('criteria', function (Blueprint $table) {
            $table->dropColumn(['is_active', 'rule_type', 'rule_config', 'target_value']);
        });
    }
};
