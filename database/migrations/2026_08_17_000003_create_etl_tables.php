<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // State ETL: watermark & riwayat run
        Schema::create('etl_state', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('etl_runs', function (Blueprint $table) {
            $table->id();
            $table->timestamp('run_at');
            $table->integer('new_sessions')->default(0);
            $table->integer('new_commands')->default(0);
            $table->integer('updated_commands')->default(0);
            $table->integer('duration_ms')->default(0);
            $table->string('status')->default('ok'); // ok|error
            $table->text('message')->nullable();
        });

        // Pairing output tool butuh tool_call_id (bukan cuma source_msg_id)
        Schema::table('command_logs', function (Blueprint $table) {
            $table->string('tool_call_id')->nullable()->after('source_msg_id');
            $table->index('tool_call_id');
        });
    }

    public function down(): void
    {
        Schema::table('command_logs', function (Blueprint $table) {
            $table->dropIndex(['tool_call_id']);
            $table->dropColumn('tool_call_id');
        });
        Schema::dropIfExists('etl_runs');
        Schema::dropIfExists('etl_state');
    }
};
