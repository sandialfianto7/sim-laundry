<?php

namespace App\Policies;

use App\Models\Keluhan;
use App\Models\TransaksiLaundry;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class KeluhanPolicy
{
    use HandlesAuthorization;

    public function create(User $user, TransaksiLaundry $transaksi): bool
    {
        if (! $user->isPelanggan()) {
            return false;
        }

        return $transaksi->pelanggan
            && (int) $transaksi->pelanggan->user_id === (int) $user->id;
    }

    public function update(User $user, Keluhan $keluhan): bool
    {
        return $user->isAdmin() || $user->isKasir();
    }
}
