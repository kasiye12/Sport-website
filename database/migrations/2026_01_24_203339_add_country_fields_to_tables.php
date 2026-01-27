<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Add country to teams
        if (!Schema::hasColumn('teams', 'country')) {
            Schema::table('teams', function (Blueprint $table) {
                $table->string('country')->nullable()->after('stadium');
            });
        }
        
        // Add country to leagues if not exists
        if (!Schema::hasColumn('leagues', 'country')) {
            Schema::table('leagues', function (Blueprint $table) {
                $table->string('country')->nullable()->after('logo');
            });
        }
    }

    public function down()
    {
        // Remove country from teams
        Schema::table('teams', function (Blueprint $table) {
            $table->dropColumn('country');
        });
        
        // Remove country from leagues
        Schema::table('leagues', function (Blueprint $table) {
            $table->dropColumn('country');
        });
    }
};