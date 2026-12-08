<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Permission::firstOrCreate(['name' => 'portaria']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
