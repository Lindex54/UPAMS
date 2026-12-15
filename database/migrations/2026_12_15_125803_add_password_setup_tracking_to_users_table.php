<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('password_set_at')->nullable()->after('password');
            $table->timestamp('setup_email_sent_at')->nullable()->after('password_set_at');
        });

        $pendingSetupEmails = DB::table('password_reset_tokens')->pluck('email');

        $completedUsers = DB::table('users');

        if ($pendingSetupEmails->isNotEmpty()) {
            $completedUsers->whereNotIn('email', $pendingSetupEmails);
        }

        $completedUsers->update(['password_set_at' => now()]);

        DB::table('password_reset_tokens')
            ->whereIn('email', $pendingSetupEmails)
            ->orderBy('email')
            ->each(function (object $reset): void {
                DB::table('users')
                    ->where('email', $reset->email)
                    ->update(['setup_email_sent_at' => $reset->created_at ?? now()]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['password_set_at', 'setup_email_sent_at']);
        });
    }
};
