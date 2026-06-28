<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('call_logs', function (Blueprint $table) {
            $table->id('log_id');
            $table->foreignId('user_id')->constrained('users', 'user_id')->onDelete('cascade');
            $table->string('phone_number', 20);
            $table->string('contact_name', 100)->nullable();
            $table->enum('call_type', ['incoming', 'outgoing', 'missed', 'rejected']);
            $table->integer('duration_seconds')->default(0);
            $table->timestamp('call_time');
            $table->boolean('is_recognized')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->index('user_id');
            $table->index('phone_number');
            $table->index('call_type');
            $table->index('call_time');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('call_logs');
    }
};