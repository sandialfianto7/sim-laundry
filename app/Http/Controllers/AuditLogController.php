<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::with('user')->latest('created_at');

        if ($aksi = $this->stringFilter($request, 'aksi')) {
            $query->where('aksi', $aksi);
        }

        if ($userId = $this->stringFilter($request, 'user_id')) {
            $query->where('user_id', $userId);
        }

        if ($tanggalAwal = $this->dateFilter($request, 'tanggal_awal')) {
            $query->whereDate('created_at', '>=', $tanggalAwal);
        }

        if ($tanggalAkhir = $this->dateFilter($request, 'tanggal_akhir')) {
            $query->whereDate('created_at', '<=', $tanggalAkhir);
        }

        $logs = $query->paginate(20)->withQueryString();
        $aksiList = AuditLog::select('aksi')->distinct()->orderBy('aksi')->pluck('aksi');
        $stafList = User::whereIn('role', ['admin', 'kasir'])->orderBy('name')->get();

        return view('audit-log.index', compact('logs', 'aksiList', 'stafList'));
    }
}
