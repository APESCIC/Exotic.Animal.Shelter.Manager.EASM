<?php

use App\Update\RotaShiftRemover;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        app(RotaShiftRemover::class)->exportAndDrop(
            takeFullBackup: ! app()->runningUnitTests()
        );
    }

    public function down(): void
    {
        if (Schema::hasTable('rota_shifts')) {
            return;
        }

        Schema::create('rota_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at');
            $table->string('area')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'starts_at']);
        });
    }
};
