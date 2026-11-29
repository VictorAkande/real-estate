<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Payment Reporters: every receipt or document the ERP emails to a client.
        Schema::create('erp_email_logs', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 30); // receipt | document
            $table->foreignId('client_id')->nullable()->constrained('erp_clients')->nullOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('erp_payments')->nullOnDelete();
            $table->foreignId('document_id')->nullable()->constrained('erp_documents')->nullOnDelete();
            $table->string('recipient');
            $table->string('subject');
            $table->string('status', 20); // sent | failed
            $table->string('error')->nullable();
            $table->foreignId('sent_by')->nullable()->constrained('erp_staff')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('erp_email_logs');
    }
};
