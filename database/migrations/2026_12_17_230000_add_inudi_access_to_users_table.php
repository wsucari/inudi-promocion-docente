<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 40)->nullable()->unique();
            $table->string('role', 20)->default('docente');
            $table->boolean('active')->default(true);
            $table->boolean('must_change_password')->default(true);
            $table->unsignedBigInteger('auth_version')->default(1);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn(['username','role','active','must_change_password','auth_version']);
        });
    }
};
