<?php

namespace App\Http\Middleware;

use App\Models\Employee;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmployeeMobileAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('mobile.login');
        }

        $employee = Employee::query()
            ->where('user_id', $user->id)
            ->where('status', 'aktif')
            ->first();

        if ($user->status !== 'aktif' || ! $employee) {
            return redirect()->route('mobile.login')
                ->with('error', 'Akun ini belum ditautkan ke pegawai aktif. Hubungi administrator.');
        }

        $request->attributes->set('mobileEmployee', $employee);

        return $next($request);
    }
}
