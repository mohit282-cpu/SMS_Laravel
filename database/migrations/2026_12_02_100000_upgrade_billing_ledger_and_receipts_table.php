<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('payment_records')) {
            Schema::table('payment_records', function (Blueprint $table) {
                if (!Schema::hasColumn('payment_records', 'amount_override')) {
                    $table->decimal('amount_override', 12, 2)->nullable()->after('payment_id');
                }
                if (!Schema::hasColumn('payment_records', 'voided_at')) {
                    $table->timestamp('voided_at')->nullable()->after('paid');
                }
                if (!Schema::hasColumn('payment_records', 'void_reason')) {
                    $table->string('void_reason', 255)->nullable()->after('voided_at');
                }
            });
        }

        if (Schema::hasTable('receipts')) {
            Schema::table('receipts', function (Blueprint $table) {
                if (!Schema::hasColumn('receipts', 'paid_at')) {
                    $col = $table->timestamp('paid_at')->nullable();
                    if (Schema::hasColumn('receipts', 'year')) {
                        $col->after('year');
                    }
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('payment_records')) {
            Schema::table('payment_records', function (Blueprint $table) {
                $cols = array_values(array_filter([
                    Schema::hasColumn('payment_records', 'amount_override') ? 'amount_override' : null,
                    Schema::hasColumn('payment_records', 'voided_at') ? 'voided_at' : null,
                    Schema::hasColumn('payment_records', 'void_reason') ? 'void_reason' : null,
                ]));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('receipts')) {
            Schema::table('receipts', function (Blueprint $table) {
                if (Schema::hasColumn('receipts', 'paid_at')) {
                    $table->dropColumn('paid_at');
                }
            });
        }
    }
};
