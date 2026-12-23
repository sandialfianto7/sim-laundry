<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateKeluhanRequest;
use App\Models\Keluhan;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KeluhanController extends Controller
{
    public function index(Request $request): View
    {
        $query = Keluhan::with(['transaksiLaundry.pelanggan'])->latest();

        $status = $this->stringFilter($request, 'status');
        if ($status !== '') {
            $query->where('status', $status);
        }

        $keluhans = $query->paginate(15)->withQueryString();

        return view('keluhan.index', compact('keluhans', 'status'));
    }

    public function show(Keluhan $keluhan): View
    {
        $keluhan->load(['transaksiLaundry.pelanggan', 'penangani']);
        return view('keluhan.show', compact('keluhan'));
    }

    public function update(UpdateKeluhanRequest $request, Keluhan $keluhan): RedirectResponse
    {
        $this->authorize('update', $keluhan);

        $before = $keluhan->only(['status', 'tindak_lanjut']);

        $keluhan->update([
            'status'         => $request->status,
            'tindak_lanjut'  => $request->tindak_lanjut,
            'ditangani_oleh' => auth()->id(),
        ]);

        AuditService::log(
            'keluhan_ditindaklanjuti',
            $keluhan,
            "Keluhan #{$keluhan->id} diperbarui ke {$keluhan->status}",
            $before,
            $keluhan->only(['status', 'tindak_lanjut'])
        );

        return back()->with('success', 'Keluhan berhasil diperbarui.');
    }
}
