<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAddressCompleted
{
    /**
     * Force pelanggan to complete their address before using the portal.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $pelanggan = $user?->pelanggan;
        $alamatLengkap = $pelanggan
            && filled($pelanggan->alamat)
            && filled($pelanggan->latitude)
            && filled($pelanggan->longitude);

        if (
            $user
            && $user->role === 'pelanggan'
            && ! $alamatLengkap
            && ! $request->routeIs('pelanggan.alamat.show', 'pelanggan.alamat.update')
        ) {
            return redirect()->route('pelanggan.alamat.show');
        }

        return $next($request);
    }
}
