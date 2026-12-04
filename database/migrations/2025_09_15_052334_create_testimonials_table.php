<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up() {
        if (!Schema::hasTable('testimonials')) {
    Schema::create('testimonials', function (Blueprint $table) {
$table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('name')->nullable();
            $table->text('message');
            $table->string('designation')->nullable();
            $table->boolean('approved')->default(false);
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
        
    });
}
    }
    public function down() { Schema::dropIfExists('testimonials'); }
};
