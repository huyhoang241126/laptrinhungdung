<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('audit_logs', 'actor_name')) {
            Schema::table('audit_logs', function (Blueprint $table) {
                $table->string('actor_name', 120)->nullable()->after('actor_user_id');
            });

            DB::statement('
                UPDATE audit_logs a
                INNER JOIN users u ON u.id = a.actor_user_id
                SET a.actor_name = u.name
                WHERE a.actor_name IS NULL
            ');
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('audit_logs', 'actor_name')) {
            Schema::table('audit_logs', function (Blueprint $table) {
                $table->dropColumn('actor_name');
            });
        }
    }
};
