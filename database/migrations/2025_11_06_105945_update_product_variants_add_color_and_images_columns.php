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
        //
		Schema::table('product_variants', function (Blueprint $table) {
            $table->string('color')->nullable()->after('sku');
            $table->string('fabric_code')->nullable()->after('color');
            $table->string('type')->nullable()->after('fabric_code'); // Manual or Motor
            $table->string('primary_image')->nullable()->after('type');
            $table->string('secondary_image')->nullable()->after('primary_image');
            $table->string('price_group')->nullable()->after('price');
            $table->string('fabric_width')->nullable()->after('price_group');
            $table->string('vertical_repeat')->nullable()->after('fabric_width');
            $table->string('horizontal_repeat')->nullable()->after('vertical_repeat');
            $table->string('stitch_style')->nullable()->after('horizontal_repeat');
            $table->boolean('is_active')->default(true)->after('stitch_style');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
