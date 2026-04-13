<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('fname', 100)->nullable()->after('name');
            $table->string('mname', 100)->nullable()->after('fname');
            $table->string('lname', 100)->nullable()->after('mname');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['fname', 'mname', 'lname']);
        });
    }
};
