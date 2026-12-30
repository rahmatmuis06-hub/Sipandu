<?php

use App\Services\WaBot\WaBotSchemaService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        WaBotSchemaService::resetCache();
        WaBotSchemaService::ensureTables();
    }

    public function down(): void
    {
        Schema::dropIfExists('wa_message_logs');
        Schema::dropIfExists('wa_sessions');
        Schema::dropIfExists('wa_bot_configs');
        WaBotSchemaService::resetCache();
    }
};
