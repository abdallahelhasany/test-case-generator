<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('api_schema_id')->constrained()->cascadeOnDelete();
            $table->string('field_name', 64)->nullable();
            $table->string('category', 16);
            $table->string('title', 200);
            $table->text('input_value')->nullable();
            $table->boolean('omitted')->default(false);
            $table->boolean('accepted')->default(false);
            $table->unsignedSmallInteger('expected_status');
            $table->string('reason', 255);
            $table->boolean('needs_existing')->default(false);
            $table->boolean('excluded')->default(false);
            $table->string('source', 16)->default('generated');
            $table->string('fingerprint', 40)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['api_schema_id', 'category']);
            $table->index(['api_schema_id', 'fingerprint']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('test_cases');
    }
};
