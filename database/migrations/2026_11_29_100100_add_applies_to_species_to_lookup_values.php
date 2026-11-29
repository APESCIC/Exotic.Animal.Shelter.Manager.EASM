<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lookup_values', function (Blueprint $table): void {
            $table->foreignId('applies_to_species_value_id')
                ->nullable()
                ->after('active')
                ->constrained('lookup_values')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('lookup_values', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('applies_to_species_value_id');
        });
    }
};
