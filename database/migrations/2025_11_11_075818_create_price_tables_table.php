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
        Schema::create('price_tables', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id');
            $table->string('price_group', 10); // A, B, C, D, etc.
            $table->integer('width')->nullable(); // in mm
            $table->integer('drop')->nullable();  // in mm
            $table->decimal('price', 10, 2);
            $table->string('unit', 10)->default('INR');
            $table->string('fabric_type', 100)->nullable();
            $table->string('control_type', 100)->nullable();
            $table->boolean('is_active')->default(1);
            $table->timestamps();

            // Index for fast lookups
            $table->index(['category_id', 'price_group', 'width', 'drop'], 'idx_lookup');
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
