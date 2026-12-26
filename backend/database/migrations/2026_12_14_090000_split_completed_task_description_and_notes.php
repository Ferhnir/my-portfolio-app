<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (
            Schema::hasColumn('completed_tasks', 'notes')
            && ! Schema::hasColumn('completed_tasks', 'description')
        ) {
            Schema::table('completed_tasks', function (Blueprint $table) {
                $table->renameColumn('notes', 'description');
            });
        }

        if (! Schema::hasColumn('completed_tasks', 'notes')) {
            Schema::table('completed_tasks', function (Blueprint $table) {
                $table->text('notes')->nullable()->after('description');
            });
        }
    }

    public function down(): void
    {
        if (
            Schema::hasColumn('completed_tasks', 'description')
            && ! Schema::hasColumn('completed_tasks', 'notes')
        ) {
            Schema::table('completed_tasks', function (Blueprint $table) {
                $table->renameColumn('description', 'notes');
            });

            return;
        }

        if (
            Schema::hasColumn('completed_tasks', 'description')
            && Schema::hasColumn('completed_tasks', 'notes')
        ) {
            Schema::table('completed_tasks', function (Blueprint $table) {
                $table->dropColumn('notes');
            });

            Schema::table('completed_tasks', function (Blueprint $table) {
                $table->renameColumn('description', 'notes');
            });
        }
    }
};
