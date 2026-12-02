<?php

namespace App\Http\Controllers;

use App\Models\CafeTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class TableController extends Controller
{
    public function index(): View
    {
        $tables = CafeTable::orderByRaw('LENGTH(nomor_meja), nomor_meja')
            ->paginate(12);

        return view('admin.tables.index', compact('tables'));
    }

    public function create(): View
    {
        return view('admin.tables.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nomor_meja' => ['required', 'string', 'max:20', 'unique:tables,nomor_meja'],
            'nama_meja' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'nomor_meja.required' => 'Nomor meja wajib diisi.',
            'nomor_meja.max' => 'Nomor meja maksimal 20 karakter.',
            'nomor_meja.unique' => 'Nomor meja ini sudah terdaftar.',
            'nama_meja.max' => 'Nama/area meja maksimal 100 karakter.',
        ]);

        CafeTable::create([
            'nomor_meja' => trim($validated['nomor_meja']),
            'nama_meja' => $validated['nama_meja'] ? trim($validated['nama_meja']) : null,
            'token' => $this->generateUniqueToken(),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('tables.index')
            ->with('sukses', 'Meja berhasil ditambahkan dan QR Code siap digunakan.');
    }

    public function edit(CafeTable $table): View
    {
        return view('admin.tables.edit', compact('table'));
    }

    public function update(Request $request, CafeTable $table): RedirectResponse
    {
        $validated = $request->validate([
            'nomor_meja' => ['required', 'string', 'max:20', 'unique:tables,nomor_meja,'.$table->id],
            'nama_meja' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'nomor_meja.required' => 'Nomor meja wajib diisi.',
            'nomor_meja.max' => 'Nomor meja maksimal 20 karakter.',
            'nomor_meja.unique' => 'Nomor meja ini sudah terdaftar.',
            'nama_meja.max' => 'Nama/area meja maksimal 100 karakter.',
        ]);

        $table->update([
            'nomor_meja' => trim($validated['nomor_meja']),
            'nama_meja' => $validated['nama_meja'] ? trim($validated['nama_meja']) : null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('tables.index')
            ->with('sukses', 'Data meja berhasil diperbarui.');
    }

    public function regenerateToken(CafeTable $table): RedirectResponse
    {
        $table->update([
            'token' => $this->generateUniqueToken(),
        ]);

        return redirect()->route('tables.index')
            ->with('sukses', "Token QR untuk Meja {$table->nomor_meja} berhasil diperbarui. Cetak ulang QR Code meja.");
    }

    public function destroy(CafeTable $table): RedirectResponse
    {
        $nomor = $table->nomor_meja;
        $table->delete();

        return redirect()->route('tables.index')
            ->with('sukses', "Meja {$nomor} berhasil dihapus.");
    }

    public function print(CafeTable $table): View
    {
        $orderUrl = route('order.menu', $table->token);
        $qrSvg = QrCode::format('svg')->size(260)->margin(1)->generate($orderUrl);

        return view('admin.tables.print', compact('table', 'orderUrl', 'qrSvg'));
    }

    public function printAll(): View
    {
        $tables = CafeTable::where('is_active', true)
            ->orderByRaw('LENGTH(nomor_meja), nomor_meja')
            ->get()
            ->map(function (CafeTable $table) {
                $url = route('order.menu', $table->token);

                return [
                    'table' => $table,
                    'orderUrl' => $url,
                    'qrSvg' => QrCode::format('svg')->size(220)->margin(1)->generate($url),
                ];
            });

        return view('admin.tables.print-all', compact('tables'));
    }

    public function downloadQr(CafeTable $table): Response
    {
        $orderUrl = route('order.menu', $table->token);
        $svg = QrCode::format('svg')->size(400)->margin(2)->generate($orderUrl);
        $safeNomor = preg_replace('/[^A-Za-z0-9\-_]/', '_', $table->nomor_meja);

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => "attachment; filename=\"qr-meja-{$safeNomor}.svg\"",
        ]);
    }

    private function generateUniqueToken(): string
    {
        do {
            $token = Str::lower(Str::random(12));
        } while (CafeTable::where('token', $token)->exists());

        return $token;
    }
}
