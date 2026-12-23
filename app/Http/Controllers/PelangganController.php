<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePelangganRequest;
use App\Http\Requests\UpdatePelangganRequest;
use App\Models\Pelanggan;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PelangganController extends Controller
{
    public function index(Request $request): View
    {
        $query = Pelanggan::with('user')->latest();

        $search = $this->stringFilter($request, 'search');
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('no_telepon', 'like', "%{$search}%");
            });
        }

        $pelanggans = $query->paginate(15)->withQueryString();

        return view('pelanggan.index', compact('pelanggans', 'search'));
    }

    public function create(): View
    {
        return view('pelanggan.create');
    }

    public function store(StorePelangganRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $user = null;

            if ($request->boolean('create_user')) {
                $user = User::create([
                    'name'     => $request->nama,
                    'email'    => $request->email,
                    'password' => Hash::make($request->password),
                    'role'     => 'pelanggan',
                ]);
            }

            $attributes = [
                'nama'       => $request->nama,
                'no_telepon' => $request->no_telepon,
                'alamat'     => $request->alamat,
            ];
            $pelanggan = $user
                ? $user->pelanggan()->create($attributes)
                : Pelanggan::create($attributes);

            AuditService::log(
                'pelanggan_dibuat',
                $pelanggan,
                "Menambah pelanggan {$pelanggan->nama}",
                null,
                $pelanggan->only(['nama', 'no_telepon', 'alamat', 'user_id'])
            );
        });

        return redirect()->route('pelanggan.index')
            ->with('success', 'Pelanggan berhasil ditambahkan.');
    }

    public function show(Pelanggan $pelanggan): View
    {
        $pelanggan->load(['transaksiLaundry' => fn ($q) => $q->latest()->take(10)]);
        return view('pelanggan.show', compact('pelanggan'));
    }

    public function edit(Pelanggan $pelanggan): View
    {
        return view('pelanggan.edit', compact('pelanggan'));
    }

    public function update(UpdatePelangganRequest $request, Pelanggan $pelanggan): RedirectResponse
    {
        $before = $pelanggan->only(['nama', 'no_telepon', 'alamat']);
        $pelanggan->update($request->only('nama', 'no_telepon', 'alamat'));

        AuditService::log(
            'pelanggan_diubah',
            $pelanggan,
            "Mengubah data pelanggan {$pelanggan->nama}",
            $before,
            $pelanggan->only(['nama', 'no_telepon', 'alamat'])
        );

        return redirect()->route('pelanggan.index')
            ->with('success', 'Pelanggan berhasil diperbarui.');
    }
}
