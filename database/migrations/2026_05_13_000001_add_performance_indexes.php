<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // tas_files indexes
        Schema::table('tas_files', function (Blueprint $table) {
            $table->index('status');
            $table->index('date_received');
            $table->index('apprehending_officer');
            $table->index('plate_no');
            $table->index('created_at');
        });

        // admitteds indexes
        Schema::table('admitteds', function (Blueprint $table) {
            $table->index('status');
            $table->index('date_received');
            $table->index('created_at');
        });

        // archives indexes
        Schema::table('archives', function (Blueprint $table) {
            $table->index('status');
            $table->index('date_received');
            $table->index('created_at');
        });

        // users indexes
        Schema::table('users', function (Blueprint $table) {
            $table->index('username');
            $table->index('role');
            $table->index('isactive');
        });
    }

    public function down(): void
    {
        Schema::table('tas_files', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['date_received']);
            $table->dropIndex(['apprehending_officer']);
            $table->dropIndex(['plate_no']);
            $table->dropIndex(['created_at']);
        });

        Schema::table('admitteds', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['date_received']);
            $table->dropIndex(['created_at']);
        });

        Schema::table('archives', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['date_received']);
            $table->dropIndex(['created_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['username']);
            $table->dropIndex(['role']);
            $table->dropIndex(['isactive']);
        });
    }
};
