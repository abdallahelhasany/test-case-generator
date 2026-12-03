<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_schemas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('kind', 16)->default('endpoint');
            $table->string('method', 8)->default('POST');
            $table->string('path', 200);
            $table->unsignedSmallInteger('success_status')->default(201);
            $table->unsignedInteger('definition_version')->default(1);
            $table->unsignedInteger('generated_version')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'updated_at']);
        });

        Schema::create('schema_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('api_schema_id')->constrained()->cascadeOnDelete();
            $table->string('name', 64);
            $table->string('type', 16);
            $table->boolean('required')->default(false);
            $table->boolean('is_unique')->default(false);
            $table->string('min_value', 32)->nullable();
            $table->string('max_value', 32)->nullable();
            $table->unsignedSmallInteger('min_length')->nullable();
            $table->unsignedSmallInteger('max_length')->nullable();
            $table->string('pattern', 255)->nullable();
            $table->string('sample', 255)->nullable();
            $table->text('enum_values')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['api_schema_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schema_fields');
        Schema::dropIfExists('api_schemas');
    }
};
