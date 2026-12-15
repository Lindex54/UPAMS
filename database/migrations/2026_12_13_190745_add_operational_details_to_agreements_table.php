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
        Schema::table('agreements', function (Blueprint $table) {
            $table->string('agreement_type')->nullable()->after('title');
            $table->string('beneficiary_party')->nullable()->after('agreement_type');
            $table->string('asset_property')->nullable()->after('beneficiary_party');
            $table->string('consideration_fee')->nullable()->after('expires_at');
            $table->string('approval_route')->nullable()->after('consideration_fee');
            $table->string('renewal_notice_period')->nullable()->after('approval_route');
            $table->text('agreement_terms')->nullable()->after('renewal_notice_period');
            $table->string('responsible_unit')->nullable()->after('agreement_terms');
            $table->string('record_owner')->nullable()->after('responsible_unit');
            $table->text('administrative_notes')->nullable()->after('record_owner');

            $table->index('agreement_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('agreements', function (Blueprint $table) {
            $table->dropIndex(['agreement_type']);
            $table->dropColumn([
                'agreement_type',
                'beneficiary_party',
                'asset_property',
                'consideration_fee',
                'approval_route',
                'renewal_notice_period',
                'agreement_terms',
                'responsible_unit',
                'record_owner',
                'administrative_notes',
            ]);
        });
    }
};
