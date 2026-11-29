<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable()->change();
            $table->boolean('disabled')->default(false)->after('role');
            $table->string('oidc_sub')->nullable()->unique()->after('disabled');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['oidc_sub']);
            $table->dropColumn(['disabled', 'oidc_sub']);
            $table->string('password')->nullable(false)->change();
        });
    }
};
