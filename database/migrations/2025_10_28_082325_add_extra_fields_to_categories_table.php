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
    Schema::table('categories', function (Blueprint $table) {
        $table->string('heading')->nullable();
        $table->string('sub_heading')->nullable();
        $table->text('short_description')->nullable();
        $table->longText('description')->nullable();
        $table->boolean('status')->default(true);
    });
}

public function down(): void
{
    Schema::table('categories', function (Blueprint $table) {
        $table->dropColumn(['heading', 'sub_heading', 'short_description', 'description', 'status']);
    });
}
};
