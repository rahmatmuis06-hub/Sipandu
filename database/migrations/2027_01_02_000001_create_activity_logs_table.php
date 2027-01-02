<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('user_name', 120)->nullable();
                $table->string('user_username', 100)->nullable();
                $table->string('user_role', 40)->nullable();
                $table->string('action', 30);
                $table->string('module', 50);
                $table->string('subject_type', 100)->nullable();
                $table->unsignedBigInteger('subject_id')->nullable();
                $table->string('subject_label', 180)->nullable();
                $table->string('description', 255);
                $table->json('changes')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('method', 10)->nullable();
                $table->string('url', 255)->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index('created_at');
                $table->index(['created_at', 'id']);
                $table->index(['module', 'created_at']);
                $table->index(['action', 'created_at']);
                $table->index(['user_id', 'created_at']);
                $table->index(['user_role', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
