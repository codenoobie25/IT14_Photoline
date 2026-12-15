<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // PostgreSQL keeps the old CHECK constraint created by $table->enum('status', ['Pending', 'Claimed', 'Voided'])
        // even after later migrations changed the column to VARCHAR(20), blocking status = 'Completed'.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE customer_transactions DROP CONSTRAINT IF EXISTS customer_transactions_status_check');
        }
    }

    public function down(): void
    {
        // Intentionally left as a no-op; status is now a plain string supporting Pending, Completed, and Voided.
    }
};
