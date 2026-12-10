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
   // Dans le fichier de migration
public function up()
{
    if (DB::getDriverName() === 'mysql') {
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('client', 'opticien', 'admin', 'superadmin') DEFAULT 'client'");
        return;
    }

    // SQLite (tests) : MODIFY n'existe pas ; on retire la contrainte CHECK de l'enum.
    Schema::table('users', fn (Blueprint $table) => $table->string('role')->default('client')->change());
}
public function down()
{
    if (DB::getDriverName() === 'mysql') {
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('client', 'opticien', 'admin') DEFAULT 'client'");
    }
}
};
