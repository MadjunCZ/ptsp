<?php

namespace App\Http\Controllers;

use App\Models\Layanan;
use App\Models\Permohonan;
use App\Models\PermohonanLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PtspController extends Controller
{
    public function beranda(): View
    {
        $activeSeksiList  = \App\Models\KategoriSeksi::activeList();
        $activeSeksiCodes = $activeSeksiList->pluck('kode')->all();

        $layananAktif = Layanan::where('is_active', true)
            ->whereIn('kategori_seksi', $activeSeksiCodes)
            ->get();

        $kategoriMeta = [];
        foreach ($activeSeksiList as $ks) {
            $meta = \App\Models\KategoriSeksi::badgeMeta($ks->kode);
            $kategoriMeta[$ks->kode] = [
                'label'    => $ks->nama,
                'subtitle' => $ks->subjudul ?: 'Unit Kerja / Penyelenggara PTSP',
                'badge'    => $meta['tailwind'],
            ];
        }

        $totalKategori  = count($kategoriMeta);
        $totalLayanan   = $layananAktif->count();
        $kategoriCounts = $layananAktif->groupBy('kategori_seksi')->map->count()->toArray();

        return view('ptsp.beranda', compact('totalKategori', 'totalLayanan', 'kategoriCounts', 'kategoriMeta'));
    }

    public function ajukan(): View
    {
        $activeSeksiList  = \App\Models\KategoriSeksi::activeList();
        $activeSeksiCodes = $activeSeksiList->pluck('kode')->all();

        $layananByKategori = Layanan::where('is_active', true)
            ->whereIn('kategori_seksi', $activeSeksiCodes)
            ->orderBy('kategori_seksi')
            ->orderBy('nama')
            ->get()
            ->groupBy('kategori_seksi');

        $kategoriOptions = \App\Models\KategoriSeksi::optionsMap(true, true);

        return view('ptsp.ajukan', compact('layananByKategori', 'kategoriOptions'));
    }

    public function panduan(): View
    {
        return view('ptsp.panduan');
    }

    public function storePermohonan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'layanan_id'       => ['required', 'integer', 'exists:layanans,id'],
            'nama_lengkap'     => ['required', 'string', 'max:150'],
            'no_wa'            => ['required', 'string', 'min:9', 'max:25'],
            'no_surat'         => ['nullable', 'string', 'max:100'],
            'tanggal_surat'    => ['nullable', 'date'],
            'asal_instansi'    => ['nullable', 'string', 'max:150'],
            'tujuan_atas_nama' => ['nullable', 'string', 'max:150'],
            'perihal'          => ['required', 'string', 'max:1000'],
            'dokumen'          => ['required', 'array', 'min:1'],
            'dokumen.*'        => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'dokumen.*.mimes' => 'Setiap berkas harus berformat PDF, JPG, atau PNG.',
            'dokumen.*.max'   => 'Ukuran maksimal setiap berkas adalah 5 MB.',
        ]);

        $uploadedPaths = [];

        try {
            $permohonan = DB::transaction(function () use ($request, $validated, &$uploadedPaths) {
                $layanan = Layanan::where('id', $validated['layanan_id'])
                    ->where('is_active', true)
                    ->firstOrFail();

                $noTiket = $this->generateTicketNumber();
                $folder  = 'dokumen-ptsp/' . date('Y/m') . '/' . $noTiket;

                foreach ($request->file('dokumen', []) as $index => $file) {
                    $label = $layanan->dokumen_wajib[$index]['nama_dokumen'] ?? ('Dokumen ' . ($index + 1));
                    $path  = $file->store($folder, 'public');

                    $uploadedPaths[] = [
                        'label'     => $label,
                        'file_name' => $file->getClientOriginalName(),
                        'path'      => $path,
                        'status'    => 'valid',
                        'note'      => '',
                    ];
                }

                $p = Permohonan::create([
                    'no_tiket'         => $noTiket,
                    'layanan_id'       => $layanan->id,
                    'nama_lengkap'     => $validated['nama_lengkap'],
                    'no_wa'            => $this->normalizePhone($validated['no_wa']),
                    'no_surat'         => $validated['no_surat'] ?? null,
                    'tanggal_surat'    => $validated['tanggal_surat'] ?? null,
                    'asal_instansi'    => $validated['asal_instansi'] ?: 'Perorangan',
                    'tujuan_atas_nama' => $validated['tujuan_atas_nama'] ?? null,
                    'perihal'          => $validated['perihal'],
                    'dokumen_paths'    => $uploadedPaths,
                    'status'           => Permohonan::STATUS_MENUNGGU,
                ]);

                PermohonanLog::create([
                    'permohonan_id' => $p->id,
                    'status'        => Permohonan::STATUS_MENUNGGU,
                    'keterangan'    => 'Permohonan baru berhasil dikirim melalui portal PTSP Online.',
                ]);

                return $p;
            });

            $permohonan->load('layanan');

            $tandaTerimaUrl = URL::temporarySignedRoute(
                'ptsp.tanda-terima',
                now()->addDays(7),
                ['no_tiket' => $permohonan->no_tiket]
            );

            return response()->json([
                'success' => true,
                'message' => 'Permohonan berhasil dikirim.',
                'data'    => [
                    'no_tiket'         => $permohonan->no_tiket,
                    'nama_lengkap'     => $permohonan->nama_lengkap,
                    'no_wa'            => $permohonan->no_wa,
                    'layanan'          => $permohonan->layanan->nama,
                    'estimasi_sla'     => $permohonan->layanan->estimasi_sla,
                    'status'           => $permohonan->display_status,
                    'tanda_terima_url' => $tandaTerimaUrl,
                ],
            ], 201);
        } catch (Throwable $e) {
            foreach ($uploadedPaths as $item) {
                if (! empty($item['path'])) {
                    Storage::disk('public')->delete($item['path']);
                }
            }

            Log::error('Gagal menyimpan permohonan PTSP: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses permohonan. Silakan coba kembali.',
            ], 500);
        }
    }

    /**
     * Melacak status permohonan berdasarkan verifikasi kombinasi No. Tiket dan No. WhatsApp.
     */
    public function lacak(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'no_tiket' => ['required', 'string', 'max:30'],
            'no_wa'    => ['required', 'string', 'min:9', 'max:25'],
        ]);

        $ticketCode   = strtoupper(trim($validated['no_tiket']));
        $normalizedWa = $this->normalizePhone($validated['no_wa']);

        $permohonan = Permohonan::with('layanan')
            ->where('no_tiket', $ticketCode)
            ->first();

        if (! $permohonan) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor tiket layanan tidak ditemukan. Periksa kembali kode tiket Anda.',
            ], 404);
        }

        if ($this->normalizePhone($permohonan->no_wa) !== $normalizedWa) {
            return response()->json([
                'success' => false,
                'message' => 'No. WhatsApp tidak sesuai dengan data pendaftaran untuk tiket ini.',
            ], 422);
        }

        $tandaTerimaUrl = URL::temporarySignedRoute(
            'ptsp.tanda-terima',
            now()->addDays(1),
            ['no_tiket' => $permohonan->no_tiket]
        );

        $statusInt = class_exists(\App\Enums\PermohonanStatus::class)
            ? \App\Enums\PermohonanStatus::normalizeToInt($permohonan->status)
            : (int) $permohonan->status;

        $seksiLabel = str_replace('_', ' ', (string) ($permohonan->layanan?->kategori_seksi ?? 'PTSP'));
        $statusText = $permohonan->status_label
            ?? (\App\Models\Permohonan::statusLabel($statusInt, $seksiLabel));

        // Pastikan nama dokumen hasil selalu berupa nama file asli (bukan path maupun teks 'Dokumen Hasil')
        $hasilPath = trim((string) ($permohonan->dokumen_hasil_path ?? ''));
        $hasilName = trim((string) ($permohonan->dokumen_hasil_name ?? ''));
        if ($hasilName !== '') {
            $hasilName = basename(str_replace('\\', '/', $hasilName));
        }
        if (
            ($hasilName === '' || in_array(strtolower($hasilName), ['dokumen hasil', 'dokumen hasil layanan', '-'], true))
            && $hasilPath !== ''
        ) {
            $hasilName = basename(str_replace('\\', '/', $hasilPath));
        }

        $hasilUrl = null;
        if ($hasilPath !== '') {
            $hasilUrl = Storage::disk('public')->exists($hasilPath)
                ? \App\Support\SecureFileUrl::preview($hasilPath, $hasilName !== '' ? $hasilName : 'Dokumen Hasil Layanan')
                : asset('storage/' . ltrim($hasilPath, '/'));
        }

        $perbaikanUrl = null;
        if ($statusInt === 5 && class_exists(\App\Services\GoWhatsappService::class)) {
            $perbaikanUrl = app(\App\Services\GoWhatsappService::class)->buildPerbaikanUrl($permohonan->no_tiket);
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'no_tiket'           => $permohonan->no_tiket,
                'nama_lengkap'       => $permohonan->nama_lengkap,
                'no_wa'              => $permohonan->no_wa,
                'seksi'              => $seksiLabel,
                'layanan'            => $permohonan->layanan->nama ?? '-',
                'estimasi_sla'       => $permohonan->layanan->estimasi_sla ?? '-',
                'status'             => $statusText,
                'status_code'        => $statusInt,
                'status_label'       => $statusText,
                'catatan_petugas'    => $permohonan->catatan_petugas,
                'tanggal_ajuan'      => $permohonan->created_at?->translatedFormat('d M Y, H:i') . ' WIB',
                'diperbarui'         => $permohonan->updated_at?->translatedFormat('d M Y, H:i') . ' WIB',
                'tanda_terima_url'   => $tandaTerimaUrl,
                'perbaikan_url'      => $perbaikanUrl,
                'dokumen_hasil_path' => $hasilPath !== '' ? $hasilPath : null,
                'dokumen_hasil_name' => $hasilName !== '' ? $hasilName : null,
                'dokumen_hasil_url'  => $hasilUrl,
                'dokumen_hasil_download_url' => $hasilPath !== '' ? \App\Support\SecureFileUrl::download($hasilPath, $hasilName) : null,
                'dokumen_hasil_download_url' => $hasilPath !== '' ? \App\Support\SecureFileUrl::download($hasilPath, $hasilName) : null,
                'dokumen_hasil_download_url' => $hasilPath !== '' ? \App\Support\SecureFileUrl::download($hasilPath, $hasilName) : null,
                'dokumen_hasil_download_url' => $hasilPath !== '' ? \App\Support\SecureFileUrl::download($hasilPath, $hasilName) : null,
                'dokumen_hasil_download_url' => $hasilPath !== '' ? \App\Support\SecureFileUrl::download($hasilPath, $hasilName) : null,
                'dokumen_hasil_download_url' => $hasilPath !== '' ? \App\Support\SecureFileUrl::download($hasilPath, $hasilName) : null,
                'dokumen_hasil'      => $hasilPath !== '' ? [
                    'label'     => 'Dokumen Hasil Layanan',
                    'file_name' => $hasilName,
                    'fileName'  => $hasilName,
                    'url'          => $hasilUrl,
                    'download_url' => \App\Support\SecureFileUrl::download($hasilPath, $hasilName),
                ] : null,
                'dokumen_paths'      => is_array($permohonan->dokumen_paths) ? $permohonan->dokumen_paths : [],
                'riwayat_status'     => is_array($permohonan->riwayat_status) ? $permohonan->riwayat_status : [],
            ],
        ]);
    }

    public function tandaTerima(Request $request, string $no_tiket): Response|View
    {
        $permohonan = Permohonan::with('layanan')
            ->where('no_tiket', strtoupper(trim($no_tiket)))
            ->firstOrFail();

        $data = [
            'permohonan'    => $permohonan,
            'tanggalDaftar' => $permohonan->created_at->format('d-m-Y') . ' (' . $permohonan->created_at->format('H:i') . ' WIB)',
            'lacakUrl'      => route('ptsp.beranda') . '?lacak=' . urlencode($permohonan->no_tiket),
        ];

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('ptsp.tanda-terima', $data)
                ->setPaper('a5', 'landscape');

            return $pdf->download("Tanda_Terima_{$permohonan->no_tiket}.pdf");
        }

        return view('ptsp.tanda-terima', $data);
    }

    public function showPerbaikan(Request $request, string $no_tiket): View
    {
        $permohonan = Permohonan::with('layanan')
            ->where('no_tiket', strtoupper(trim($no_tiket)))
            ->firstOrFail();

        $submitUrl = URL::temporarySignedRoute(
            'ptsp.perbaikan.submit',
            now()->addHours(6),
            ['no_tiket' => $permohonan->no_tiket]
        );

        return view('ptsp.perbaikan', compact('permohonan', 'submitUrl'));
    }

    public function submitPerbaikan(Request $request, string $no_tiket): RedirectResponse
    {
        $permohonan = Permohonan::where('no_tiket', strtoupper(trim($no_tiket)))->firstOrFail();

        $request->validate([
            'perihal'        => ['nullable', 'string', 'max:1000'],
            'catatan_rev'    => ['nullable', 'string', 'max:500'],
            'revisi_files'   => ['required', 'array', 'min:1'],
            'revisi_files.*' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $docs = is_array($permohonan->dokumen_paths) ? $permohonan->dokumen_paths : [];
        $folder = 'dokumen-ptsp/' . date('Y/m') . '/' . $permohonan->no_tiket;
        $replacedLabels = [];

        foreach ($request->file('revisi_files', []) as $idx => $file) {
            if (! isset($docs[$idx])) {
                continue;
            }
            $path = $file->store($folder, 'public');
            $oldName = $docs[$idx]['file_name'] ?? '';
            $docs[$idx]['previous_file_name'] = $oldName;
            $docs[$idx]['file_name'] = $file->getClientOriginalName();
            $docs[$idx]['path'] = $path;
            $docs[$idx]['status'] = 'revised';
            $docs[$idx]['note'] = '';
            $replacedLabels[] = $docs[$idx]['label'] ?? ('Dokumen ' . ($idx + 1));
        }

        $extraNote = trim((string) $request->input('catatan_rev', ''));
        $permohonan->update([
            'perihal'          => trim((string) $request->input('perihal')) ?: $permohonan->perihal,
            'dokumen_paths'    => $docs,
            'status'           => Permohonan::STATUS_MENUNGGU,
            'has_new_revision' => true,
            'catatan_petugas'  => $extraNote ? "[Revisi Pemohon] {$extraNote}" : 'Berkas revisi telah diunggah ulang oleh pemohon.',
        ]);

        PermohonanLog::create([
            'permohonan_id' => $permohonan->id,
            'status'        => Permohonan::STATUS_MENUNGGU,
            'keterangan'    => 'Pemohon mengunggah ulang berkas: ' . implode(', ', $replacedLabels) . ($extraNote ? " — \"{$extraNote}\"" : ''),
        ]);

        return redirect()
            ->route('ptsp.beranda')
            ->with('status_revisi', "Berkas perbaikan untuk tiket {$permohonan->no_tiket} berhasil dikirim dan kembali masuk antrean verifikasi Tim PTSP.");
    }

    public function downloadHasil(string $no_tiket): Response
    {
        $permohonan = Permohonan::where('no_tiket', strtoupper(trim($no_tiket)))->firstOrFail();

        abort_if(empty($permohonan->dokumen_hasil_path), 404, 'Dokumen hasil belum tersedia.');
        abort_unless(Storage::disk('public')->exists($permohonan->dokumen_hasil_path), 404, 'File dokumen tidak ditemukan.');

        return Storage::disk('public')->download(
            $permohonan->dokumen_hasil_path,
            $permohonan->dokumen_hasil_nama ?: basename($permohonan->dokumen_hasil_path)
        );
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '62')) {
            return '0' . substr($digits, 2);
        }
        return $digits;
    }

    private function generateTicketNumber(): string
    {
        $year = date('Y');
        do {
            $random = str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
            $code   = "PTSP-NGJ-{$year}-{$random}";
        } while (Permohonan::where('no_tiket', $code)->exists());

        return $code;
    }

    /**
     * Menampilkan halaman Form Perbaikan Berkas bagi pemohon (tautan bertanda tangan).
     * Jika berkas perbaikan sudah pernah disubmit, tampilkan halaman 410 Gone.
     */
    public function perbaikan(Request $request, string $noTiket): View|Response
    {
        $permohonan = Permohonan::with('layanan')
            ->where('no_tiket', strtoupper(trim($noTiket)))
            ->firstOrFail();

        if (! $this->isAwaitingPerbaikan($permohonan, $request)) {
            return response()->view('ptsp.perbaikan-expired', [
                'permohonan' => $permohonan,
            ], 410);
        }

        $storeParams = ['no_tiket' => $permohonan->no_tiket];
        if ($permohonan->updated_at) {
            $storeParams['v'] = $permohonan->updated_at->timestamp;
        }

        $submitUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'ptsp.perbaikan.store',
            now()->addDays(2),
            $storeParams
        );

        return view('ptsp.perbaikan', [
            'permohonan'    => $permohonan,
            'statusKembali' => $permohonan->resolveStatusSebelumPerbaikan(),
            'submitUrl'     => $submitUrl,
        ]);
    }

    /**
     * Menerima unggahan ulang berkas perbaikan dari pemohon, mengembalikan
     * status permohonan ke status tepat sebelum 'Perbaikan', dan otomatis
     * mengunci tautan perbaikan agar tidak dapat diakses kembali.
     */
    public function storePerbaikan(Request $request, string $noTiket): JsonResponse
    {
        $ticketCode = strtoupper(trim($noTiket));

        // Normalisasi jika klien mengirim file menggunakan nama field alternatif
        if (! $request->hasFile('dokumen_revisi')) {
            foreach (['dokumen', 'dokumen_perbaikan', 'berkas_revisi', 'revisi', 'files'] as $altKey) {
                if ($request->hasFile($altKey)) {
                    $altFiles = $request->file($altKey);
                    $request->files->set('dokumen_revisi', is_array($altFiles) ? $altFiles : [$altFiles]);
                    break;
                }
            }
        }

        $validated = $request->validate([
            'perihal'            => ['nullable', 'string', 'max:1000'],
            'keterangan_pemohon' => ['nullable', 'string', 'max:500'],
            'dokumen_revisi'     => ['required', 'array', 'min:1'],
            'dokumen_revisi.*'   => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'dokumen_revisi.required'   => 'Mohon pilih minimal satu berkas perbaikan untuk diunggah ulang.',
            'dokumen_revisi.*.required' => 'Berkas perbaikan wajib dipilih sebelum dikirim.',
            'dokumen_revisi.*.mimes'    => 'Format berkas perbaikan harus PDF, JPG, atau PNG.',
            'dokumen_revisi.*.max'      => 'Ukuran maksimal setiap berkas perbaikan adalah 5 MB.',
        ]);

        $permohonan = DB::transaction(function () use ($request, $ticketCode, $validated) {
            $locked = Permohonan::with('layanan')
                ->where('no_tiket', $ticketCode)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $this->isAwaitingPerbaikan($locked, $request)) {
                return null;
            }

            $folder        = 'dokumen-ptsp/' . date('Y/m') . '/' . $locked->no_tiket;
            $dokumenPaths  = is_array($locked->dokumen_paths) ? $locked->dokumen_paths : [];
            $replacedNames = [];
            $uploadedFiles = $request->file('dokumen_revisi', []);

            // Kumpulkan indeks berkas yang ditandai 'revision' sebagai fallback pemetaan
            $revisionIndices = [];
            foreach ($dokumenPaths as $dIdx => $dItem) {
                if (($dItem['status'] ?? '') === 'revision') {
                    $revisionIndices[] = (int) $dIdx;
                }
            }
            $fallbackCursor = 0;

            foreach ($uploadedFiles as $index => $file) {
                $newPath = $file->store($folder, 'public');
                $idx     = (int) $index;

                if (
                    ! isset($dokumenPaths[$idx])
                    || (! empty($revisionIndices) && ! in_array($idx, $revisionIndices, true) && isset($revisionIndices[$fallbackCursor]))
                ) {
                    if (isset($revisionIndices[$fallbackCursor])) {
                        $idx = $revisionIndices[$fallbackCursor];
                        $fallbackCursor++;
                    }
                }

                if (isset($dokumenPaths[$idx])) {
                    $prevName                                 = $dokumenPaths[$idx]['file_name'] ?? null;
                    $replacedNames[]                          = $dokumenPaths[$idx]['label'] ?? ('Dokumen ' . ($idx + 1));
                    $dokumenPaths[$idx]['previous_file_name'] = $prevName;
                    $dokumenPaths[$idx]['file_name']          = $file->getClientOriginalName();
                    $dokumenPaths[$idx]['path']               = $newPath;
                    $dokumenPaths[$idx]['status']             = 'revised';
                    $dokumenPaths[$idx]['note']               = '';
                } else {
                    $replacedNames[] = $file->getClientOriginalName();
                    $dokumenPaths[]  = [
                        'label'     => 'Berkas Perbaikan',
                        'file_name' => $file->getClientOriginalName(),
                        'path'      => $newPath,
                        'status'    => 'revised',
                        'note'      => '',
                    ];
                }
            }

            $statusTujuan = $locked->resolveStatusSebelumPerbaikan();
            $extraNote    = trim((string) ($validated['keterangan_pemohon'] ?? ''));

            $seksiLabel = str_replace('_', ' ', (string) ($locked->layanan?->kategori_seksi ?? 'Seksi'));
            $statusText = Permohonan::statusLabel($statusTujuan, $seksiLabel);
            $riwayat    = is_array($locked->riwayat_status) ? $locked->riwayat_status : [];
            $riwayat[]  = [
                'status'     => $statusText,
                'waktu'      => now()->translatedFormat('d M Y, H:i') . ' WIB',
                'keterangan' => 'Pemohon mengunggah ulang berkas: ' . implode(', ', $replacedNames)
                    . ($extraNote !== '' ? " — \"{$extraNote}\"" : ''),
            ];

            $updatePayload = [
                'perihal'                  => ! empty($validated['perihal']) ? $validated['perihal'] : $locked->perihal,
                'dokumen_paths'            => $dokumenPaths,
                'status'                   => $statusTujuan,
                'status_sebelum_perbaikan' => null,
                'catatan_petugas'          => $extraNote !== ''
                    ? "[Revisi Pemohon] {$extraNote}"
                    : 'Berkas revisi (' . implode(', ', $replacedNames) . ') telah diunggah ulang oleh pemohon.',
            ];

            if (\Illuminate\Support\Facades\Schema::hasColumn('permohonans', 'riwayat_status')) {
                $updatePayload['riwayat_status'] = $riwayat;
            }

            $locked->update($updatePayload);

            return $locked->fresh(['layanan']);
        });

        if (! $permohonan) {
            return response()->json([
                'success' => false,
                'message' => 'Tautan perbaikan ini sudah digunakan dan tidak dapat diakses kembali.',
            ], 410);
        }

        $statusLabel = $permohonan->status_label
            ?? (\App\Models\Permohonan::statusLabel($permohonan->status));

        $redirectUrl = route('ptsp.beranda') . '?' . http_build_query([
            'lacak'           => $permohonan->no_tiket,
            'no_wa'           => $permohonan->no_wa,
            'revisi_terkirim' => '1',
        ]);

        return response()->json([
            'success' => true,
            'message' => "Berkas perbaikan berhasil dikirim. Status kembali ke: {$statusLabel}.",
            'data'    => [
                'no_tiket'     => $permohonan->no_tiket,
                'status'       => $permohonan->status,
                'status_label' => $statusLabel,
                'redirect_url' => $redirectUrl,
            ],
        ]);
    }

    /**
     * Memeriksa apakah permohonan masih berstatus Perbaikan (5) dan tautan
     * revisi belum pernah digunakan/disubmit.
     */
    private function isAwaitingPerbaikan(Permohonan $permohonan, Request $request): bool
    {
        $isStatusPerbaikan = class_exists(\App\Enums\PermohonanStatus::class)
            ? \App\Enums\PermohonanStatus::normalizeToInt($permohonan->status) === 5
            : ((int) $permohonan->status === 5 || trim((string) $permohonan->status) === 'Perbaikan');

        if (! $isStatusPerbaikan) {
            return false;
        }

        if ($request->has('v')) {
            $expectedVersion = (string) ($permohonan->updated_at?->timestamp ?? '');
            if ($expectedVersion !== '' && (string) $request->query('v') !== $expectedVersion) {
                return false;
            }
        }

        return true;
    }
}
