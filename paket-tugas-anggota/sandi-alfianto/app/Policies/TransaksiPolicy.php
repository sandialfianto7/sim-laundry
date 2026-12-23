<?php

namespace App\Policies;

use App\Models\TransaksiLaundry;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class TransaksiPolicy
{
    use HandlesAuthorization;

    public function view(User $user, TransaksiLaundry $transaksi): bool
    {
        if ($user->isAdmin() || $user->isKasir()) {
            return true;
        }

        // Pelanggan can only view their own transactions
        return $user->isPelanggan()
            && $transaksi->pelanggan
            && (int) $transaksi->pelanggan->user_id === (int) $user->id;
    }

    /**
     * Chat is open to the owner and staff only while the order is processed.
     */
    public function chat(User $user, TransaksiLaundry $transaksi): bool
    {
        return $this->view($user, $transaksi) && $transaksi->bisaChat();
    }
}
