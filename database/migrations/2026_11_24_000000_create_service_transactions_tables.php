<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ER "SERVICE TRANSACTION". One row per completed appointment (appointment_id is UNIQUE).
        // The ER's ServicesRendered / ServicePrices columns live in service_transaction_items,
        // because one appointment can include several services.
        Schema::create('service_transactions', function (Blueprint $table) {
            $table->id('transaction_id');
            $table->foreignId('appointment_id')->constrained('appointments', 'appointment_id')->cascadeOnDelete();
            $table->foreignId('staff_id')->nullable()->constrained('staff', 'staff_id')->nullOnDelete(); // who recorded it
            $table->decimal('total_amount', 10, 2);   // computed by the server from the items, never taken from the browser
            $table->date('transaction_date');
            $table->timestamps();

            $table->unique('appointment_id');
            $table->index('transaction_date');
        });

        // One row per service on the transaction. The price is copied here as it was at the time,
        // so changing config/clinic.php later never rewrites old transactions.
        Schema::create('service_transaction_items', function (Blueprint $table) {
            $table->id('item_id');
            $table->foreignId('transaction_id')->constrained('service_transactions', 'transaction_id')->cascadeOnDelete();
            $table->string('service_name', 120);         // ER ServicesRendered
            $table->decimal('service_price', 10, 2);     // ER ServicePrices
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_transaction_items');
        Schema::dropIfExists('service_transactions');
    }
};
