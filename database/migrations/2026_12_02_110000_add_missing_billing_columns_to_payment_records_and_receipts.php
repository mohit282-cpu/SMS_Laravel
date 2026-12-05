<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        if (Schema::hasTable('payment_records')) {
            Schema::table('payment_records', function (Blueprint $table) {
                if (!Schema::hasColumn('payment_records', 'remarks')) {
                    $table->text('remarks')->nullable()->after('waiver_reason');
                }
                if (!Schema::hasColumn('payment_records', 'updated_by')) {
                    $table->unsignedBigInteger('updated_by')->nullable()->after('remarks');
                }
            });
        }

        if (Schema::hasTable('receipts')) {
            Schema::table('receipts', function (Blueprint $table) {
                if (!Schema::hasColumn('receipts', 'receipt_no')) {
                    $table->string('receipt_no', 60)->nullable()->after('pr_id');
                }
                if (!Schema::hasColumn('receipts', 'payment_method')) {
                    $table->string('payment_method', 40)->nullable()->after('balance');
                }
                if (!Schema::hasColumn('receipts', 'reference_no')) {
                    $table->string('reference_no', 100)->nullable()->after('payment_method');
                }
                if (!Schema::hasColumn('receipts', 'remarks')) {
                    $table->text('remarks')->nullable()->after('reference_no');
                }
                if (!Schema::hasColumn('receipts', 'received_by')) {
                    $table->unsignedBigInteger('received_by')->nullable()->after('remarks');
                }
                if (!Schema::hasColumn('receipts', 'sent_to_student')) {
                    $table->boolean('sent_to_student')->default(false)->after('received_by');
                }
                if (!Schema::hasColumn('receipts', 'sent_to_parent')) {
                    $table->boolean('sent_to_parent')->default(false)->after('sent_to_student');
                }
                if (!Schema::hasColumn('receipts', 'sent_at')) {
                    $table->timestamp('sent_at')->nullable()->after('sent_to_parent');
                }
                if (!Schema::hasColumn('receipts', 'paid_at')) {
                    $table->timestamp('paid_at')->nullable()->after('sent_at');
                }
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('payment_records')) {
            Schema::table('payment_records', function (Blueprint $table) {
                $cols = array_values(array_filter([
                    Schema::hasColumn('payment_records', 'remarks') ? 'remarks' : null,
                    Schema::hasColumn('payment_records', 'updated_by') ? 'updated_by' : null,
                ]));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('receipts')) {
            Schema::table('receipts', function (Blueprint $table) {
                $cols = array_values(array_filter([
                    Schema::hasColumn('receipts', 'receipt_no') ? 'receipt_no' : null,
                    Schema::hasColumn('receipts', 'payment_method') ? 'payment_method' : null,
                    Schema::hasColumn('receipts', 'reference_no') ? 'reference_no' : null,
                    Schema::hasColumn('receipts', 'remarks') ? 'remarks' : null,
                    Schema::hasColumn('receipts', 'received_by') ? 'received_by' : null,
                    Schema::hasColumn('receipts', 'sent_to_student') ? 'sent_to_student' : null,
                    Schema::hasColumn('receipts', 'sent_to_parent') ? 'sent_to_parent' : null,
                    Schema::hasColumn('receipts', 'sent_at') ? 'sent_at' : null,
                ]));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
