<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreChatRequest;
use App\Models\ChatPesanan;
use App\Models\TransaksiLaundry;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;

class ChatController extends Controller
{
    private function transaksiQuery()
    {
        $query = TransaksiLaundry::query();
        $user = auth()->user();

        if ($user->isPelanggan()) {
            $query->where('pelanggan_id', $user->pelanggan?->id);
        }

        return $query;
    }

    private function tandaiDibaca(TransaksiLaundry $transaksi): void
    {
        $query = ChatPesanan::where('transaksi_id', $transaksi->id);

        if (auth()->user()->isPelanggan()) {
            $query->untukPelanggan()->update(['dibaca_pelanggan_at' => now()]);
        } else {
            $query->untukPetugas()->update(['dibaca_petugas_at' => now()]);
        }
    }

    public function index(): View
    {
        $user = auth()->user();
        $transaksis = $this->transaksiQuery()
            ->where(function ($query) {
                $query->whereIn('status_proses', ['cuci', 'setrika', 'siap_diambil', 'diantar'])
                    ->orWhereHas('chatPesanans');
            })
            ->with(['pelanggan', 'chatPesanans' => fn ($query) => $query->latest()->limit(1)])
            ->withCount(['chatPesanans as belum_dibaca' => function ($query) use ($user) {
                if ($user->isPelanggan()) {
                    $query->untukPelanggan();
                } else {
                    $query->untukPetugas();
                }
            }])
            ->orderByDesc('belum_dibaca')
            ->latest('updated_at')
            ->paginate(15);

        return view('chat.index', compact('transaksis'));
    }

    public function show(TransaksiLaundry $transaksi): View
    {
        $this->authorize('view', $transaksi);

        $transaksi->load(['pelanggan', 'chatPesanans.pengirim']);

        // Tandai dibaca dilakukan oleh polling /chat/{id}/messages, bukan saat
        // halaman dibuka, agar prefetch/crawler tidak mengubah data.
        return view('chat.show', compact('transaksi'));
    }

    public function store(StoreChatRequest $request, TransaksiLaundry $transaksi): RedirectResponse
    {
        $this->authorize('chat', $transaksi);

        $user = auth()->user();
        $pesan = $request->string('pesan')->trim()->toString();

        DB::transaction(function () use ($transaksi, $user, $pesan) {
            $chat = ChatPesanan::create([
                'transaksi_id' => $transaksi->id,
                'pengirim_id' => $user->id,
                'peran' => $user->role,
                'pesan' => $pesan,
                'dibaca_pelanggan_at' => $user->isPelanggan() ? now() : null,
                'dibaca_petugas_at' => $user->isPelanggan() ? null : now(),
            ]);

            AuditService::log(
                'chat_dikirim',
                $chat,
                "Pesan chat untuk resi {$transaksi->no_resi} dikirim.",
                null,
                ['transaksi_id' => $transaksi->id, 'peran' => $user->role]
            );
        });

        return back()->with('success', 'Pesan berhasil dikirim.');
    }

    public function messages(Request $request, TransaksiLaundry $transaksi): JsonResponse
    {
        $this->authorize('view', $transaksi);

        $after = max(0, (int) $request->query('after', 0));
        $peranSaya = auth()->user()->role;

        $messages = ChatPesanan::with('pengirim:id,name,role')
            ->where('transaksi_id', $transaksi->id)
            ->where('id', '>', $after)
            ->orderBy('id')
            ->limit(50)
            ->get()
            ->map(fn (ChatPesanan $chat) => [
                'id' => $chat->id,
                'pesan' => $chat->pesan,
                'peran' => $chat->peran,
                'pengirim' => $chat->pengirim?->name ?? 'Petugas',
                'waktu' => $chat->created_at?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('H:i'),
                'own' => $chat->peran === $peranSaya,
            ]);

        $this->tandaiDibaca($transaksi);

        return response()->json(['messages' => $messages]);
    }
}
