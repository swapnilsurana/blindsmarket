<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // ✅ Update price_tables table
        Schema::table('price_tables', function (Blueprint $table) {
            if (!Schema::hasColumn('price_tables', 'min_width')) {
                $table->integer('min_width')->nullable();
            }
            if (!Schema::hasColumn('price_tables', 'max_width')) {
                $table->integer('max_width')->nullable();
            }
            if (!Schema::hasColumn('price_tables', 'min_drop')) {
                $table->integer('min_drop')->nullable();
            }
            if (!Schema::hasColumn('price_tables', 'max_drop')) {
                $table->integer('max_drop')->nullable();
            }
            if (!Schema::hasColumn('price_tables', 'unit')) {
                $table->string('unit')->default('INR');
            }
            if (!Schema::hasColumn('price_tables', 'fabric_type')) {
                $table->string('fabric_type')->nullable();
            }
            if (!Schema::hasColumn('price_tables', 'control_type')) {
                $table->string('control_type')->nullable();
            }
            if (!Schema::hasColumn('price_tables', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
        });

        // ✅ Update category_price_group table
        Schema::table('category_price_group', function (Blueprint $table) {
            if (!Schema::hasColumn('category_price_group', 'note')) {
                $table->string('note')->nullable();
            }
            if (!Schema::hasColumn('category_price_group', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
        });
    }

    public function down(): void
    {
        Schema::table('price_tables', function (Blueprint $table) {
            $table->dropColumn([
                'min_width', 'max_width', 'min_drop', 'max_drop',
                'unit', 'fabric_type', 'control_type', 'is_active'
            ]);
        });

        Schema::table('category_price_group', function (Blueprint $table) {
            $table->dropColumn(['note', 'is_active']);
        });
    }
};
