<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_feed', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('hermes_msg_id');
            $table->string('session_id')->index();
            // user | assistant | command | tool
            $table->string('event_type', 20);
            $table->mediumText('content')->nullable();
            $table->string('tool_call_id')->nullable()->index();
            $table->string('risk_level', 12)->nullable();
            $table->string('category', 30)->nullable();
            // untuk command: running | done | failed | timeout
            $table->string('status', 12)->nullable();
            $table->integer('exit_code')->nullable();
            $table->timestamp('event_at')->nullable();
            $table->timestamps();
            $table->index(['hermes_msg_id', 'event_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_feed');
    }
};
