<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {

            $table->string('roller_tube')->nullable();
            $table->string('roller_tube_size')->nullable();
            
            $table->boolean('allergy_friendy')->default(0);   // or allergy_friendly
            $table->boolean('uv_resistant')->default(0);
            $table->boolean('low_voc')->default(0);
            $table->boolean('recyclable')->default(0);

            $table->string('best_for')->nullable(); // or text if long description
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'roller_tube',
                'roller_tube_size',
                'allergy_friendy',
                'uv_resistant',
                'low_voc',
                'recyclable',
                'best_for',
            ]);
        });
    }
};
