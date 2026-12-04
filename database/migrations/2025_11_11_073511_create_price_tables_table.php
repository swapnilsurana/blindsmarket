<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
{
    Schema::create('price_tables', function (Blueprint $table) {
        $table->id();
        $table->foreignId('category_id')->constrained()->onDelete('cascade');
        $table->foreignId('price_group_id')->constrained('price_groups')->onDelete('cascade');
        $table->integer('width'); // store as mm or units you use
        $table->integer('drop');  // store as mm or units you use
        $table->decimal('price', 10, 2);
        $table->timestamps();

        // common lookups
        $table->index(['category_id','price_group_id','width','drop']);
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('price_tables');
    }
};
