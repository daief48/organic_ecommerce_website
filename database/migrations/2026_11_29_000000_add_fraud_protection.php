<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('ip_address', 45)->nullable()->index();
            $table->index('transaction_id');
            // part payment taken before a cash on delivery order; its TrxID is kept in transaction_id
            $table->decimal('advance_amount', 10, 2)->default(0);
            $table->string('advance_method', 10)->nullable();
            $table->timestamp('advance_verified_at')->nullable();
            $table->string('call_status', 20)->nullable();
            $table->string('call_note', 200)->nullable();
            $table->timestamp('called_at')->nullable();
            $table->unsignedSmallInteger('call_attempts')->default(0);
            $table->string('cancel_reason', 30)->nullable();
        });

        Schema::create('blocked_phones', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 20)->unique();
            $table->string('reason', 200)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocked_phones');
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['ip_address']);
            $table->dropIndex(['transaction_id']);
            $table->dropColumn(['ip_address', 'advance_amount', 'advance_method', 'advance_verified_at', 'call_status', 'call_note', 'called_at', 'call_attempts', 'cancel_reason']);
        });
    }
};
