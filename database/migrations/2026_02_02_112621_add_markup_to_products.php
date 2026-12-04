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
			$table->boolean('use_custom_markup')->default(false);
			$table->enum('markup_type', ['percent', 'fixed'])->nullable();
			$table->decimal('markup_value', 8, 2)->nullable();

			$table->decimal('final_price', 10, 2)->nullable(); // cached price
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
