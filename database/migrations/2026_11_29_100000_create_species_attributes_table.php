<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('species_attributes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lookup_value_id')->constrained('lookup_values')->cascadeOnDelete();
            $table->string('scientific_name')->unique();
            $table->string('taxonomic_group')->nullable();
            $table->string('cites_appendix')->nullable();
            $table->string('dwa_listed')->nullable();
            $table->string('gb_wtr_annex')->nullable();
            $table->text('notes')->nullable();
            $table->date('checked_on')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('species_attributes');
    }
};
