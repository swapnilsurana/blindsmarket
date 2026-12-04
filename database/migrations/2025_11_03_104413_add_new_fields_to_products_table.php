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
           Schema::table('products', function (Blueprint $table) {
			$table->string('blind_type_code')->nullable();
			$table->string('range')->nullable();
			$table->unsignedBigInteger('color_id')->nullable();
			$table->string('material_id')->nullable();
			$table->string('fabric_width')->nullable();
			$table->string('vertical_repeat')->nullable();
			$table->string('horizontal_repeat')->nullable();
			$table->string('stitch_style')->nullable();
			$table->string('is_fabric')->nullable();
		   });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            //
        });
    }
};
