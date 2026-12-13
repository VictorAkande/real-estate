<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Set when someone else chose the password (deploy, HR, erp:testers):
        // the staff member must pick their own before using the ERP.
        Schema::table('erp_staff', function (Blueprint $table) {
            $table->boolean('must_change_password')->default(false)->after('password');
        });

        // The existing tester accounts all share a known password.
        DB::table('erp_staff')->where('email', 'like', 'tester.%')->update(['must_change_password' => true]);
    }

    public function down(): void
    {
        Schema::table('erp_staff', function (Blueprint $table) {
            $table->dropColumn('must_change_password');
        });
    }
};
