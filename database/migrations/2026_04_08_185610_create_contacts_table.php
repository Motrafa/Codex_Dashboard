<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contacts', function (Blueprint $table) {
            $table->id('contact_id');
            $table->foreignId('user_id')->constrained('users', 'user_id')->onDelete('cascade');
            $table->string('phone_number', 20);
            $table->string('name', 100);
            $table->string('email', 150)->nullable();
            $table->string('photo', 255)->nullable();
            $table->enum('type', ['coder', 'company', 'vendor', 'consultant', 'other'])->default('other');
            $table->boolean('is_blocked')->default(false);
            $table->boolean('is_favorite')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->unique(['user_id', 'phone_number']);
            $table->index('user_id');
            $table->index('phone_number');
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contacts');
    }
};