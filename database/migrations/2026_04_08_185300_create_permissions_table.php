<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id('permission_id');
            $table->foreignId('user_id')->constrained('users', 'user_id')->onDelete('cascade');
            
          
            $table->enum('user_type', ['coder', 'company', 'vendor', 'consultant', 'admin'])->default('coder');
            
           
            $table->string('company_name', 200)->nullable();
            $table->string('company_license', 100)->nullable();
            $table->text('company_description')->nullable();
            
            // بيانات البائعين
            $table->string('store_name', 200)->nullable();
            $table->boolean('store_verified')->default(false);
            $table->text('store_description')->nullable();
            
            // بيانات المستشارين
            $table->string('expertise', 200)->nullable();
            $table->json('specializations')->nullable();
            $table->decimal('hourly_rate', 10, 2)->nullable();
            
            // بيانات المبرمجين
            $table->json('skills')->nullable();
            $table->integer('years_experience')->default(0);
            $table->decimal('expected_salary', 10, 2)->nullable();
            $table->string('resume_url', 255)->nullable();
            $table->string('github', 255)->nullable();
            $table->string('linkedin', 255)->nullable();
            
            // التقييم
            $table->decimal('rating', 3, 2)->default(0);
            $table->integer('total_reviews')->default(0);
            
            $table->timestamps();
            
            $table->index('user_id');
            $table->index('user_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permissions');
    }
};