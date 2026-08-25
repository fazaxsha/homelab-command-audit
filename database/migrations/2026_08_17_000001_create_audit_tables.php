<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('title')->nullable();
            $table->string('host')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->string('status')->default('active'); // active | completed
            $table->integer('source_msg_id')->nullable(); // traceability ke state.db
            $table->timestamps();
        });

        Schema::create('command_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('session_id')->nullable();
            $table->foreign('session_id')->references('id')->on('audit_sessions')->nullOnDelete();
            $table->integer('sequence')->default(0);
            $table->text('reasoning')->nullable();
            $table->text('command');
            $table->string('status')->default('running'); // running|done|failed|timeout
            $table->integer('exit_code')->nullable();
            $table->text('stdout')->nullable();
            $table->text('stderr')->nullable();
            $table->string('risk_level')->default('safe'); // safe|moderate|dangerous
            $table->string('category')->nullable();
            $table->text('learning_note')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->integer('source_msg_id')->nullable(); // traceability ke state.db
            $table->timestamps();

            $table->index(['session_id', 'sequence']);
            $table->index('risk_level');
            $table->index('category');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('command_logs');
        Schema::dropIfExists('audit_sessions');
    }
};
