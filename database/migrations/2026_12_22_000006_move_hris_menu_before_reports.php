<?php

use App\Models\Menu;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Menu::where('name', 'HRIS')
            ->whereNull('parent_id')
            ->update(['seq' => 29]);
    }

    public function down(): void
    {
        Menu::where('name', 'HRIS')
            ->whereNull('parent_id')
            ->update(['seq' => 50]);
    }
};
