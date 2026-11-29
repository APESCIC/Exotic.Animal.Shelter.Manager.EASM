<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cites_certificates', function (Blueprint $table) {
            $table->string('article10_scope', 32)->nullable()->after('type');
        });
    }

    public function down(): void
    {
        Schema::table('cites_certificates', function (Blueprint $table) {
            $table->dropColumn('article10_scope');
        });
    }
};
