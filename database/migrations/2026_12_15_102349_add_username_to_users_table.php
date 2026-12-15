<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable()->unique()->after('name');
        });

        $usedUsernames = [];

        DB::table('users')
            ->select(['id', 'email'])
            ->orderBy('id')
            ->get()
            ->each(function (object $user) use (&$usedUsernames): void {
                $base = Str::of(Str::before((string) $user->email, '@'))
                    ->lower()
                    ->replaceMatches('/[^a-z0-9._-]+/', '.')
                    ->trim('.-_')
                    ->limit(40, '')
                    ->toString();

                if (strlen($base) < 3) {
                    $base = 'user'.$user->id;
                }

                $username = $base;
                $suffix = 1;

                while (isset($usedUsernames[$username])) {
                    $username = Str::limit($base, 44, '').'-'.$user->id.'-'.$suffix;
                    $suffix++;
                }

                $usedUsernames[$username] = true;

                DB::table('users')->where('id', $user->id)->update(['username' => $username]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
