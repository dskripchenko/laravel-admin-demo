<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('department');
            $table->unsignedSmallInteger('year');
            $table->string('status', 20)->default('draft');
            // The workbook of @dskripchenko/sheet as JSON: a TEXT column holds 64 KB, enough for a small plan.
            $table->longText('workbook')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
