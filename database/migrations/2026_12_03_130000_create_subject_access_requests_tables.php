<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subject_access_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('received_on');
            $table->date('id_requested_on')->nullable();
            $table->date('id_received_on')->nullable();
            $table->date('fee_paid_on')->nullable();
            $table->date('clarification_asked_on')->nullable();
            $table->date('clarification_answered_on')->nullable();
            $table->date('extension_notice_on')->nullable();
            $table->unsignedTinyInteger('extension_months')->nullable();
            $table->date('due_on');
            $table->date('sent_on')->nullable();
            $table->string('export_path')->nullable();
            $table->timestamps();
        });

        Schema::create('subject_access_withholds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subject_access_request_id')->constrained('subject_access_requests')->cascadeOnDelete();
            $table->string('item_key');
            $table->string('item_label');
            $table->string('reason', 64);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subject_access_withholds');
        Schema::dropIfExists('subject_access_requests');
    }
};
