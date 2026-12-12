<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('settings', 'nama_direktur')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->string('nama_direktur')->nullable()->after('bank_account_name');
            });
        }

        $roles = 'superadmin;admin;keuangan;gudang';
        $settingsMenu = DB::table('menus')
            ->whereNull('deleted_at')
            ->where('name', 'SETTING')
            ->first();

        if (! $settingsMenu) {
            $settingsMenuId = DB::table('menus')->insertGetId([
                'name' => 'SETTING',
                'link' => null,
                'icon' => 'bi bi-gear',
                'role' => $roles,
                'seq' => 40,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $settingsMenuId = $settingsMenu->id;
        }

        $configMenu = DB::table('menus')
            ->whereNull('deleted_at')
            ->where(function ($query) {
                $query->where('link', 'settings.company')
                    ->orWhere('name', 'Config System');
            })
            ->first();

        $menuValues = [
            'name' => 'Config System',
            'link' => 'settings.company',
            'icon' => 'bi bi-sliders',
            'parent_id' => $settingsMenuId,
            'role' => $configMenu?->role ?: $roles,
            'seq' => 44,
            'updated_at' => now(),
        ];

        if ($configMenu) {
            DB::table('menus')->where('id', $configMenu->id)->update($menuValues);
        } else {
            DB::table('menus')->insert($menuValues + ['created_at' => now()]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('settings', 'nama_direktur')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->dropColumn('nama_direktur');
            });
        }
    }
};
