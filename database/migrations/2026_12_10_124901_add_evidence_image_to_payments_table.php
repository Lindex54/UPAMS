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
        Schema::table('payments', function (Blueprint $table) {
            $table->string('evidence_path')->nullable()->after('notes');
            $table->string('evidence_original_name')->nullable()->after('evidence_path');
            $table->string('evidence_mime_type', 100)->nullable()->after('evidence_original_name');
            $table->unsignedBigInteger('evidence_size')->nullable()->after('evidence_mime_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn([
                'evidence_path',
                'evidence_original_name',
                'evidence_mime_type',
                'evidence_size',
            ]);
        });
    }
};
