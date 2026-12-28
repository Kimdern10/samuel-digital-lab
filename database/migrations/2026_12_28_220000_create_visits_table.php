<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->date('visited_on');
            $table->string('visitor', 64);
            $table->string('path');
            $table->string('source', 100)->nullable();
            $table->string('device', 20);
            $table->string('browser', 30);
            $table->timestamp('created_at')->nullable()->index();

            $table->index(['visited_on', 'visitor']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('visits');
    }
};
