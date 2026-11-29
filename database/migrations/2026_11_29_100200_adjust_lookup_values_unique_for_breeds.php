<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lookup_values', function (Blueprint $table): void {
            $table->dropUnique(['lookup_list_id', 'name']);
            $table->unique(
                ['lookup_list_id', 'name', 'applies_to_species_value_id'],
                'lookup_values_list_name_species_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::table('lookup_values', function (Blueprint $table): void {
            $table->dropUnique('lookup_values_list_name_species_unique');
            $table->unique(['lookup_list_id', 'name']);
        });
    }
};
