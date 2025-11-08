<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('uploads', function (Blueprint $t) {
            $t->id();
            $t->string('original_name');
            $t->string('stored_path');
            $t->string('content_sha256');
            $t->enum('status', ['pending','processing','failed','completed'])->default('pending');
            $t->unsignedInteger('processed_rows')->default(0);
            $t->unsignedInteger('failed_rows')->default(0);
            $t->text('error_message')->nullable();
            $t->timestamps();
            $t->index(['created_at']);
        });
    }
    public function down(): void { Schema::dropIfExists('uploads'); }
};
