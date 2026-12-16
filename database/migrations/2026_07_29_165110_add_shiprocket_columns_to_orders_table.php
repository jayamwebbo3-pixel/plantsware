<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('shipment_method', ['manual', 'shiprocket'])->default('manual')->after('tracking_link');
            $table->string('shiprocket_order_id')->nullable()->after('shipment_method');
            $table->string('shiprocket_shipment_id')->nullable()->after('shiprocket_order_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['shipment_method', 'shiprocket_order_id', 'shiprocket_shipment_id']);
        });
    }
};
