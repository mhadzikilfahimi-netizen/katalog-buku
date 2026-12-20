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
    Schema::create('books', function (Blueprint $t) {
        $t->id();
        $t->string('external_id')->nullable()->unique();
        $t->string('title');
        $t->string('author_name')->nullable();
        $t->unsignedSmallInteger('first_publish_year')->nullable();
        $t->timestamp('synced_at')->nullable();
        $t->timestamps();
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
