<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('preparation_ingredients', function (Blueprint $table) {
            $table->unsignedInteger('sort_order')->default(0)->after('unit');
        });

        // Backfill: сохраняем текущий порядок ингредиентов (по id) внутри каждого приготовления.
        $preparationIds = DB::table('preparation_ingredients')
            ->select('preparation_id')
            ->distinct()
            ->pluck('preparation_id');

        foreach ($preparationIds as $preparationId) {
            $ingredientIds = DB::table('preparation_ingredients')
                ->where('preparation_id', $preparationId)
                ->orderBy('id')
                ->pluck('id');

            foreach ($ingredientIds as $order => $ingredientId) {
                DB::table('preparation_ingredients')
                    ->where('id', $ingredientId)
                    ->update(['sort_order' => $order]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('preparation_ingredients', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });
    }
};
