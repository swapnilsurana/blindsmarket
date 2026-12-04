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
			$table->string('slat_size')->nullable();
			$table->string('headrail_bottom_bar')->nullable();
			$table->string('cord_ladder')->nullable();
			$table->string('head_rail_size')->nullable();
			$table->string('bottom_rail_size')->nullable();
			$table->string('minimum_width')->nullable();
			$table->string('maximum_width')->nullable();
			$table->string('minimum_drop')->nullable();
			$table->string('maximum_drop')->nullable();
			$table->string('raise_control')->nullable();
			$table->string('tilt_control')->nullable();
			$table->string('tilt_option')->nullable();
			$table->string('child_safety')->nullable();
			$table->string('easy_wipe')->nullable();
			$table->string('fire_resistant')->nullable();
			$table->string('tilt_and_lift')->nullable();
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
