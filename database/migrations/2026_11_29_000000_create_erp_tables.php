<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Staff accounts for the ERP. Separate from the website's "users" table.
        Schema::create('erp_staff', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('role', 32)->index();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('erp_estates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('address')->nullable();
            $table->text('description')->nullable();
            $table->decimal('default_plot_price', 15, 2)->default(0);
            $table->decimal('default_plot_size_sqm', 10, 2)->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('erp_clients', function (Blueprint $table) {
            $table->id();
            $table->string('client_no')->nullable()->unique();
            $table->string('full_name');
            $table->string('email')->nullable()->index();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->string('occupation')->nullable();
            $table->string('next_of_kin_name')->nullable();
            $table->string('next_of_kin_phone')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('erp_staff')->nullOnDelete();
            $table->timestamps();
        });

        // A client's purchase of land or a building in an estate, paid in instalments.
        Schema::create('erp_purchases', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->nullable()->unique();
            $table->foreignId('client_id')->constrained('erp_clients')->cascadeOnDelete();
            $table->foreignId('estate_id')->constrained('erp_estates')->restrictOnDelete();
            $table->unsignedBigInteger('plot_id')->nullable();
            $table->string('property_type', 20)->default('land'); // land | building
            $table->decimal('total_amount', 15, 2);
            $table->unsignedSmallInteger('plan_months')->default(1);
            $table->date('start_date');
            $table->foreignId('marketer_id')->nullable()->constrained('erp_staff')->nullOnDelete();
            $table->string('status', 20)->default('active'); // active | cancelled
            $table->timestamp('allocated_at')->nullable();
            $table->foreignId('allocated_by')->nullable()->constrained('erp_staff')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('erp_staff')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('erp_plots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained('erp_estates')->cascadeOnDelete();
            $table->string('plot_number');
            $table->decimal('size_sqm', 10, 2)->nullable();
            $table->decimal('price', 15, 2)->default(0);
            $table->foreignId('purchase_id')->nullable()->unique()->constrained('erp_purchases')->nullOnDelete();
            $table->timestamps();

            $table->unique(['estate_id', 'plot_number']);
        });

        Schema::table('erp_purchases', function (Blueprint $table) {
            $table->foreign('plot_id')->references('id')->on('erp_plots')->nullOnDelete();
        });

        Schema::create('erp_payments', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_no')->nullable()->unique();
            $table->string('verify_token', 64)->unique();
            $table->foreignId('purchase_id')->constrained('erp_purchases')->cascadeOnDelete();
            $table->decimal('amount', 15, 2);
            $table->date('payment_date');
            $table->string('method', 30);
            $table->string('bank_name')->nullable();
            $table->string('transaction_ref')->nullable();
            $table->string('teller_path')->nullable();
            $table->string('teller_original_name')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('erp_staff')->nullOnDelete();
            $table->timestamp('emailed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('erp_documents', function (Blueprint $table) {
            $table->id();
            $table->string('document_no')->nullable()->unique();
            $table->string('verify_token', 64)->unique();
            $table->foreignId('purchase_id')->constrained('erp_purchases')->cascadeOnDelete();
            $table->string('type', 40);
            $table->foreignId('generated_by')->nullable()->constrained('erp_staff')->nullOnDelete();
            $table->timestamp('emailed_at')->nullable();
            $table->string('emailed_to')->nullable();
            $table->timestamps();

            $table->index(['purchase_id', 'type']);
        });

        Schema::create('erp_broadcasts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body');
            $table->foreignId('sent_by')->nullable()->constrained('erp_staff')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('erp_broadcasts');
        Schema::dropIfExists('erp_documents');
        Schema::dropIfExists('erp_payments');
        Schema::table('erp_purchases', function (Blueprint $table) {
            $table->dropForeign(['plot_id']);
        });
        Schema::dropIfExists('erp_plots');
        Schema::dropIfExists('erp_purchases');
        Schema::dropIfExists('erp_clients');
        Schema::dropIfExists('erp_estates');
        Schema::dropIfExists('erp_staff');
    }
};
