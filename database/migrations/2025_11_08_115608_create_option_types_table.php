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
        Schema::create('option_types', function (Blueprint $table) {
		$table->id();
		$table->foreignId('category_id')->constrained()->cascadeOnDelete();
		$table->string('name');
		$table->string('type')->nullable(); // dropdown/radio/...
		$table->boolean('show_on_product_detail')->default(false);
		$table->boolean('show_image')->default(false);
		$table->boolean('can_be_updated')->default(true);
		$table->timestamps();
	});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('option_types');
    }
};
