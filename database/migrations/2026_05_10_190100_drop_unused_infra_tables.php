<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'sessions',
            'cache_locks',
            'cache',
            'job_batches',
            'failed_jobs',
            'jobs',
            'password_reset_tokens',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }

    public function down(): void
    {
        // Intentionally left empty. Restoring Laravel infra tables should be done
        // through dedicated framework migrations if database-backed drivers are re-enabled.
    }
};
