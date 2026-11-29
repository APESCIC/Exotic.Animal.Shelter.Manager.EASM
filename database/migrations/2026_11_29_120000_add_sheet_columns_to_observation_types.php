<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('observation_types', function (Blueprint $table) {
            $table->string('sheet_values', 1000)->nullable()->after('species_filter');
            $table->boolean('suppress_blanks')->default(true)->after('sheet_values');
            $table->boolean('creates_concern_task')->default(false)->after('suppress_blanks');
        });
    }

    public function down(): void
    {
        Schema::table('observation_types', function (Blueprint $table) {
            $table->dropColumn(['sheet_values', 'suppress_blanks', 'creates_concern_task']);
        });
    }
};
