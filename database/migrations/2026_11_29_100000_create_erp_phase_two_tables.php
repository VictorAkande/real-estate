<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // HR record fields on each staff account.
        Schema::table('erp_staff', function (Blueprint $table) {
            $table->string('staff_no')->nullable()->unique()->after('id');
            $table->string('job_title')->nullable()->after('role');
            $table->string('department')->nullable()->after('job_title');
            $table->date('date_employed')->nullable()->after('department');
            $table->string('address')->nullable()->after('date_employed');
            $table->string('next_of_kin_name')->nullable()->after('address');
            $table->string('next_of_kin_phone')->nullable()->after('next_of_kin_name');
            // Drivers
            $table->string('license_number')->nullable()->after('next_of_kin_phone');
            $table->date('license_expiry')->nullable()->after('license_number');
            $table->string('vehicle')->nullable()->after('license_expiry');
        });

        Schema::create('erp_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('erp_staff')->cascadeOnDelete();
            $table->date('date');
            $table->timestamp('clock_in_at');
            $table->timestamp('clock_out_at')->nullable();
            $table->string('clock_in_via', 20)->default('self'); // self | kiosk
            $table->string('clock_out_via', 20)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->unique(['staff_id', 'date']);
            $table->index('date');
        });

        Schema::create('erp_sites', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('location')->nullable();
            $table->foreignId('estate_id')->nullable()->constrained('erp_estates')->nullOnDelete();
            $table->foreignId('supervisor_id')->nullable()->constrained('erp_staff')->nullOnDelete();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('erp_materials', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('unit', 30); // bags, tonnes, pieces, trips…
            $table->decimal('reorder_level', 14, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('erp_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained('erp_sites')->cascadeOnDelete();
            $table->foreignId('material_id')->constrained('erp_materials')->restrictOnDelete();
            $table->string('type', 20); // received | issued
            $table->decimal('quantity', 14, 2);
            $table->date('movement_date');
            $table->string('party')->nullable(); // supplier for received, person/team for issued
            $table->string('purpose')->nullable(); // what issued materials are for
            $table->string('reference')->nullable(); // waybill / requisition no.
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('erp_staff')->nullOnDelete();
            $table->timestamps();

            $table->index(['site_id', 'material_id']);
        });

        Schema::create('erp_staff_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('erp_staff')->cascadeOnDelete();
            $table->date('week_start'); // Monday of the week reported on
            $table->text('accomplishments');
            $table->text('challenges')->nullable();
            $table->text('next_week_plan')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('erp_staff')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_comment')->nullable();
            $table->timestamps();

            $table->unique(['staff_id', 'week_start']);
        });

        Schema::create('erp_staff_queries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('erp_staff')->cascadeOnDelete();
            $table->foreignId('issued_by')->nullable()->constrained('erp_staff')->nullOnDelete();
            $table->string('subject');
            $table->text('body');
            $table->date('respond_by')->nullable();
            $table->text('response')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->string('status', 20)->default('open'); // open | responded | closed
            $table->text('outcome')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('erp_staff_queries');
        Schema::dropIfExists('erp_staff_reports');
        Schema::dropIfExists('erp_stock_movements');
        Schema::dropIfExists('erp_materials');
        Schema::dropIfExists('erp_sites');
        Schema::dropIfExists('erp_attendances');

        Schema::table('erp_staff', function (Blueprint $table) {
            $table->dropUnique(['staff_no']);
            $table->dropColumn(['staff_no', 'job_title', 'department', 'date_employed', 'address', 'next_of_kin_name', 'next_of_kin_phone', 'license_number', 'license_expiry', 'vehicle']);
        });
    }
};
