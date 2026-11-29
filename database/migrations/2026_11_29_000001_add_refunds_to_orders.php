<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // empty while a cancelled order that took money still waits for a decision
            $table->string('refund_status', 20)->nullable()->index();
            $table->decimal('refund_amount', 10, 2)->default(0);
            $table->string('refund_method', 10)->nullable();
            $table->string('refund_trx', 60)->nullable()->unique();
            $table->string('refund_note', 200)->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->foreignId('refund_user_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('refund_user_id');
            $table->dropUnique(['refund_trx']);
            $table->dropIndex(['refund_status']);
            $table->dropColumn(['refund_status', 'refund_amount', 'refund_method', 'refund_trx', 'refund_note', 'refunded_at']);
        });
    }
};
