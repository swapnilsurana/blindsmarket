<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('carts', function (Blueprint $table) {
            if (!Schema::hasColumn('carts', 'custom_price')) {
                $table->decimal('custom_price', 10, 2)->nullable()->after('quantity');
            }

            if (!Schema::hasColumn('carts', 'custom_attributes')) {
                $table->json('custom_attributes')->nullable()->after('custom_price');
            }
        });
    }

    public function down(): void
    {
        Schema::table('carts', function (Blueprint $table) {
            if (Schema::hasColumn('carts', 'custom_price')) {
                $table->dropColumn('custom_price');
            }

            if (Schema::hasColumn('carts', 'custom_attributes')) {
                $table->dropColumn('custom_attributes');
            }
        });
    }
};
