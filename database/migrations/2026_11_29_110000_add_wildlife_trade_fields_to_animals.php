<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('animals', function (Blueprint $table) {
            $table->string('subspecies_or_population')->nullable()->after('breed_type');
            $table->string('wildlife_source', 32)->nullable()->after('subspecies_or_population');
            $table->string('hybrid_generation', 32)->nullable()->after('wildlife_source');
            $table->string('microchip_or_ring')->nullable()->after('identifying_code');
        });
    }

    public function down(): void
    {
        Schema::table('animals', function (Blueprint $table) {
            $table->dropColumn([
                'subspecies_or_population',
                'wildlife_source',
                'hybrid_generation',
                'microchip_or_ring',
            ]);
        });
    }
};
