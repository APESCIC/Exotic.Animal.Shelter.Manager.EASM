<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('people', function (Blueprint $table): void {
            $table->timestamp('anonymised_at')->nullable()->after('notes');
            $table->boolean('is_system')->default(false)->after('anonymised_at');
        });

        Schema::create('person_legal_holds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('person_id')->nullable()->constrained('people')->nullOnDelete();
            $table->string('hold_type', 64);
            $table->string('reason', 64);
            $table->string('held_name');
            $table->text('held_address')->nullable();
            $table->date('held_on')->nullable();
            $table->date('ends_on');
            $table->nullableMorphs('source');
            $table->timestamp('anonymised_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('person_legal_holds');

        Schema::table('people', function (Blueprint $table): void {
            $table->dropColumn(['anonymised_at', 'is_system']);
        });
    }
};
