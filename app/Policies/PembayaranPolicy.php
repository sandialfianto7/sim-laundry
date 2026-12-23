<?php

namespace App\Policies;

use App\Models\Pembayaran;
use App\Models\TransaksiLaundry;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class PembayaranPolicy
{
    use HandlesAuthorization;

    public function create(User $user, TransaksiLaundry $transaksi): bool
    {
        if (! $user->isPelanggan()) {
            return false;
        }

        $ownedByUser = $transaksi->pelanggan
            && (int) $transaksi->pelanggan->user_id === (int) $user->id;

        return $ownedByUser && $transaksi->sisaTersedia() > 0;
    }
}
