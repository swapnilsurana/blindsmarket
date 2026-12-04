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

            $table->text('applications')->nullable();
            $table->string('fabric_weight')->nullable();
            $table->string('fabric_thickness')->nullable();
            $table->string('vertical_width')->nullable();
            $table->string('roll_width')->nullable();
            $table->string('roller_roll_length')->nullable();
            $table->string('vertical_roll_length')->nullable();
            $table->string('roll_direction')->nullable();
            $table->text('fabric_properties')->nullable();
            $table->string('minimum_no_of_join_by_drop')->nullable();
            $table->string('minimum_no_of_join_by_width')->nullable();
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
