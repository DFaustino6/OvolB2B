<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending')->after('customer_group_id');
            $table->foreignId('admin_customer_id')->nullable()->constrained('customers')->nullOnDelete()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropForeign(['admin_customer_id']);
            $table->dropColumn(['status', 'admin_customer_id']);
        });
    }
};
