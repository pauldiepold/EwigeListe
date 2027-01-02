<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Den Facebook-Login gibt es nicht mehr (#142), und die URL des Profilbilds nutzt die App nirgends (#144).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('socialite_users')->where('provider', 'facebook')->delete();

        Schema::table('socialite_users', function (Blueprint $table) {
            $table->dropColumn('avatar');
        });
    }

    /**
     * Die gelöschten Zeilen und URLs kommen nicht zurück.
     */
    public function down(): void
    {
        Schema::table('socialite_users', function (Blueprint $table) {
            $table->string('avatar')->nullable()->after('email');
        });
    }
};
