<?php

use App\Models\Menu;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $roles = 'superadmin;admin;keuangan';
        $ensure = function (string $name, ?string $link, string $icon, int $seq, ?int $parentId = null) use ($roles): Menu {
            $menu = Menu::withTrashed()
                ->where('name', $name)
                ->where('parent_id', $parentId)
                ->first();

            if (! $menu) {
                $menu = new Menu(['name' => $name, 'role' => $roles]);
            } elseif ($menu->trashed()) {
                $menu->restore();
            }

            $menu->link = $link;
            $menu->icon = $icon;
            $menu->seq = $seq;
            $menu->parent_id = $parentId;
            if (! $menu->role) {
                $menu->role = $roles;
            }
            $menu->save();

            return $menu;
        };

        $hris = $ensure('HRIS', null, 'bi bi-person-workspace', 50);
        foreach ([
            ['Jam Kerja', 'hris.work-hours', 'bi bi-clock'],
            ['Data Absensi', 'hris.attendance', 'bi bi-calendar-check'],
            ['Pengajuan Izin', 'hris.leave-requests', 'bi bi-calendar2-minus'],
            ['Master Gaji', 'hris.salary-master', 'bi bi-cash-coin'],
            ['Bonus', 'hris.bonuses', 'bi bi-gift'],
            ['Payroll', 'hris.payroll', 'bi bi-receipt'],
        ] as $index => [$name, $link, $icon]) {
            $ensure($name, $link, $icon, 51 + $index, $hris->id);
        }
    }

    public function down(): void
    {
        // Navigation data is application configuration and is intentionally retained on rollback.
    }
};
