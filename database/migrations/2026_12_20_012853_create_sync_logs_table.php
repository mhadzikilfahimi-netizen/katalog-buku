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
    Schema::create('sync_logs', function (Blueprint $t) {
        $t->id();
        $t->timestamp('started_at');
        $t->timestamp('finished_at')->nullable();
        $t->unsignedInteger('total_fetched')->default(0);
        $t->unsignedInteger('total_inserted')->default(0);
        $t->unsignedInteger('total_updated')->default(0);
        $t->text('error_message')->nullable();
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sync_logs');
    }
};
