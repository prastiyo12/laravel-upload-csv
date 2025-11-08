<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->string('unique_key')->unique();
            $t->string('product_title')->nullable();
            $t->text('product_description')->nullable();
            $t->string('style')->nullable();
            $t->string('sanmar_mainframe_color')->nullable();
            $t->string('size')->nullable();
            $t->string('color_name')->nullable();
            $t->decimal('piece_price', 12, 2)->nullable();
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('products'); }
};
