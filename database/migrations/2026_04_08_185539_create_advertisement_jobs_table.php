<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advertisement_jobs', function (Blueprint $table) {
            $table->id('id_job');
            $table->foreignId('user_id')->constrained('users', 'user_id')->onDelete('cascade');
            $table->integer('numberOfLike')->default(0);
            $table->foreignId('comment_id')->nullable();
            $table->string('name_job');
            $table->text('description');
            $table->string('image')->nullable();
            $table->string('location')->nullable();
            $table->enum('job_type', ['full_time', 'part_time', 'remote', 'freelance'])->default('full_time');
            $table->enum('status', ['open', 'closed', 'cancelled'])->default('open');
            $table->date('deadline')->nullable();
            $table->timestamps();
            
            $table->index('user_id');
            $table->index('comment_id');
            $table->index('status');
            $table->index('job_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advertisement_jobs');
    }
};