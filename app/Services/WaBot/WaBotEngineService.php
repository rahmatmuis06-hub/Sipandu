<?php

namespace App\Services\WaBot;

use App\Models\AjuanMutasi;
use App\Models\AssetTetap;
use App\Models\DetailPeminjamanBarang;
use App\Models\DetailPermintaanPersediaan;
use App\Models\Gedung;
use App\Models\Kerusakan;
use App\Models\MutasiBarang;
use App\Models\PeminjamanBarang;
use App\Models\PermintaanPersediaan;
use App\Models\Persediaan;
use App\Models\User;
use App\Models\WaBotConfig;
use App\Models\WaMessageLog;
use App\Models\WaSession;
use App\Services\KartuPersediaanService;
use App\Services\PersediaanBatchService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WaBotEngineService
{
    public function __construct(
        protected WhatsAppCloudApiClient $cloudClient
    ) {
    }

    /**
     * Memproses pesan atau klik tombol interaktif yang masuk ke WhatsApp Bot.
     *
     * @return array{
     *   reply_text: string,
     *   buttons: array<int, array{id: string, title: string}>,
     *   list_sections: array<int, array{title: string, rows: array<int, array<string, string>>}>,
     *   list_button_label: ?string,
     *   intent: string,
     *   reference_type: ?string,
     *   reference_id: ?int,
     *   notifications: array<int, array<string, mixed>>,
     *   session: ?WaSession
     * }
     */
    public function handleIncoming(
        string $waPhone,
        string $inputText,
        ?string $actionId = null,
        string $channel = 'cloud_api',
        ?string $externalMsgId = null,
        ?User $actingUser = null
    ): array {
        $config = WaBotConfig::current();
        $normalizedPhone = PhoneNormalizer::normalize($waPhone);
        if ($normalizedPhone === '' && $actingUser) {
            $normalizedPhone = PhoneNormalizer::normalize($actingUser->nomor_telepon) ?: ('user-' . $actingUser->id);
        }

        $user = $actingUser ?: PhoneNormalizer::findUserByPhone($normalizedPhone);
        $rawText = trim($inputText);
        $cmd = trim((string) ($actionId ?: $rawText));
        $lower = mb_strtolower($cmd);

        // Log pesan masuk
        $this->logMessage([
            'user_id' => $user?->id,
            'wa_phone' => $normalizedPhone ?: ($waPhone ?: 'unknown'),
            'wa_message_id' => $externalMsgId,
            'direction' => 'in',
            'channel' => $channel,
            'intent' => $actionId ? "action:{$actionId}" : 'text_input',
            'message_text' => $rawText !== '' ? $rawText : ($actionId ?: '-'),
            'interactive_payload' => $actionId ? ['action_id' => $actionId] : null,
            'status_delivery' => 'received',
            'http_status' => 200,
        ]);

        if (!$config->is_active) {
            return $this->finalizeReply(
                $config,
                $normalizedPhone,
                $user,
                $channel,
                null,
                "Mohon maaf, layanan WhatsApp Bot SIPANDU saat ini sedang dinonaktifkan sementara oleh Super Admin.\nSilakan gunakan Portal Web SIPANDU.",
                intent: 'bot_inactive'
            );
        }

        if (!$user) {
            return $this->finalizeReply(
                $config,
                $normalizedPhone,
                null,
                $channel,
                null,
                "Nomor WhatsApp Anda (*{$normalizedPhone}*) belum terdaftar atau belum aktif pada akun SIPANDU.\n\nSilakan daftar / perbarui nomor telepon pada profil akun SIPANDU atau hubungi Operator (Super Admin).",
                intent: 'unregistered_phone'
            );
        }

        $session = $this->resolveSession($user, $normalizedPhone, (int) $config->session_timeout_min);

        // Tangani aksi persetujuan langsung dari notifikasi interaktif Admin/Kasubag (boleh dipanggil kapan saja)
        if ($actionId !== null && $this->isDirectApprovalAction($actionId)) {
            $approvalResult = $this->handleDirectApprovalAction($actionId, $user, $config, $channel);
            return $this->finalizeReply(
                $config,
                $normalizedPhone,
                $user,
                $channel,
                $session,
                $approvalResult['text'],
                $approvalResult['buttons'] ?? [],
                $approvalResult['list_sections'] ?? [],
                $approvalResult['list_button_label'] ?? null,
                $approvalResult['intent'] ?? 'approval_action',
                $approvalResult['reference_type'] ?? null,
                $approvalResult['reference_id'] ?? null,
                $approvalResult['notifications'] ?? []
            );
        }

        // Perintah global batal / reset / menu / halo
        if (in_array($lower, ['batal', 'reset', 'cancel', 'cancel_flow'], true)) {
            $session->clearFlow((int) $config->session_timeout_min);
            return $this->sendMainMenu($config, $normalizedPhone, $user, $channel, $session, "Sesi aktif telah dibatalkan.\n");
        }

        if (in_array($lower, ['menu', 'halo', 'hai', 'hello', 'hi', 'mulai', 'start', 'main_menu'], true)) {
            $session->clearFlow((int) $config->session_timeout_min);
            return $this->sendMainMenu($config, $normalizedPhone, $user, $channel, $session);
        }

        if ($lower === 'status' || $lower === 'flow_cek_status' || $lower === '6') {
            $session->clearFlow((int) $config->session_timeout_min);
            return $this->handleCheckStatus($config, $normalizedPhone, $user, $channel, $session);
        }

        if ($lower === 'antrean' || $lower === 'flow_antrean_approval') {
            $session->clearFlow((int) $config->session_timeout_min);
            return $this->handleApprovalQueue($config, $normalizedPhone, $user, $channel, $session);
        }

        if (str_starts_with($lower, 'stok ')) {
            $keyword = trim(substr($rawText, 5));
            $session->clearFlow((int) $config->session_timeout_min);
            return $this->handleCheckStock($config, $normalizedPhone, $user, $channel, $session, $keyword);
        }

        // Pemetaan pilihan menu utama (via tombol, list ID, atau angka 1..7)
        $menuAction = match ($lower) {
            '1', 'flow_pinjam_barang', 'pinjam', 'pinjam barang' => 'flow_pinjam_barang',
            '2', 'flow_mutasi_barang', 'mutasi', 'pindah', 'pindah barang', 'pemindahan barang' => 'flow_mutasi_barang',
            '3', 'flow_permintaan_persediaan', 'persediaan', 'minta barang', 'atk' => 'flow_permintaan_persediaan',
            '4', 'flow_cek_stok', 'stok', 'cek stok' => 'flow_cek_stok',
            '5', 'flow_lapor_kerusakan', 'rusak', 'lapor kerusakan' => 'flow_lapor_kerusakan',
            default => null,
        };

        if ($menuAction !== null) {
            return $this->startFlow($menuAction, $config, $normalizedPhone, $user, $channel, $session);
        }

        // Lanjutkan state machine flow yang sedang aktif
        if ($session->active_flow) {
            return $this->continueFlow($session, $rawText, $actionId, $config, $normalizedPhone, $user, $channel);
        }

        // Default jika tidak ada flow aktif
        return $this->sendMainMenu(
            $config,
            $normalizedPhone,
            $user,
            $channel,
            $session,
            "Perintah *\"{$rawText}\"* belum dikenali. Pilih layanan SIPANDU di bawah ini:\n"
        );
    }

    private function resolveSession(User $user, string $phone, int $timeoutMin): WaSession
    {
        $session = WaSession::query()
            ->where(function ($q) use ($user, $phone) {
                $q->where('user_id', $user->id);
                if ($phone !== '') {
                    $q->orWhere('wa_phone', $phone);
                }
            })
            ->latest('id')
            ->first();

        if (!$session) {
            return WaSession::create([
                'user_id' => $user->id,
                'wa_phone' => $phone,
                'payload_json' => [],
                'last_interaction_at' => now(),
                'expires_at' => now()->addMinutes(max(5, $timeoutMin)),
            ]);
        }

        $session->user_id = $user->id;
        if ($phone !== '') {
            $session->wa_phone = $phone;
        }

        if ($session->isExpired()) {
            $session->active_flow = null;
            $session->current_step = null;
            $session->payload_json = [];
        }

        $session->last_interaction_at = now();
        $session->expires_at = now()->addMinutes(max(5, $timeoutMin));
        $session->save();

        return $session;
    }

    private function sendMainMenu(
        WaBotConfig $config,
        string $phone,
        User $user,
        string $channel,
        WaSession $session,
        string $prefix = ''
    ): array {
        $unitNama = $user->unitKerja?->nama_unit ?? 'BPMP Provinsi Gorontalo';
        $rows = [];

        if ($config->feature_peminjaman) {
            $rows[] = [
                'id' => 'flow_pinjam_barang',
                'title' => '1. Pinjam Barang',
                'description' => 'Aset Tetap Multi-NUP (proyektor, laptop, sound, dll.)',
            ];
        }
        if ($config->feature_mutasi) {
            $rows[] = [
                'id' => 'flow_mutasi_barang',
                'title' => '2. Pindah / Mutasi Barang',
                'description' => 'Ajukan pemindahan lokasi ruangan aset BMN',
            ];
        }
        if ($config->feature_persediaan) {
            $rows[] = [
                'id' => 'flow_permintaan_persediaan',
                'title' => '3. Minta Persediaan ATK',
                'description' => 'Permintaan barang habis pakai multi-item',
            ];
        }

        $rows[] = [
            'id' => 'flow_cek_stok',
            'title' => '4. Cek Stok & NUP',
            'description' => 'Cari ketersediaan aset tetap dan stok persediaan',
        ];
        $rows[] = [
            'id' => 'flow_lapor_kerusakan',
            'title' => '5. Lapor Kerusakan',
            'description' => 'Catat kerusakan aset untuk tindak lanjut Sarpras',
        ];
        $rows[] = [
            'id' => 'flow_cek_status',
            'title' => '6. Cek Status & BAST',
            'description' => 'Pantau progres pengajuan dan unduh surat BAST PDF',
        ];

        if ($user->hasRole(['adminasettetap', 'adminpersediaan', 'kasubag', 'superadmin'])) {
            $rows[] = [
                'id' => 'flow_antrean_approval',
                'title' => '7. Antrean Approval',
                'description' => 'Review & setujui peminjaman/mutasi langsung di WA',
            ];
        }

        $lines = [
            $prefix . "Halo, *{$user->name}* 👋",
            "Unit: _{$unitNama}_ • Peran: *{$user->role_label}*",
            "",
            "Silakan pilih layanan *WhatsApp Bot SIPANDU*:",
            "1. *Pinjam Barang* (Aset Tetap Multi-NUP)",
            "2. *Pemindahan / Mutasi Barang*",
            "3. *Permintaan Persediaan* (ATK/BHP Multi-Item)",
            "4. *Cek Stok & NUP Aset*",
            "5. *Lapor Kerusakan Aset*",
            "6. *Cek Status Pengajuan & BAST* (ketik *Status*)",
        ];

        if ($user->hasRole(['adminasettetap', 'adminpersediaan', 'kasubag', 'superadmin'])) {
            $lines[] = "7. *Antrean Persetujuan Admin/Kasubag* (ketik *Antrean*)";
        }
        $lines[] = "";
        $lines[] = "_Balas angka (1-6) atau pilih tombol menu. Ketik *Batal* kapan saja untuk kembali._";

        $buttons = [
            ['id' => 'flow_pinjam_barang', 'title' => 'Pinjam Barang'],
            ['id' => 'flow_mutasi_barang', 'title' => 'Pindah / Mutasi'],
            ['id' => 'flow_cek_status', 'title' => 'Cek Status'],
        ];

        if ($user->hasRole(['adminasettetap', 'adminpersediaan', 'kasubag']) && $config->feature_approval_wa) {
            $buttons = [
                ['id' => 'flow_antrean_approval', 'title' => 'Antrean Approval'],
                ['id' => 'flow_pinjam_barang', 'title' => 'Pinjam Barang'],
                ['id' => 'flow_mutasi_barang', 'title' => 'Pindah / Mutasi'],
            ];
        }

        return $this->finalizeReply(
            $config,
            $phone,
            $user,
            $channel,
            $session,
            implode("\n", $lines),
            $buttons,
            [['title' => 'Layanan SIPANDU', 'rows' => $rows]],
            'Pilih Layanan',
            'main_menu'
        );
    }

    private function startFlow(
        string $flow,
        WaBotConfig $config,
        string $phone,
        User $user,
        string $channel,
        WaSession $session
    ): array {
        if ($flow === 'flow_pinjam_barang') {
            if (!$config->feature_peminjaman) {
                return $this->finalizeReply($config, $phone, $user, $channel, $session, "Fitur peminjaman via WA Bot sedang dinonaktifkan.", intent: 'feature_disabled');
            }
            $session->update([
                'active_flow' => 'pinjam_barang',
                'current_step' => 'search_item',
                'payload_json' => [],
            ]);

            $samples = AssetTetap::excludeKendaraan()
                ->where(function ($q) {
                    $q->whereNull('kondisi')->orWhere('kondisi', '!=', 'Rusak Berat');
                })
                ->select('kode_barang', 'nama_barang')
                ->distinct()
                ->limit(5)
                ->get();

            $sampleText = $samples->isEmpty()
                ? "_Belum ada data aset non-kendaraan pada tabel aset_tetap._"
                : $samples->map(fn ($a) => "• *{$a->nama_barang}* (`{$a->kode_barang}`)")->implode("\n");

            return $this->finalizeReply(
                $config,
                $phone,
                $user,
                $channel,
                $session,
                "📦 *Peminjaman Barang (Aset Tetap Multi-NUP)*\n\nKetik *nama barang* atau *kode barang* yang ingin dipinjam (contoh: _Proyektor_ atau _Kursi_).\n\nContoh barang tersedia:\n{$sampleText}",
                [['id' => 'cancel_flow', 'title' => 'Batalkan']],
                intent: 'start_pinjam_barang'
            );
        }

        if ($flow === 'flow_mutasi_barang') {
            if (!$config->feature_mutasi) {
                return $this->finalizeReply($config, $phone, $user, $channel, $session, "Fitur pemindahan/mutasi barang via WA Bot sedang dinonaktifkan.", intent: 'feature_disabled');
            }
            $session->update([
                'active_flow' => 'mutasi_barang',
                'current_step' => 'search_asset',
                'payload_json' => [],
            ]);

            return $this->finalizeReply(
                $config,
                $phone,
                $user,
                $channel,
                $session,
                "🚚 *Pemindahan / Mutasi Lokasi Barang*\n\nMasukkan *Kode Barang / NUP* atau *Nama Barang* yang akan dipindahkan (contoh: _AC Daikin_, _Proyektor_, atau _3050204002 NUP 1_):",
                [['id' => 'cancel_flow', 'title' => 'Batalkan']],
                intent: 'start_mutasi_barang'
            );
        }

        if ($flow === 'flow_permintaan_persediaan') {
            if (!$config->feature_persediaan) {
                return $this->finalizeReply($config, $phone, $user, $channel, $session, "Fitur permintaan persediaan via WA Bot sedang dinonaktifkan.", intent: 'feature_disabled');
            }
            $items = Persediaan::query()->orderBy('nama_barang')->limit(10)->get();
            if ($items->isEmpty()) {
                return $this->finalizeReply($config, $phone, $user, $channel, $session, "Belum ada data barang persediaan di sistem.", intent: 'persediaan_empty');
            }

            $catalog = [];
            $lines = ["🧾 *Permintaan Persediaan (ATK / BHP Multi-Item)*", "", "Daftar barang & stok bebas saat ini:"];
            foreach ($items as $idx => $p) {
                $num = $idx + 1;
                $free = $this->calculateAvailablePersediaanStock($p);
                $catalog[$num] = [
                    'id' => $p->id,
                    'kode_barang' => $p->kode_barang,
                    'nama_barang' => $p->nama_barang,
                    'satuan' => $p->satuan ?: 'Unit',
                    'free_stock' => $free,
                ];
                $lines[] = "{$num}. *{$p->nama_barang}* (`{$p->kode_barang}`) — Tersedia: *{$free} {$p->satuan}*";
            }
            $lines[] = "";
            $lines[] = "Ketik *nomor urut dan jumlah* (bisa multi-item sekaligus), contoh:";
            $lines[] = "`1 x 5, 2 x 2` atau `Kertas A4 x 3`";

            $session->update([
                'active_flow' => 'permintaan_persediaan',
                'current_step' => 'input_items',
                'payload_json' => ['catalog' => $catalog],
            ]);

            return $this->finalizeReply(
                $config,
                $phone,
                $user,
                $channel,
                $session,
                implode("\n", $lines),
                [['id' => 'cancel_flow', 'title' => 'Batalkan']],
                intent: 'start_permintaan_persediaan'
            );
        }

        if ($flow === 'flow_cek_stok') {
            $session->update([
                'active_flow' => 'cek_stok',
                'current_step' => 'search_keyword',
                'payload_json' => [],
            ]);

            return $this->finalizeReply(
                $config,
                $phone,
                $user,
                $channel,
                $session,
                "🔍 *Cek Stok & Ketersediaan BMN*\n\nKetik *nama barang* atau *kode barang* yang ingin dicek stok, NUP, dan lokasi ruangannya:",
                [['id' => 'cancel_flow', 'title' => 'Kembali ke Menu']],
                intent: 'start_cek_stok'
            );
        }

        if ($flow === 'flow_lapor_kerusakan') {
            $session->update([
                'active_flow' => 'lapor_kerusakan',
                'current_step' => 'search_asset',
                'payload_json' => [],
            ]);

            return $this->finalizeReply(
                $config,
                $phone,
                $user,
                $channel,
                $session,
                "🛠️ *Pelaporan Kerusakan Aset*\n\nKetik *nama barang* atau *kode barang / NUP* yang mengalami kerusakan:",
                [['id' => 'cancel_flow', 'title' => 'Batalkan']],
                intent: 'start_lapor_kerusakan'
            );
        }

        return $this->sendMainMenu($config, $phone, $user, $channel, $session);
    }

    private function continueFlow(
        WaSession $session,
        string $rawText,
        ?string $actionId,
        WaBotConfig $config,
        string $phone,
        User $user,
        string $channel
    ): array {
        return match ($session->active_flow) {
            'pinjam_barang' => $this->handlePinjamBarangStep($session, $rawText, $actionId, $config, $phone, $user, $channel),
            'mutasi_barang' => $this->handleMutasiBarangStep($session, $rawText, $actionId, $config, $phone, $user, $channel),
            'permintaan_persediaan' => $this->handlePersediaanStep($session, $rawText, $actionId, $config, $phone, $user, $channel),
            'cek_stok' => $this->handleCheckStock($config, $phone, $user, $channel, $session, $rawText, true),
            'lapor_kerusakan' => $this->handleLaporKerusakanStep($session, $rawText, $actionId, $config, $phone, $user, $channel),
            default => $this->sendMainMenu($config, $phone, $user, $channel, $session),
        };
    }

    // =========================================================================
    // FLOW 1: PEMINJAMAN BARANG MULTI-NUP
    // =========================================================================
    private function handlePinjamBarangStep(
        WaSession $session,
        string $rawText,
        ?string $actionId,
        WaBotConfig $config,
        string $phone,
        User $user,
        string $channel
    ): array {
        $payload = $session->payload_json ?? [];
        $step = $session->current_step;

        if ($step === 'search_item') {
            $kw = trim($rawText);
            $assets = AssetTetap::excludeKendaraan()
                ->where(function ($q) {
                    $q->whereNull('kondisi')->orWhere('kondisi', '!=', 'Rusak Berat');
                })
                ->where(function ($q) use ($kw) {
                    $q->where('nama_barang', 'like', "%{$kw}%")
                      ->orWhere('kode_barang', 'like', "%{$kw}%");
                })
                ->orderBy('nama_barang')
                ->orderBy('nup')
                ->get();

            if ($assets->isEmpty()) {
                return $this->finalizeReply(
                    $config,
                    $phone,
                    $user,
                    $channel,
                    $session,
                    "Tidak ditemukan aset non-kendaraan dengan kata kunci *\"{$kw}\"*. Silakan ketik nama atau kode barang lain (atau ketik *Batal*):",
                    [['id' => 'cancel_flow', 'title' => 'Batalkan']],
                    intent: 'pinjam_not_found'
                );
            }

            $grouped = $assets->groupBy('kode_barang')->take(5);
            $groupsPayload = [];
            $lines = ["Ditemukan unit tersedia pada *aset_tetap*:"];
            $rows = [];
            $idx = 1;

            foreach ($grouped as $kode => $units) {
                $first = $units->first();
                $nupList = $units->map(fn ($u) => (string) ($u->nup ?: '-'))->values()->all();
                $groupsPayload[$idx] = [
                    'kode_barang' => (string) $kode,
                    'nama_barang' => (string) $first->nama_barang,
                    'nups' => $nupList,
                ];
                $lines[] = "";
                $lines[] = "*{$idx}. {$first->nama_barang}* (`{$kode}`)";
                foreach ($units->take(10) as $u) {
                    $lok = $u->lokasi ?: '-';
                    $lines[] = "   • *NUP " . ($u->nup ?: '-') . "* ({$lok}) — _{$u->status}_";
                }
                $rows[] = [
                    'id' => 'pick_group:' . $idx,
                    'title' => "{$idx}. " . substr((string) $first->nama_barang, 0, 20),
                    'description' => "Kode {$kode} • " . count($nupList) . " NUP",
                ];
                $idx++;
            }

            if (count($groupsPayload) === 1) {
                $only = $groupsPayload[1];
                $session->update([
                    'current_step' => 'select_nup',
                    'payload_json' => [
                        'selected_kode' => $only['kode_barang'],
                        'selected_nama' => $only['nama_barang'],
                        'available_nups' => $only['nups'],
                    ],
                ]);
                $lines[] = "";
                $lines[] = "Balas nomor *NUP* yang ingin dipinjam (bisa Multi-NUP dipisah koma, contoh: `" . implode(', ', array_slice($only['nups'], 0, 2)) . "`).";

                return $this->finalizeReply(
                    $config,
                    $phone,
                    $user,
                    $channel,
                    $session,
                    implode("\n", $lines),
                    [['id' => 'cancel_flow', 'title' => 'Batalkan']],
                    intent: 'pinjam_choose_nup'
                );
            }

            $session->update([
                'current_step' => 'select_group',
                'payload_json' => ['groups' => $groupsPayload],
            ]);
            $lines[] = "";
            $lines[] = "Balas *nomor kelompok barang* (1-" . count($groupsPayload) . ") yang ingin dipilih:";

            return $this->finalizeReply(
                $config,
                $phone,
                $user,
                $channel,
                $session,
                implode("\n", $lines),
                [['id' => 'cancel_flow', 'title' => 'Batalkan']],
                [['title' => 'Pilih Barang', 'rows' => $rows]],
                'Pilih Barang',
                'pinjam_choose_group'
            );
        }

        if ($step === 'select_group') {
            $groups = $payload['groups'] ?? [];
            $pick = $actionId && str_starts_with($actionId, 'pick_group:')
                ? (int) substr($actionId, 11)
                : (int) preg_replace('/\D+/', '', $rawText);

            if (!isset($groups[$pick])) {
                return $this->finalizeReply(
                    $config,
                    $phone,
                    $user,
                    $channel,
                    $session,
                    "Pilihan kelompok barang tidak valid. Masukkan angka 1 sampai " . count($groups) . ".",
                    [['id' => 'cancel_flow', 'title' => 'Batalkan']],
                    intent: 'pinjam_invalid_group'
                );
            }

            $chosen = $groups[$pick];
            $session->update([
                'current_step' => 'select_nup',
                'payload_json' => [
                    'selected_kode' => $chosen['kode_barang'],
                    'selected_nama' => $chosen['nama_barang'],
                    'available_nups' => $chosen['nups'],
                ],
            ]);

            return $this->finalizeReply(
                $config,
                $phone,
                $user,
                $channel,
                $session,
                "Anda memilih *{$chosen['nama_barang']}* (`{$chosen['kode_barang']}`).\nNUP tersedia: *" . implode(', ', $chosen['nups']) . "*\n\nBalas nomor *NUP* yang ingin dipinjam (bisa Multi-NUP dipisah koma, misal: `" . implode(', ', array_slice($chosen['nups'], 0, 2)) . "`):",
                [['id' => 'cancel_flow', 'title' => 'Batalkan']],
                intent: 'pinjam_choose_nup'
            );
        }

        if ($step === 'select_nup') {
            $kode = (string) ($payload['selected_kode'] ?? '');
            $parts = preg_split('/[\s,;]+/', trim($rawText)) ?: [];
            $nups = [];
            foreach ($parts as $part) {
                $clean = trim(preg_replace('/^nup\s*/i', '', $part));
                if ($clean !== '' && !in_array($clean, $nups, true)) {
                    $nups[] = $clean;
                }
            }

            if (empty($nups)) {
                return $this->finalizeReply(
                    $config,
                    $phone,
                    $user,
                    $channel,
                    $session,
                    "Silakan tulis minimal satu nomor NUP (contoh: `1` atau `1, 3`).",
                    [['id' => 'cancel_flow', 'title' => 'Batalkan']],
                    intent: 'pinjam_empty_nup'
                );
            }

            $resolvedItems = [];
            foreach ($nups as $nupInput) {
                $aset = AssetTetap::where('kode_barang', $kode)
                    ->where('nup', $nupInput)
                    ->first();

                // Coba cocokkan tanpa leading zero (misal "004" vs "4")
                if (!$aset && ctype_digit($nupInput)) {
                    $unpadded = (string) (int) $nupInput;
                    $aset = AssetTetap::where('kode_barang', $kode)
                        ->whereIn('nup', [$unpadded, str_pad($unpadded, 3, '0', STR_PAD_LEFT)])
                        ->first();
                }

                if (!$aset) {
                    return $this->finalizeReply(
                        $config,
                        $phone,
                        $user,
                        $channel,
                        $session,
                        "NUP *{$nupInput}* untuk barang `{$kode}` tidak ditemukan. NUP tersedia: *" . implode(', ', $payload['available_nups'] ?? []) . "*. Silakan balas ulang NUP yang valid:",
                        [['id' => 'cancel_flow', 'title' => 'Batalkan']],
                        intent: 'pinjam_invalid_nup'
                    );
                }

                if ($aset->isKendaraan()) {
                    return $this->finalizeReply(
                        $config,
                        $phone,
                        $user,
                        $channel,
                        $session,
                        "Aset *{$aset->nama_barang}* termasuk kategori kendaraan dan tidak dapat dipinjam melalui modul Peminjaman Barang.",
                        [['id' => 'cancel_flow', 'title' => 'Batalkan']],
                        intent: 'pinjam_kendaraan_blocked'
                    );
                }

                $resolvedItems[] = [
                    'aset_id' => $aset->id,
                    'kode_barang' => $aset->kode_barang,
                    'nup' => (string) $aset->nup,
                    'nama_barang' => $aset->nama_barang,
                    'merek' => $aset->merek,
                    'kategori' => $aset->kategori,
                ];
            }

            $payload['items'] = $resolvedItems;
            $session->update([
                'current_step' => 'input_schedule',
                'payload_json' => $payload,
            ]);

            $nupLabels = implode(', ', array_column($resolvedItems, 'nup'));
            $today = now()->format('d/m/Y');
            $tomorrow = now()->addDay()->format('d/m/Y');

            return $this->finalizeReply(
                $config,
                $phone,
                $user,
                $channel,
                $session,
                "Unit *NUP {$nupLabels}* dipilih (" . count($resolvedItems) . " unit).\n\nMasukkan *Tanggal Pinjam - Kembali & Keperluan* dengan format:\n`{$today} - {$tomorrow}; Rapat Evaluasi Program Mutu`\n_(atau langsung ketik keperluan kegiatan untuk pinjam mulai hari ini hingga besok)_.",
                [['id' => 'cancel_flow', 'title' => 'Batalkan']],
                intent: 'pinjam_input_schedule'
            );
        }

        if ($step === 'input_schedule') {
            [$tglPinjam, $tglKembali, $keperluan] = $this->parseScheduleAndPurpose($rawText);
            if ($keperluan === '') {
                return $this->finalizeReply(
                    $config,
                    $phone,
                    $user,
                    $channel,
                    $session,
                    "Mohon sertakan keperluan peminjaman barang (contoh: `30/12/2026 - 31/12/2026; Rapat di Aula Bandayo Daa`).",
                    [['id' => 'cancel_flow', 'title' => 'Batalkan']],
                    intent: 'pinjam_missing_purpose'
                );
            }

            $items = $payload['items'] ?? [];
            $conflictError = $this->checkMultiNupConflicts($items, $tglPinjam, $tglKembali);
            if ($conflictError !== null) {
                return $this->finalizeReply(
                    $config,
                    $phone,
                    $user,
                    $channel,
                    $session,
                    "⚠️ *Jadwal Bentrok!*\n{$conflictError}\n\nSilakan ubah rentang tanggal atau ketik *Batal* untuk memilih NUP lain.",
                    [['id' => 'cancel_flow', 'title' => 'Batalkan']],
                    intent: 'pinjam_conflict'
                );
            }

            $payload['tanggal_peminjaman'] = $tglPinjam;
            $payload['tanggal_pengembalian'] = $tglKembali;
            $payload['deskripsi_peruntukan'] = $keperluan;

            $session->update([
                'current_step' => 'confirm',
                'payload_json' => $payload,
            ]);

            $nupLabels = implode(', ', array_column($items, 'nup'));
            $nama = $items[0]['nama_barang'] ?? $payload['selected_nama'];
            $kode = $items[0]['kode_barang'] ?? $payload['selected_kode'];

            $summary = implode("\n", [
                "📋 *Ringkasan Peminjaman Barang (Multi-NUP)*",
                "• Barang: *{$nama}* (`{$kode}`)",
                "• Unit NUP: *NUP {$nupLabels}* (" . count($items) . " Unit)",
                "• Jadwal: *" . Carbon::parse($tglPinjam)->format('d/m/Y') . " s.d. " . Carbon::parse($tglKembali)->format('d/m/Y') . "*",
                "• Keperluan: {$keperluan}",
                "",
                "Kirim pengajuan peminjaman ini ke sistem SIPANDU?",
            ]);

            return $this->finalizeReply(
                $config,
                $phone,
                $user,
                $channel,
                $session,
                $summary,
                [
                    ['id' => 'confirm_pinjam', 'title' => 'Konfirmasi Ajukan'],
                    ['id' => 'cancel_flow', 'title' => 'Batalkan'],
                ],
                intent: 'pinjam_confirm_prompt'
            );
        }

        if ($step === 'confirm') {
            $ok = $actionId === 'confirm_pinjam' || in_array(mb_strtolower(trim($rawText)), ['ya', 'ok', 'konfirmasi', 'setuju', 'confirm_pinjam'], true);
            if (!$ok) {
                $session->clearFlow((int) $config->session_timeout_min);
                return $this->sendMainMenu($config, $phone, $user, $channel, $session, "Pengajuan peminjaman dibatalkan.\n");
            }

            $items = $payload['items'] ?? [];
            $tglPinjam = $payload['tanggal_peminjaman'];
            $tglKembali = $payload['tanggal_pengembalian'];
            $keperluan = $payload['deskripsi_peruntukan'];

            // Cek ulang bentrok secara atomik sebelum insert
            $conflictError = $this->checkMultiNupConflicts($items, $tglPinjam, $tglKembali);
            if ($conflictError !== null) {
                $session->clearFlow((int) $config->session_timeout_min);
                return $this->finalizeReply($config, $phone, $user, $channel, $session, "⚠️ Gagal menyimpan karena {$conflictError}", intent: 'pinjam_conflict_final');
            }

            $peminjaman = DB::transaction(function () use ($user, $items, $tglPinjam, $tglKembali, $keperluan) {
                $first = $items[0];
                $totalCount = count($items);
                $nupList = array_column($items, 'nup');
                $namaHeader = $totalCount > 1 ? "{$first['nama_barang']} ({$totalCount} Unit)" : $first['nama_barang'];
                $parentNup = count($nupList) <= 5
                    ? implode(', ', $nupList)
                    : implode(', ', array_slice($nupList, 0, 4)) . ' (+' . (count($nupList) - 4) . ' NUP)';

                $parent = PeminjamanBarang::create([
                    'user_id' => $user->id,
                    'nama_barang' => $namaHeader,
                    'kode_barang' => $first['kode_barang'],
                    'nup' => $parentNup,
                    'kategori' => $first['kategori'] ?? 'Aset Tetap',
                    'merek' => $first['merek'] ?? '-',
                    'jumlah' => $totalCount,
                    'deskripsi_peruntukan' => $keperluan,
                    'request_date' => now()->toDateString(),
                    'tanggal_peminjaman' => $tglPinjam,
                    'tanggal_pengembalian' => $tglKembali,
                    'status' => 'pending',
                ]);

                foreach ($items as $it) {
                    DetailPeminjamanBarang::create([
                        'peminjaman_barang_id' => $parent->id,
                        'aset_tetap_id' => $it['aset_id'],
                        'kode_barang' => $it['kode_barang'],
                        'nup' => $it['nup'],
                        'nama_barang' => $it['nama_barang'],
                        'merek' => $it['merek'] ?? '-',
                        'kategori' => $it['kategori'] ?? 'Aset Tetap',
                        'jumlah' => 1,
                        'kondisi' => 'baik',
                    ]);
                }

                return $parent;
            });

            $session->clearFlow((int) $config->session_timeout_min);

            $notifications = $this->notifyRoleUsers(
                $config,
                'adminasettetap',
                $channel,
                "🔔 *Pengajuan Peminjaman Baru via WhatsApp Bot*\n• Tiket: *#{$peminjaman->id}*\n• Pemohon: *{$user->name}*\n• Barang: {$peminjaman->nama_barang} (NUP: {$peminjaman->nup})\n• Jadwal: " . Carbon::parse($tglPinjam)->format('d/m/Y') . " s.d. " . Carbon::parse($tglKembali)->format('d/m/Y') . "\n• Keperluan: {$keperluan}",
                [
                    ['id' => "wa_forward_pinjam:{$peminjaman->id}", 'title' => 'Teruskan Kasubag'],
                    ['id' => "wa_reject_pinjam:{$peminjaman->id}", 'title' => 'Tolak'],
                ],
                'notify_admin_pinjam',
                'peminjaman_barang',
                $peminjaman->id
            );

            return $this->finalizeReply(
                $config,
                $phone,
                $user,
                $channel,
                $session,
                "✅ *Pengajuan Peminjaman Berhasil Tersimpan!*\n• Nomor Tiket: *PJM-{$peminjaman->id}*\n• Barang: {$peminjaman->nama_barang}\n• NUP: *{$peminjaman->nup}*\n• Status: _Menunggu Review Admin Aset Tetap_\n\nNotifikasi persetujuan telah dikirim otomatis ke Admin Aset Tetap. Ketik *Status* kapan saja untuk memantau progres.",
                [['id' => 'flow_cek_status', 'title' => 'Cek Status'], ['id' => 'main_menu', 'title' => 'Menu Utama']],
                intent: 'pinjam_submitted',
                referenceType: 'peminjaman_barang',
                referenceId: $peminjaman->id,
                notifications: $notifications
            );
        }

        return $this->sendMainMenu($config, $phone, $user, $channel, $session);
    }

    // =========================================================================
    // FLOW 2: PEMINDAHAN / MUTASI BARANG
    // =========================================================================
    private function handleMutasiBarangStep(
        WaSession $session,
        string $rawText,
        ?string $actionId,
        WaBotConfig $config,
        string $phone,
        User $user,
        string $channel
    ): array {
        $payload = $session->payload_json ?? [];
        $step = $session->current_step;

        if ($step === 'search_asset') {
            $kw = trim($rawText);
            // Cek pola "KODE NUP X" atau "KODE X"
            $kodeMatch = null;
            $nupMatch = null;
            if (preg_match('/^([A-Za-z0-9._-]+)\s+(?:nup\s*)?([A-Za-z0-9-]+)$/i', $kw, $m)) {
                $kodeMatch = $m[1];
                $nupMatch = $m[2];
            }

            $query = AssetTetap::query();
            if ($kodeMatch !== null && $nupMatch !== null) {
                $query->where('kode_barang', $kodeMatch)->where('nup', $nupMatch);
            } else {
                $query->where(function ($q) use ($kw) {
                    $q->where('kode_barang', 'like', "%{$kw}%")
                      ->orWhere('nama_barang', 'like', "%{$kw}%")
                      ->orWhere('nup', $kw);
                });
            }

            $assets = $query->orderBy('nama_barang')->orderBy('nup')->limit(8)->get();

            if ($assets->isEmpty() && $kodeMatch !== null) {
                $assets = AssetTetap::where('nama_barang', 'like', "%{$kw}%")
                    ->orWhere('kode_barang', 'like', "%{$kw}%")
                    ->limit(8)
                    ->get();
            }

            if ($assets->isEmpty()) {
                return $this->finalizeReply(
                    $config,
                    $phone,
                    $user,
                    $channel,
                    $session,
                    "Aset tidak ditemukan untuk pencarian *\"{$kw}\"*. Ketik kode barang, nama barang, atau contoh `3050204002 NUP 1`:",
                    [['id' => 'cancel_flow', 'title' => 'Batalkan']],
                    intent: 'mutasi_not_found'
                );
            }

            if ($assets->count() === 1) {
                return $this->promptMutasiDestination($assets->first(), $session, $config, $phone, $user, $channel);
            }

            $candidates = [];
            $lines = ["Ditemukan beberapa aset yang cocok. Balas *nomor aset* yang akan dipindahkan:"];
            $rows = [];
            foreach ($assets->values() as $idx => $a) {
                $n = $idx + 1;
                $candidates[$n] = $a->id;
                $lok = $a->lokasi ?: 'Belum tercatat';
                $lines[] = "{$n}. *{$a->nama_barang}* (`{$a->kode_barang}` • NUP *" . ($a->nup ?: '-') . "*) — Lokasi: _{$lok}_";
                $rows[] = [
                    'id' => 'pick_mutasi_asset:' . $a->id,
                    'title' => "{$n}. " . substr((string) $a->nama_barang, 0, 20),
                    'description' => "NUP " . ($a->nup ?: '-') . " • " . substr((string) $lok, 0, 35),
                ];
            }

            $session->update([
                'current_step' => 'select_asset',
                'payload_json' => ['candidates' => $candidates],
            ]);

            return $this->finalizeReply(
                $config,
                $phone,
                $user,
                $channel,
                $session,
                implode("\n", $lines),
                [['id' => 'cancel_flow', 'title' => 'Batalkan']],
                [['title' => 'Pilih Aset Mutasi', 'rows' => $rows]],
                'Pilih Aset',
                'mutasi_select_asset'
            );
        }

        if ($step === 'select_asset') {
            $candidates = $payload['candidates'] ?? [];
            $asetId = null;
            if ($actionId && str_starts_with($actionId, 'pick_mutasi_asset:')) {
                $asetId = (int) substr($actionId, 18);
            } else {
                $num = (int) preg_replace('/\D+/', '', $rawText);
                $asetId = $candidates[$num] ?? null;
            }

            $aset = $asetId ? AssetTetap::find($asetId) : null;
            if (!$aset) {
                return $this->finalizeReply(
                    $config,
                    $phone,
                    $user,
                    $channel,
                    $session,
                    "Pilihan aset tidak valid. Balas nomor 1-" . count($candidates) . " atau ketik *Batal*.",
                    [['id' => 'cancel_flow', 'title' => 'Batalkan']],
                    intent: 'mutasi_invalid_asset'
                );
            }

            return $this->promptMutasiDestination($aset, $session, $config, $phone, $user, $channel);
        }

        if ($step === 'input_destination') {
            $dest = trim($rawText);
            if ($actionId && str_starts_with($actionId, 'mutasi_dest:')) {
                $dest = substr($actionId, 12);
            }

            if ($dest === '') {
                return $this->finalizeReply(
                    $config,
                    $phone,
                    $user,
                    $channel,
                    $session,
                    "Lokasi tujuan tidak boleh kosong. Ketik nama ruangan/gedung tujuan:",
                    [['id' => 'cancel_flow', 'title' => 'Batalkan']],
                    intent: 'mutasi_empty_dest'
                );
            }

            $payload['lokasi_akhir'] = $dest;
            $session->update([
                'current_step' => 'input_note',
                'payload_json' => $payload,
            ]);

            return $this->finalizeReply(
                $config,
                $phone,
                $user,
                $channel,
                $session,
                "Lokasi tujuan dipilih: *{$dest}*.\n\nKetik *alasan/keterangan pemindahan* barang (contoh: _Penataan ulang ruang kerja tim SNT_):",
                [['id' => 'skip_note', 'title' => 'Tanpa Catatan'], ['id' => 'cancel_flow', 'title' => 'Batalkan']],
                intent: 'mutasi_input_note'
            );
        }

        if ($step === 'input_note') {
            $note = $actionId === 'skip_note' ? 'Diajukan melalui WhatsApp Bot SIPANDU' : trim($rawText);
            $payload['keterangan'] = $note;

            $session->update([
                'current_step' => 'confirm',
                'payload_json' => $payload,
            ]);

            $summary = implode("\n", [
                "🚚 *Konfirmasi Ajuan Mutasi / Pemindahan Barang*",
                "• Barang: *{$payload['nama_barang']}*",
                "• Kode / NUP: `{$payload['kode_barang']}` / *NUP {$payload['nup']}*",
                "• Lokasi Awal: {$payload['lokasi_awal']}",
                "• Lokasi Tujuan: *{$payload['lokasi_akhir']}*",
                "• Kondisi: {$payload['kondisi']}",
                "• Keterangan: {$note}",
                "",
                "Kirim ajuan mutasi ini?",
            ]);

            return $this->finalizeReply(
                $config,
                $phone,
                $user,
                $channel,
                $session,
                $summary,
                [
                    ['id' => 'confirm_mutasi', 'title' => 'Kirim Ajuan Mutasi'],
                    ['id' => 'cancel_flow', 'title' => 'Batalkan'],
                ],
                intent: 'mutasi_confirm_prompt'
            );
        }

        if ($step === 'confirm') {
            $ok = $actionId === 'confirm_mutasi' || in_array(mb_strtolower(trim($rawText)), ['ya', 'ok', 'konfirmasi', 'kirim', 'confirm_mutasi'], true);
            if (!$ok) {
                $session->clearFlow((int) $config->session_timeout_min);
                return $this->sendMainMenu($config, $phone, $user, $channel, $session, "Ajuan mutasi barang dibatalkan.\n");
            }

            $aset = AssetTetap::findOrFail((int) $payload['aset_tetap_id']);
            $ajuan = AjuanMutasi::create([
                'aset_tetap_id' => $aset->id,
                'user_id' => $user->id,
                'kode_barang' => $aset->kode_barang,
                'nup' => $aset->nup,
                'nama_barang' => $aset->nama_barang,
                'lokasi_awal' => $payload['lokasi_awal'],
                'lokasi_akhir' => $payload['lokasi_akhir'],
                'kondisi' => $aset->kondisi ?: 'baik',
                'tanggal_mutasi' => now()->toDateString(),
                'keterangan' => ($payload['keterangan'] ?? '') . ' [Via WA Bot]',
            ]);

            $session->clearFlow((int) $config->session_timeout_min);

            $notifications = $this->notifyRoleUsers(
                $config,
                'adminasettetap',
                $channel,
                "🚚 *Ajuan Mutasi Barang Baru via WhatsApp Bot*\n• No. Ajuan: *{$ajuan->no_ajuan}*\n• Pemohon: *{$user->name}*\n• Aset: *{$ajuan->nama_barang}* (NUP: {$ajuan->nup})\n• Pindah: {$ajuan->lokasi_awal} ➔ *{$ajuan->lokasi_akhir}*\n• Ket.: {$ajuan->keterangan}",
                [
                    ['id' => "wa_approve_mutasi:{$ajuan->id}", 'title' => 'Setujui Mutasi'],
                    ['id' => 'flow_antrean_approval', 'title' => 'Lihat Antrean'],
                ],
                'notify_admin_mutasi',
                'ajuan_mutasi',
                $ajuan->id
            );

            return $this->finalizeReply(
                $config,
                $phone,
                $user,
                $channel,
                $session,
                "✅ *Ajuan Mutasi Berhasil Tercatat!*\n• Nomor Ajuan: *{$ajuan->no_ajuan}*\n• Aset: {$ajuan->nama_barang} (NUP {$ajuan->nup})\n• Pindah: {$ajuan->lokasi_awal} ➔ *{$ajuan->lokasi_akhir}*\n\nNotifikasi persetujuan telah dikirim ke *Admin Aset Tetap*. Lokasi aset pada master BMN akan otomatis diperbarui setelah Admin menyetujui.",
                [['id' => 'flow_cek_status', 'title' => 'Cek Status'], ['id' => 'main_menu', 'title' => 'Menu Utama']],
                intent: 'mutasi_submitted',
                referenceType: 'ajuan_mutasi',
                referenceId: $ajuan->id,
                notifications: $notifications
            );
        }

        return $this->sendMainMenu($config, $phone, $user, $channel, $session);
    }

    private function promptMutasiDestination(
        AssetTetap $aset,
        WaSession $session,
        WaBotConfig $config,
        string $phone,
        User $user,
        string $channel
    ): array {
        $lokasiSaatIni = $aset->lokasi ?: 'Belum tercatat';
        $payload = [
            'aset_tetap_id' => $aset->id,
            'kode_barang' => $aset->kode_barang,
            'nup' => (string) ($aset->nup ?: '-'),
            'nama_barang' => $aset->nama_barang,
            'lokasi_awal' => $lokasiSaatIni,
            'kondisi' => $aset->kondisi ?: 'baik',
        ];

        $session->update([
            'current_step' => 'input_destination',
            'payload_json' => $payload,
        ]);

        // Ambil saran ruangan dari tabel gedung + lokasi aset unik
        $rooms = collect();
        if (Schema::hasTable('gedung')) {
            $rooms = $rooms->merge(Gedung::query()->pluck('nama_gedung'));
        }
        $rooms = $rooms->merge(
            AssetTetap::query()->whereNotNull('lokasi')->where('lokasi', '!=', '')->distinct()->limit(6)->pluck('lokasi')
        )->filter(fn ($r) => trim((string) $r) !== '' && strcasecmp((string) $r, $lokasiSaatIni) !== 0)
         ->unique()
         ->take(3)
         ->values();

        $buttons = [];
        foreach ($rooms as $room) {
            $buttons[] = [
                'id' => 'mutasi_dest:' . substr((string) $room, 0, 200),
                'title' => substr((string) $room, 0, 20),
            ];
        }

        $msg = implode("\n", [
            "📌 *Data Aset Ditemukan:*",
            "• Nama: *{$aset->nama_barang}*",
            "• Kode / NUP: `{$aset->kode_barang}` / *NUP {$payload['nup']}*",
            "• Lokasi Saat Ini: *{$lokasiSaatIni}*",
            "• Kondisi: _{$payload['kondisi']}_",
            "",
            "Ketik atau pilih *Lokasi Ruangan Tujuan* pemindahan barang:",
        ]);

        return $this->finalizeReply(
            $config,
            $phone,
            $user,
            $channel,
            $session,
            $msg,
            $buttons ?: [['id' => 'cancel_flow', 'title' => 'Batalkan']],
            intent: 'mutasi_input_destination'
        );
    }

    // =========================================================================
    // FLOW 3: PERMINTAAN PERSEDIAAN MULTI-ITEM
    // =========================================================================
    private function handlePersediaanStep(
        WaSession $session,
        string $rawText,
        ?string $actionId,
        WaBotConfig $config,
        string $phone,
        User $user,
        string $channel
    ): array {
        $payload = $session->payload_json ?? [];
        $step = $session->current_step;

        if ($step === 'input_items') {
            $catalog = $payload['catalog'] ?? [];
            $segments = array_filter(array_map('trim', explode(',', $rawText)));
            $parsed = [];

            foreach ($segments as $seg) {
                if (!preg_match('/^(.+?)\s*(?:x|\*|:|=)\s*(\d+)$/i', $seg, $m)) {
                    return $this->finalizeReply(
                        $config,
                        $phone,
                        $user,
                        $channel,
                        $session,
                        "Format item *\"{$seg}\"* kurang tepat. Gunakan format `nomor x jumlah`, contoh: `1 x 5, 2 x 2`.",
                        [['id' => 'cancel_flow', 'title' => 'Batalkan']],
                        intent: 'persediaan_format_error'
                    );
                }

                $key = trim($m[1]);
                $qty = (int) $m[2];
                if ($qty < 1) {
                    return $this->finalizeReply($config, $phone, $user, $channel, $session, "Jumlah item minimal 1.", intent: 'persediaan_qty_error');
                }

                $persediaan = null;
                if (ctype_digit($key) && isset($catalog[(int) $key])) {
                    $persediaan = Persediaan::find($catalog[(int) $key]['id']);
                } else {
                    $persediaan = Persediaan::where('kode_barang', $key)
                        ->orWhere('nama_barang', 'like', "%{$key}%")
                        ->first();
                }

                if (!$persediaan) {
                    return $this->finalizeReply(
                        $config,
                        $phone,
                        $user,
                        $channel,
                        $session,
                        "Barang persediaan *\"{$key}\"* tidak ditemukan. Silakan ulangi dengan nomor daftar atau nama yang benar.",
                        [['id' => 'cancel_flow', 'title' => 'Batalkan']],
                        intent: 'persediaan_not_found'
                    );
                }

                $free = $this->calculateAvailablePersediaanStock($persediaan);
                $prevQty = $parsed[$persediaan->id]['jumlah_diminta'] ?? 0;
                $totalReq = $prevQty + $qty;

                if ($totalReq > $free) {
                    return $this->finalizeReply(
                        $config,
                        $phone,
                        $user,
                        $channel,
                        $session,
                        "⚠️ Stok bebas *{$persediaan->nama_barang}* saat ini hanya *{$free} {$persediaan->satuan}* (setelah dikurangi antrean pengajuan aktif).",
                        [['id' => 'cancel_flow', 'title' => 'Batalkan']],
                        intent: 'persediaan_stock_exceeded'
                    );
                }

                $parsed[$persediaan->id] = [
                    'persediaan_id' => $persediaan->id,
                    'kode_barang' => $persediaan->kode_barang,
                    'nama_barang' => $persediaan->nama_barang,
                    'satuan' => $persediaan->satuan ?: 'Unit',
                    'jumlah_diminta' => $totalReq,
                    'free_stock' => $free,
                ];
            }

            if (empty($parsed)) {
                return $this->finalizeReply($config, $phone, $user, $channel, $session, "Masukkan minimal 1 barang persediaan (contoh: `1 x 3`).", intent: 'persediaan_empty');
            }

            $payload['items'] = array_values($parsed);
            $session->update([
                'current_step' => 'input_purpose',
                'payload_json' => $payload,
            ]);

            $listTxt = collect($payload['items'])
                ->map(fn ($i) => "• {$i['nama_barang']} ➔ *{$i['jumlah_diminta']} {$i['satuan']}* (Stok bebas: {$i['free_stock']})")
                ->implode("\n");

            return $this->finalizeReply(
                $config,
                $phone,
                $user,
                $channel,
                $session,
                "✅ *Validasi Stok Berhasil:*\n{$listTxt}\n\nKetik *tujuan penggunaan* permintaan persediaan ini:",
                [['id' => 'cancel_flow', 'title' => 'Batalkan']],
                intent: 'persediaan_input_purpose'
            );
        }

        if ($step === 'input_purpose') {
            $purpose = trim($rawText);
            if ($purpose === '') {
                return $this->finalizeReply($config, $phone, $user, $channel, $session, "Tujuan penggunaan wajib diisi.", intent: 'persediaan_empty_purpose');
            }

            $payload['tujuan_penggunaan'] = $purpose;
            $session->update([
                'current_step' => 'confirm',
                'payload_json' => $payload,
            ]);

            $listTxt = collect($payload['items'])
                ->map(fn ($i) => "• {$i['nama_barang']}: *{$i['jumlah_diminta']} {$i['satuan']}*")
                ->implode("\n");

            return $this->finalizeReply(
                $config,
                $phone,
                $user,
                $channel,
                $session,
                "🧾 *Konfirmasi Permintaan Persediaan*\n{$listTxt}\n• Tujuan: {$purpose}\n\nKirim permintaan ke Admin Persediaan?",
                [
                    ['id' => 'confirm_persediaan', 'title' => 'Kirim Permintaan'],
                    ['id' => 'cancel_flow', 'title' => 'Batalkan'],
                ],
                intent: 'persediaan_confirm_prompt'
            );
        }

        if ($step === 'confirm') {
            $ok = $actionId === 'confirm_persediaan' || in_array(mb_strtolower(trim($rawText)), ['ya', 'ok', 'konfirmasi', 'kirim', 'confirm_persediaan'], true);
            if (!$ok) {
                $session->clearFlow((int) $config->session_timeout_min);
                return $this->sendMainMenu($config, $phone, $user, $channel, $session, "Permintaan persediaan dibatalkan.\n");
            }

            $items = $payload['items'] ?? [];
            $purpose = $payload['tujuan_penggunaan'];

            $permintaan = DB::transaction(function () use ($user, $items, $purpose) {
                $first = $items[0];
                $totalQty = array_sum(array_column($items, 'jumlah_diminta'));
                $count = count($items);
                $namaHeader = $count > 1
                    ? "{$first['nama_barang']} (+ " . ($count - 1) . " barang lainnya)"
                    : $first['nama_barang'];

                $parent = PermintaanPersediaan::create([
                    'kode_barang' => $first['kode_barang'],
                    'nama_barang' => $namaHeader,
                    'persediaan_id' => $first['persediaan_id'],
                    'user_id' => $user->id,
                    'jumlah_diminta' => $totalQty,
                    'satuan' => $count > 1 ? 'Beragam' : $first['satuan'],
                    'tanggal_permintaan' => now()->toDateString(),
                    'tujuan_penggunaan' => $purpose,
                    'status' => 'pending',
                ]);

                foreach ($items as $it) {
                    DetailPermintaanPersediaan::create([
                        'permintaan_persediaan_id' => $parent->id,
                        'persediaan_id' => $it['persediaan_id'],
                        'kode_barang' => $it['kode_barang'],
                        'nama_barang' => $it['nama_barang'],
                        'satuan' => $it['satuan'],
                        'jumlah_diminta' => $it['jumlah_diminta'],
                    ]);
                }

                return $parent;
            });

            $session->clearFlow((int) $config->session_timeout_min);

            $notifications = $this->notifyRoleUsers(
                $config,
                'adminpersediaan',
                $channel,
                "📦 *Permintaan Persediaan Baru via WhatsApp Bot*\n• Tiket: *PRM-{$permintaan->id}*\n• Pemohon: *{$user->name}*\n• Item: {$permintaan->nama_barang} ({$permintaan->jumlah_diminta} total)\n• Tujuan: {$purpose}",
                [['id' => "wa_approve_persediaan:{$permintaan->id}", 'title' => 'Setujui & Potong Stok']],
                'notify_admin_persediaan',
                'permintaan_persediaan',
                $permintaan->id
            );

            return $this->finalizeReply(
                $config,
                $phone,
                $user,
                $channel,
                $session,
                "✅ *Permintaan Persediaan Tersimpan!*\n• Nomor Tiket: *PRM-{$permintaan->id}*\n• Status: _Menunggu Persetujuan Admin Persediaan_\n\nKetik *Status* untuk memantau progres.",
                [['id' => 'flow_cek_status', 'title' => 'Cek Status'], ['id' => 'main_menu', 'title' => 'Menu Utama']],
                intent: 'persediaan_submitted',
                referenceType: 'permintaan_persediaan',
                referenceId: $permintaan->id,
                notifications: $notifications
            );
        }

        return $this->sendMainMenu($config, $phone, $user, $channel, $session);
    }

    // =========================================================================
    // FLOW 4: CEK STOK, CEK STATUS, & LAPOR KERUSAKAN
    // =========================================================================
    private function handleCheckStock(
        WaBotConfig $config,
        string $phone,
        User $user,
        string $channel,
        WaSession $session,
        string $keyword,
        bool $clearAfter = false
    ): array {
        $kw = trim($keyword);
        $asetList = AssetTetap::query()
            ->where('nama_barang', 'like', "%{$kw}%")
            ->orWhere('kode_barang', 'like', "%{$kw}%")
            ->limit(6)
            ->get();

        $persediaanList = Persediaan::query()
            ->where('nama_barang', 'like', "%{$kw}%")
            ->orWhere('kode_barang', 'like', "%{$kw}%")
            ->limit(6)
            ->get();

        if ($clearAfter) {
            $session->clearFlow((int) $config->session_timeout_min);
        }

        $lines = ["🔍 *Hasil Pencarian Stok: \"{$kw}\"*"];
        if ($asetList->isNotEmpty()) {
            $lines[] = "";
            $lines[] = "*Aset Tetap (aset_tetap):*";
            foreach ($asetList as $a) {
                $lines[] = "• *{$a->nama_barang}* (`{$a->kode_barang}` • NUP " . ($a->nup ?: '-') . ") — Lokasi: _" . ($a->lokasi ?: '-') . "_ [{$a->status}]";
            }
        }
        if ($persediaanList->isNotEmpty()) {
            $lines[] = "";
            $lines[] = "*Persediaan (persediaan):*";
            foreach ($persediaanList as $p) {
                $free = $this->calculateAvailablePersediaanStock($p);
                $lines[] = "• *{$p->nama_barang}* (`{$p->kode_barang}`) — Stok Fisik: {$p->jumlah} | Stok Bebas: *{$free} {$p->satuan}*";
            }
        }
        if ($asetList->isEmpty() && $persediaanList->isEmpty()) {
            $lines[] = "Tidak ada barang yang cocok dengan kata kunci tersebut.";
        }

        return $this->finalizeReply(
            $config,
            $phone,
            $user,
            $channel,
            $session,
            implode("\n", $lines),
            [['id' => 'flow_pinjam_barang', 'title' => 'Pinjam Barang'], ['id' => 'main_menu', 'title' => 'Menu Utama']],
            intent: 'cek_stok_result'
        );
    }

    private function handleCheckStatus(
        WaBotConfig $config,
        string $phone,
        User $user,
        string $channel,
        WaSession $session
    ): array {
        $pinjams = PeminjamanBarang::where('user_id', $user->id)->latest('id')->limit(3)->get();
        $mutasis = AjuanMutasi::where('user_id', $user->id)->latest('id')->limit(3)->get();
        $permintaans = PermintaanPersediaan::where('user_id', $user->id)->latest('id')->limit(3)->get();

        $lines = ["📊 *Status Pengajuan Real-Time ({$user->name})*"];

        if ($pinjams->isNotEmpty()) {
            $lines[] = "";
            $lines[] = "*Peminjaman Barang:*";
            foreach ($pinjams as $p) {
                $prefix = trim((string) config('wabot.prefix', 'wa-bot'), '/') ?: 'wa-bot';
                $bast = in_array($p->status, ['disetujui', 'selesai', 'proses_pengembalian'], true)
                    ? " • BAST: /{$prefix}/bast/{$p->id}"
                    : "";
                $lines[] = "• *PJM-{$p->id}* ({$p->nama_barang} | NUP {$p->nup}) ➔ *{$p->status}*{$bast}";
            }
        }

        if ($mutasis->isNotEmpty()) {
            $lines[] = "";
            $lines[] = "*Pemindahan / Mutasi Barang:*";
            foreach ($mutasis as $m) {
                $done = MutasiBarang::where('aset_tetap_id', $m->aset_tetap_id)
                    ->where('lokasi_akhir', $m->lokasi_akhir)
                    ->whereDate('tanggal_mutasi', $m->tanggal_mutasi?->toDateString() ?? now()->toDateString())
                    ->exists();
                $st = $done ? 'Mutasi Selesai' : 'Menunggu Verifikasi Admin';
                $lines[] = "• *{$m->no_ajuan}* ({$m->nama_barang} NUP {$m->nup}: {$m->lokasi_awal} ➔ {$m->lokasi_akhir}) ➔ *{$st}*";
            }
        }

        if ($permintaans->isNotEmpty()) {
            $lines[] = "";
            $lines[] = "*Permintaan Persediaan:*";
            foreach ($permintaans as $pr) {
                $lines[] = "• *PRM-{$pr->id}* ({$pr->nama_barang} • {$pr->jumlah_diminta}) ➔ *{$pr->status}*";
            }
        }

        if ($pinjams->isEmpty() && $mutasis->isEmpty() && $permintaans->isEmpty()) {
            $lines[] = "\nBelum ada riwayat pengajuan atas akun Anda.";
        }

        return $this->finalizeReply(
            $config,
            $phone,
            $user,
            $channel,
            $session,
            implode("\n", $lines),
            [['id' => 'main_menu', 'title' => 'Menu Utama']],
            intent: 'cek_status'
        );
    }

    private function handleLaporKerusakanStep(
        WaSession $session,
        string $rawText,
        ?string $actionId,
        WaBotConfig $config,
        string $phone,
        User $user,
        string $channel
    ): array {
        $payload = $session->payload_json ?? [];
        $step = $session->current_step;

        if ($step === 'search_asset') {
            $kw = trim($rawText);
            $aset = AssetTetap::where('kode_barang', 'like', "%{$kw}%")
                ->orWhere('nama_barang', 'like', "%{$kw}%")
                ->first();

            if (!$aset) {
                return $this->finalizeReply($config, $phone, $user, $channel, $session, "Aset *\"{$kw}\"* tidak ditemukan. Ketik kode atau nama barang lain:", [['id' => 'cancel_flow', 'title' => 'Batalkan']], intent: 'rusak_not_found');
            }

            $session->update([
                'current_step' => 'input_detail',
                'payload_json' => [
                    'aset_tetap_id' => $aset->id,
                    'kode_barang' => $aset->kode_barang,
                    'nup' => $aset->nup,
                    'nama_barang' => $aset->nama_barang,
                    'lokasi' => $aset->lokasi ?: 'BPMP Gorontalo',
                ],
            ]);

            return $this->finalizeReply(
                $config,
                $phone,
                $user,
                $channel,
                $session,
                "Aset: *{$aset->nama_barang}* (`{$aset->kode_barang}` • NUP " . ($aset->nup ?: '-') . ").\nKetik *deskripsi kerusakan* (tambahkan kata _Berat_ jika Rusak Berat):",
                [['id' => 'cancel_flow', 'title' => 'Batalkan']],
                intent: 'rusak_input_detail'
            );
        }

        if ($step === 'input_detail') {
            $desc = trim($rawText);
            $kondisi = str_contains(mb_strtolower($desc), 'berat') ? 'Rusak Berat' : 'Rusak Ringan';

            $kerusakan = Kerusakan::create([
                'user_id' => $user->id,
                'tanggal_input' => now()->toDateString(),
                'nama_barang' => $payload['nama_barang'],
                'kode_barang' => $payload['kode_barang'],
                'nup' => $payload['nup'],
                'kondisi' => $kondisi,
                'lokasi' => $payload['lokasi'],
                'deskripsi' => $desc . ' [Dilaporkan via WA Bot]',
            ]);

            if ($kondisi === 'Rusak Berat' && !empty($payload['aset_tetap_id'])) {
                AssetTetap::whereKey($payload['aset_tetap_id'])->update(['kondisi' => 'Rusak Berat']);
            }

            $session->clearFlow((int) $config->session_timeout_min);

            return $this->finalizeReply(
                $config,
                $phone,
                $user,
                $channel,
                $session,
                "✅ *Laporan Kerusakan Tercatat!*\n• ID Laporan: *#{$kerusakan->id}*\n• Barang: {$kerusakan->nama_barang}\n• Kondisi: *{$kondisi}*\n\nData otomatis masuk ke daftar Kerusakan Admin Sarpras.",
                [['id' => 'main_menu', 'title' => 'Menu Utama']],
                intent: 'rusak_submitted',
                referenceType: 'kerusakan',
                referenceId: $kerusakan->id
            );
        }

        return $this->sendMainMenu($config, $phone, $user, $channel, $session);
    }

    // =========================================================================
    // FLOW 5: ANTREAN & PERSETUJUAN INTERAKTIF ADMIN / KASUBAG VIA WHATSAPP
    // =========================================================================
    private function handleApprovalQueue(
        WaBotConfig $config,
        string $phone,
        User $user,
        string $channel,
        WaSession $session
    ): array {
        if (!$user->hasRole(['adminasettetap', 'adminpersediaan', 'kasubag', 'superadmin'])) {
            return $this->finalizeReply($config, $phone, $user, $channel, $session, "Akses ditolak: menu Antrean Persetujuan hanya untuk Admin BMN dan Kasubag Umum.", intent: 'approval_forbidden');
        }

        $lines = ["📝 *Antrean Persetujuan Aktif ({$user->role_label})*"];
        $buttons = [];

        if ($user->hasRole(['adminasettetap', 'superadmin'])) {
            $pendingPinjam = PeminjamanBarang::whereIn('status', ['pending', 'dalam_review'])->latest('id')->limit(3)->get();
            foreach ($pendingPinjam as $p) {
                $lines[] = "• Pinjam *PJM-{$p->id}*: {$p->nama_barang} (NUP {$p->nup}) — _{$p->user?->name}_";
                if (count($buttons) < 3) {
                    $buttons[] = ['id' => "wa_forward_pinjam:{$p->id}", 'title' => "Teruskan PJM-{$p->id}"];
                }
            }

            $pendingMutasi = AjuanMutasi::latest('id')->limit(5)->get()->filter(function (AjuanMutasi $m) {
                return !MutasiBarang::where('aset_tetap_id', $m->aset_tetap_id)
                    ->where('lokasi_akhir', $m->lokasi_akhir)
                    ->whereDate('tanggal_mutasi', $m->tanggal_mutasi?->toDateString() ?? now()->toDateString())
                    ->exists();
            })->take(3);

            foreach ($pendingMutasi as $m) {
                $lines[] = "• Mutasi *{$m->no_ajuan}*: {$m->nama_barang} ({$m->lokasi_awal} ➔ {$m->lokasi_akhir})";
                if (count($buttons) < 3) {
                    $buttons[] = ['id' => "wa_approve_mutasi:{$m->id}", 'title' => "Acc {$m->no_ajuan}"];
                }
            }
        }

        if ($user->hasRole(['kasubag', 'superadmin'])) {
            $forKasubag = PeminjamanBarang::where('status', 'diteruskan_kasubag')->latest('id')->limit(3)->get();
            foreach ($forKasubag as $p) {
                $lines[] = "• Eskalasi *PJM-{$p->id}*: {$p->nama_barang} (NUP {$p->nup}) — _{$p->user?->name}_";
                if (count($buttons) < 3) {
                    $buttons[] = ['id' => "wa_approve_pinjam:{$p->id}", 'title' => "Setujui PJM-{$p->id}"];
                }
            }
        }

        if ($user->hasRole(['adminpersediaan', 'superadmin'])) {
            $pendingPers = PermintaanPersediaan::where('status', 'pending')->latest('id')->limit(3)->get();
            foreach ($pendingPers as $pr) {
                $lines[] = "• Persediaan *PRM-{$pr->id}*: {$pr->nama_barang} ({$pr->jumlah_diminta})";
                if (count($buttons) < 3) {
                    $buttons[] = ['id' => "wa_approve_persediaan:{$pr->id}", 'title' => "Acc PRM-{$pr->id}"];
                }
            }
        }

        if (count($lines) === 1) {
            $lines[] = "\nTidak ada antrean pengajuan yang menunggu tindakan Anda saat ini.";
        }

        if (empty($buttons)) {
            $buttons[] = ['id' => 'main_menu', 'title' => 'Menu Utama'];
        }

        return $this->finalizeReply(
            $config,
            $phone,
            $user,
            $channel,
            $session,
            implode("\n", $lines),
            $buttons,
            intent: 'approval_queue'
        );
    }

    private function isDirectApprovalAction(string $actionId): bool
    {
        return str_starts_with($actionId, 'wa_forward_pinjam:')
            || str_starts_with($actionId, 'wa_approve_pinjam:')
            || str_starts_with($actionId, 'wa_reject_pinjam:')
            || str_starts_with($actionId, 'wa_approve_mutasi:')
            || str_starts_with($actionId, 'wa_approve_persediaan:');
    }

    private function handleDirectApprovalAction(
        string $actionId,
        User $actor,
        WaBotConfig $config,
        string $channel
    ): array {
        if (!$config->feature_approval_wa) {
            return ['text' => 'Fitur persetujuan langsung via WhatsApp Bot sedang dinonaktifkan oleh Super Admin.', 'intent' => 'approval_disabled'];
        }

        [$verb, $idStr] = explode(':', $actionId, 2);
        $targetId = (int) $idStr;

        if ($verb === 'wa_forward_pinjam') {
            if (!$actor->hasRole(['adminasettetap', 'superadmin'])) {
                return ['text' => 'Akses ditolak: hanya Admin Aset Tetap yang berwenang meneruskan peminjaman.', 'intent' => 'approval_forbidden'];
            }

            $res = DB::transaction(function () use ($targetId, $actor) {
                $peminjaman = PeminjamanBarang::with('user')->whereKey($targetId)->lockForUpdate()->firstOrFail();
                if (!in_array($peminjaman->status, ['pending', 'dalam_review'], true)) {
                    return ['error' => "Tiket PJM-{$peminjaman->id} sudah diproses sebelumnya (status: {$peminjaman->status})."];
                }
                if ($peminjaman->containsKendaraanAsset()) {
                    return ['error' => "Tiket PJM-{$peminjaman->id} mengandung kendaraan sehingga tidak boleh diteruskan melalui Peminjaman Barang."];
                }

                $peminjaman->status = 'diteruskan_kasubag';
                $peminjaman->reviewed_by_adminasettetap_id = $actor->id;
                $peminjaman->diteruskan_ke_kasubag_date = now();
                $peminjaman->save();

                return ['peminjaman' => $peminjaman];
            });

            if (isset($res['error'])) {
                return ['text' => $res['error'], 'intent' => 'approval_conflict'];
            }

            /** @var PeminjamanBarang $p */
            $p = $res['peminjaman'];
            $notifs = $this->notifyRoleUsers(
                $config,
                'kasubag',
                $channel,
                "📝 *Permohonan Persetujuan Kasubag Umum*\nDiteruskan oleh: _{$actor->name}_\n• Tiket: *PJM-{$p->id}*\n• Pemohon: *{$p->user?->name}*\n• Barang: {$p->nama_barang} (NUP: {$p->nup})\n• Jadwal: " . $p->tanggal_peminjaman?->format('d/m/Y') . " s.d. " . $p->tanggal_pengembalian?->format('d/m/Y'),
                [
                    ['id' => "wa_approve_pinjam:{$p->id}", 'title' => 'Setujui & Terbit BAST'],
                    ['id' => "wa_reject_pinjam:{$p->id}", 'title' => 'Tolak'],
                ],
                'notify_kasubag_pinjam',
                'peminjaman_barang',
                $p->id
            );

            return [
                'text' => "✅ *PJM-{$p->id} Diteruskan ke Kasubag Umum!*\nStatus di Portal Web & basis data telah diperbarui menjadi _diteruskan_kasubag_.",
                'buttons' => [['id' => 'flow_antrean_approval', 'title' => 'Antrean Lain'], ['id' => 'main_menu', 'title' => 'Menu Utama']],
                'intent' => 'wa_forward_pinjam_ok',
                'reference_type' => 'peminjaman_barang',
                'reference_id' => $p->id,
                'notifications' => $notifs,
            ];
        }

        if ($verb === 'wa_approve_pinjam') {
            if (!$actor->hasRole(['kasubag', 'superadmin'])) {
                return ['text' => 'Akses ditolak: persetujuan akhir hanya dapat diberikan oleh Kasubag Umum.', 'intent' => 'approval_forbidden'];
            }

            $res = DB::transaction(function () use ($targetId, $actor) {
                $peminjaman = PeminjamanBarang::with('user')->whereKey($targetId)->lockForUpdate()->firstOrFail();
                if ($peminjaman->status !== 'diteruskan_kasubag') {
                    return ['error' => "Tiket PJM-{$peminjaman->id} belum diteruskan atau sudah diproses (status: {$peminjaman->status})."];
                }

                $peminjaman->status = 'disetujui';
                $peminjaman->approved_by_kasubag_id = $actor->id;
                $peminjaman->approved_by_kasubag_date = now();
                $peminjaman->save();

                return ['peminjaman' => $peminjaman];
            });

            if (isset($res['error'])) {
                return ['text' => $res['error'], 'intent' => 'approval_conflict'];
            }

            /** @var PeminjamanBarang $p */
            $p = $res['peminjaman'];
            $notifs = [];
            if ($p->user) {
                $prefix = trim((string) config('wabot.prefix', 'wa-bot'), '/') ?: 'wa-bot';
                $notifs = $this->notifySingleUser(
                    $config,
                    $p->user,
                    $channel,
                    "✅ *Peminjaman Disetujui Kasubag Umum!*\n• Tiket: *PJM-{$p->id}*\n• Barang: {$p->nama_barang} (NUP: {$p->nup})\n• Dokumen BAST PDF siap diunduh melalui tautan: `/{$prefix}/bast/{$p->id}`",
                    [['id' => 'flow_cek_status', 'title' => 'Cek Status']],
                    'notify_pemohon_approved',
                    'peminjaman_barang',
                    $p->id
                );
            }

            return [
                'text' => "✅ *PJM-{$p->id} Disetujui!*\nStatus diperbarui menjadi _disetujui_ dan tautan unduh *BAST PDF* otomatis dikirim ke WhatsApp pemohon.",
                'buttons' => [['id' => 'flow_antrean_approval', 'title' => 'Antrean Lain'], ['id' => 'main_menu', 'title' => 'Menu Utama']],
                'intent' => 'wa_approve_pinjam_ok',
                'reference_type' => 'peminjaman_barang',
                'reference_id' => $p->id,
                'notifications' => $notifs,
            ];
        }

        if ($verb === 'wa_reject_pinjam') {
            if (!$actor->hasRole(['adminasettetap', 'kasubag', 'superadmin'])) {
                return ['text' => 'Akses ditolak.', 'intent' => 'approval_forbidden'];
            }

            $peminjaman = DB::transaction(function () use ($targetId, $actor) {
                $p = PeminjamanBarang::with('user')->whereKey($targetId)->lockForUpdate()->firstOrFail();
                if (!in_array($p->status, ['pending', 'dalam_review', 'diteruskan_kasubag'], true)) {
                    return null;
                }
                $p->status = 'ditolak';
                if ($actor->isKasubag()) {
                    $p->approved_by_kasubag_id = $actor->id;
                    $p->approved_by_kasubag_date = now();
                } else {
                    $p->reviewed_by_adminasettetap_id = $actor->id;
                }
                $p->komentar = 'Ditolak melalui WhatsApp Bot oleh ' . $actor->name;
                $p->save();
                return $p;
            });

            if (!$peminjaman) {
                return ['text' => 'Pengajuan sudah diproses sebelumnya.', 'intent' => 'approval_conflict'];
            }

            $notifs = $peminjaman->user
                ? $this->notifySingleUser($config, $peminjaman->user, $channel, "❌ Pengajuan *PJM-{$peminjaman->id}* ({$peminjaman->nama_barang}) *ditolak* oleh {$actor->name}.", [], 'notify_pemohon_rejected', 'peminjaman_barang', $peminjaman->id)
                : [];

            return [
                'text' => "❌ Pengajuan *PJM-{$peminjaman->id}* ditandai sebagai *ditolak* dan pemohon telah diberi notifikasi.",
                'buttons' => [['id' => 'main_menu', 'title' => 'Menu Utama']],
                'intent' => 'wa_reject_pinjam_ok',
                'reference_type' => 'peminjaman_barang',
                'reference_id' => $peminjaman->id,
                'notifications' => $notifs,
            ];
        }

        if ($verb === 'wa_approve_mutasi') {
            if (!$actor->hasRole(['adminasettetap', 'superadmin'])) {
                return ['text' => 'Akses ditolak: persetujuan mutasi aset hanya untuk Admin Aset Tetap.', 'intent' => 'approval_forbidden'];
            }

            $res = DB::transaction(function () use ($targetId, $actor) {
                $ajuan = AjuanMutasi::with(['asetTetap', 'user'])->whereKey($targetId)->lockForUpdate()->firstOrFail();
                $aset = AssetTetap::whereKey($ajuan->aset_tetap_id)->lockForUpdate()->firstOrFail();

                $alreadyMoved = MutasiBarang::where('aset_tetap_id', $aset->id)
                    ->where('lokasi_akhir', $ajuan->lokasi_akhir)
                    ->whereDate('tanggal_mutasi', $ajuan->tanggal_mutasi?->toDateString() ?? now()->toDateString())
                    ->exists();

                if ($alreadyMoved && $aset->lokasi === $ajuan->lokasi_akhir) {
                    return ['error' => "Ajuan {$ajuan->no_ajuan} sudah dieksekusi mutasi sebelumnya."];
                }

                $mutasi = MutasiBarang::create([
                    'aset_tetap_id' => $aset->id,
                    'user_id' => $actor->id,
                    'kode_barang' => $aset->kode_barang,
                    'nup' => $aset->nup,
                    'nama_barang' => $aset->nama_barang,
                    'lokasi_awal' => $ajuan->lokasi_awal,
                    'lokasi_akhir' => $ajuan->lokasi_akhir,
                    'kondisi' => $ajuan->kondisi ?: $aset->kondisi,
                    'tanggal_mutasi' => $ajuan->tanggal_mutasi?->toDateString() ?? now()->toDateString(),
                    'keterangan' => trim(($ajuan->keterangan ?? '') . " (Disetujui {$actor->name} via WA Bot)"),
                ]);

                $aset->update(['lokasi' => $ajuan->lokasi_akhir]);

                return ['ajuan' => $ajuan, 'mutasi' => $mutasi, 'aset' => $aset];
            });

            if (isset($res['error'])) {
                return ['text' => $res['error'], 'intent' => 'approval_conflict'];
            }

            /** @var AjuanMutasi $ajuan */
            $ajuan = $res['ajuan'];
            /** @var MutasiBarang $mutasi */
            $mutasi = $res['mutasi'];

            $notifs = $ajuan->user
                ? $this->notifySingleUser(
                    $config,
                    $ajuan->user,
                    $channel,
                    "✅ *Mutasi Barang Selesai ({$ajuan->no_ajuan} ➔ {$mutasi->no_mutasi})!*\n• Aset: *{$ajuan->nama_barang}* (NUP {$ajuan->nup})\n• Lokasi Terbaru pada Master BMN: *{$ajuan->lokasi_akhir}*",
                    [['id' => 'flow_cek_status', 'title' => 'Cek Status']],
                    'notify_pemohon_mutasi_ok',
                    'mutasi_barang',
                    $mutasi->id
                )
                : [];

            return [
                'text' => "✅ *Mutasi {$ajuan->no_ajuan} Disetujui & Dieksekusi!*\n• Tercatat di *mutasi_barang* (`{$mutasi->no_mutasi}`)\n• Lokasi pada *aset_tetap* otomatis berubah menjadi: *{$ajuan->lokasi_akhir}*",
                'buttons' => [['id' => 'flow_antrean_approval', 'title' => 'Antrean Lain'], ['id' => 'main_menu', 'title' => 'Menu Utama']],
                'intent' => 'wa_approve_mutasi_ok',
                'reference_type' => 'mutasi_barang',
                'reference_id' => $mutasi->id,
                'notifications' => $notifs,
            ];
        }

        if ($verb === 'wa_approve_persediaan') {
            if (!$actor->hasRole(['adminpersediaan', 'superadmin'])) {
                return ['text' => 'Akses ditolak: hanya Admin Persediaan yang dapat menyetujui permintaan persediaan.', 'intent' => 'approval_forbidden'];
            }

            KartuPersediaanService::ensureKeteranganColumn();

            $res = DB::transaction(function () use ($targetId, $actor) {
                $permintaan = PermintaanPersediaan::with(['items.persediaan', 'persediaan', 'user'])
                    ->whereKey($targetId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($permintaan->status !== 'pending') {
                    return ['error' => "Tiket PRM-{$permintaan->id} sudah diproses sebelumnya (status: {$permintaan->status})."];
                }

                $totalDisetujui = 0;
                $hasPersediaanIdCol = Schema::hasColumn('transaksi_keluar_persediaan', 'persediaan_id');
                $hasPermintaanIdCol = Schema::hasColumn('transaksi_keluar_persediaan', 'permintaan_persediaan_id');
                $hasBatchAlokasiCol = Schema::hasColumn('transaksi_keluar_persediaan', 'batch_alokasi');
                $hasKeteranganCol = Schema::hasColumn('transaksi_keluar_persediaan', 'keterangan');

                foreach ($permintaan->items as $detail) {
                    $pers = $detail->persediaan_id ? Persediaan::whereKey($detail->persediaan_id)->lockForUpdate()->first() : null;
                    $qty = (int) $detail->jumlah_diminta;
                    if (!$pers || $qty > (int) $pers->jumlah) {
                        return ['error' => "Stok fisik {$detail->nama_barang} tidak mencukupi untuk disetujui ({$qty} diminta)."];
                    }
                    $detail->update(['jumlah_disetujui' => $qty]);
                    $totalDisetujui += $qty;

                    $fifo = PersediaanBatchService::deductFifo($pers, $qty);
                    $trx = [
                        'tanggal_input' => now()->toDateString(),
                        'kode_kategori' => $pers->kode_kategori ?? '-',
                        'kategori' => $pers->kategori ?? '-',
                        'kode_barang' => $pers->kode_barang ?? ($detail->kode_barang ?? '-'),
                        'nama_barang' => $pers->nama_barang ?? ($detail->nama_barang ?? '-'),
                        'jumlah_keluar' => $qty,
                        'harga' => $fifo['harga_satuan'],
                        'total' => $fifo['total_nilai'],
                        'satuan' => $pers->satuan ?? ($detail->satuan ?? 'Unit'),
                        'user_id' => $actor->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                    if ($hasPersediaanIdCol) {
                        $trx['persediaan_id'] = $pers->id;
                    }
                    if ($hasPermintaanIdCol) {
                        $trx['permintaan_persediaan_id'] = $permintaan->id;
                    }
                    if ($hasBatchAlokasiCol) {
                        $trx['batch_alokasi'] = json_encode($fifo['alokasi']);
                    }
                    if ($hasKeteranganCol) {
                        $trx['keterangan'] = KartuPersediaanService::buildPermintaanKeterangan($permintaan);
                    }
                    DB::table('transaksi_keluar_persediaan')->insert($trx);
                }

                $update = [
                    'status' => 'disetujui',
                    'reviewed_by_adminpersediaan_id' => $actor->id,
                    'approved_by_kasubag_id' => $actor->id,
                    'jumlah_disetujui' => $totalDisetujui,
                ];
                if (Schema::hasColumn('permintaan_persediaan', 'tanggal_penerimaan')) {
                    $update['tanggal_penerimaan'] = now()->toDateString();
                }
                $permintaan->update($update);

                return ['permintaan' => $permintaan];
            });

            if (isset($res['error'])) {
                return ['text' => $res['error'], 'intent' => 'approval_conflict'];
            }

            /** @var PermintaanPersediaan $pr */
            $pr = $res['permintaan'];
            $notifs = $pr->user
                ? $this->notifySingleUser(
                    $config,
                    $pr->user,
                    $channel,
                    "✅ *Permintaan Persediaan PRM-{$pr->id} Disetujui!*\n• Item: {$pr->nama_barang} ({$pr->jumlah_disetujui})\n• Stok sudah dipotong dan barang siap diambil di ruang Persediaan.",
                    [['id' => 'flow_cek_status', 'title' => 'Cek Status']],
                    'notify_pemohon_persediaan_ok',
                    'permintaan_persediaan',
                    $pr->id
                )
                : [];

            return [
                'text' => "✅ *Permintaan PRM-{$pr->id} Disetujui!*\nStok barang telah dipotong otomatis dan transaksi keluar tercatat.",
                'buttons' => [['id' => 'main_menu', 'title' => 'Menu Utama']],
                'intent' => 'wa_approve_persediaan_ok',
                'reference_type' => 'permintaan_persediaan',
                'reference_id' => $pr->id,
                'notifications' => $notifs,
            ];
        }

        return ['text' => 'Aksi tidak dikenali.', 'intent' => 'unknown_action'];
    }

    // =========================================================================
    // HELPERS: STOCK, CONFLICT CHECK, PARSERS, NOTIFICATIONS & LOGGING
    // =========================================================================
    private function calculateAvailablePersediaanStock(Persediaan $persediaan): int
    {
        $legacyQueue = (int) PermintaanPersediaan::where('persediaan_id', $persediaan->id)
            ->whereDoesntHave('items')
            ->whereIn('status', ['pending', 'dalam_review', 'diteruskan_kasubag'])
            ->sum(DB::raw('COALESCE(jumlah_disetujui, jumlah_diminta)'));

        $detailQueue = (int) DetailPermintaanPersediaan::where('persediaan_id', $persediaan->id)
            ->whereHas('permintaanPersediaan', function ($q) {
                $q->whereIn('status', ['pending', 'dalam_review', 'diteruskan_kasubag']);
            })
            ->sum(DB::raw('COALESCE(jumlah_disetujui, jumlah_diminta)'));

        return max(0, (int) $persediaan->jumlah - ($legacyQueue + $detailQueue));
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function checkMultiNupConflicts(array $items, string $tglPinjam, string $tglKembali): ?string
    {
        $statusAktif = ['pending', 'diteruskan_kasubag', 'disetujui', 'disetujui_admin', 'proses_pengembalian'];

        foreach ($items as $it) {
            $kodeBarang = $it['kode_barang'];
            $nup = $it['nup'];

            $bentrokDetail = DetailPeminjamanBarang::where('kode_barang', $kodeBarang)
                ->when($nup, fn ($q) => $q->where('nup', $nup))
                ->whereHas('peminjamanBarang', function ($q) use ($statusAktif, $tglPinjam, $tglKembali) {
                    $q->whereIn('status', $statusAktif)
                      ->whereDate('tanggal_peminjaman', '<=', $tglKembali)
                      ->whereDate('tanggal_pengembalian', '>=', $tglPinjam);
                })->exists();

            $bentrokLegacy = PeminjamanBarang::where('kode_barang', $kodeBarang)
                ->when($nup, fn ($q) => $q->where('nup', $nup))
                ->whereIn('status', $statusAktif)
                ->whereDate('tanggal_peminjaman', '<=', $tglKembali)
                ->whereDate('tanggal_pengembalian', '>=', $tglPinjam)
                ->exists();

            if ($bentrokDetail || $bentrokLegacy) {
                return "Barang {$kodeBarang} (NUP {$nup}) sudah dipinjam pada rentang tanggal tersebut.";
            }

            $belumKembali = DetailPeminjamanBarang::where('kode_barang', $kodeBarang)
                ->when($nup, fn ($q) => $q->where('nup', $nup))
                ->whereHas('peminjamanBarang', function ($q) use ($statusAktif, $tglPinjam) {
                    $q->whereIn('status', $statusAktif)
                      ->whereDate('tanggal_pengembalian', '<', $tglPinjam);
                })->exists();

            if (!$belumKembali) {
                $belumKembali = PeminjamanBarang::where('kode_barang', $kodeBarang)
                    ->when($nup, fn ($q) => $q->where('nup', $nup))
                    ->whereIn('status', $statusAktif)
                    ->whereDate('tanggal_pengembalian', '<', $tglPinjam)
                    ->exists();
            }

            if ($belumKembali) {
                return "Barang {$kodeBarang} (NUP {$nup}) belum dikembalikan oleh peminjam sebelumnya.";
            }
        }

        return null;
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function parseScheduleAndPurpose(string $rawText): array
    {
        $text = trim($rawText);
        $purpose = $text;
        $tglPinjam = now()->toDateString();
        $tglKembali = now()->addDay()->toDateString();

        if (str_contains($text, ';')) {
            [$datePart, $purposePart] = array_map('trim', explode(';', $text, 2));
            $purpose = $purposePart;

            if (preg_match_all('/(\d{4}-\d{2}-\d{2}|\d{2}\/\d{2}\/\d{4})/', $datePart, $matches) && !empty($matches[1])) {
                $parsedDates = [];
                foreach ($matches[1] as $dStr) {
                    try {
                        $parsedDates[] = str_contains($dStr, '/')
                            ? Carbon::createFromFormat('d/m/Y', $dStr)->toDateString()
                            : Carbon::parse($dStr)->toDateString();
                    } catch (\Throwable $e) {
                        // abaikan tanggal tak valid
                    }
                }
                if (count($parsedDates) >= 1) {
                    $tglPinjam = $parsedDates[0];
                    $tglKembali = $parsedDates[1] ?? $parsedDates[0];
                    if ($tglKembali < $tglPinjam) {
                        $tglKembali = $tglPinjam;
                    }
                }
            }
        }

        return [$tglPinjam, $tglKembali, $purpose];
    }

    /**
     * @param  array<int, array{id: string, title: string}>  $buttons
     * @return array<int, array<string, mixed>>
     */
    private function notifyRoleUsers(
        WaBotConfig $config,
        string $role,
        string $channel,
        string $text,
        array $buttons,
        string $intent,
        string $referenceType,
        int $referenceId
    ): array {
        if (!$config->auto_approval_notif) {
            return [];
        }

        $recipients = User::query()
            ->where('role', $role)
            ->where('is_active', true)
            ->get();

        $out = [];
        foreach ($recipients as $recipient) {
            $out = array_merge($out, $this->notifySingleUser(
                $config,
                $recipient,
                $channel,
                $text,
                $buttons,
                $intent,
                $referenceType,
                $referenceId
            ));
        }
        return $out;
    }

    /**
     * @param  array<int, array{id: string, title: string}>  $buttons
     * @return array<int, array<string, mixed>>
     */
    private function notifySingleUser(
        WaBotConfig $config,
        User $recipient,
        string $channel,
        string $text,
        array $buttons,
        string $intent,
        string $referenceType,
        int $referenceId
    ): array {
        $toPhone = PhoneNormalizer::normalize($recipient->nomor_telepon) ?: ('user-' . $recipient->id);
        $sendRes = $this->cloudClient->sendReply($config, $toPhone, $text, $buttons);

        $this->logMessage([
            'user_id' => $recipient->id,
            'wa_phone' => $toPhone,
            'wa_message_id' => $sendRes['wa_message_id'] ?? null,
            'direction' => 'out',
            'channel' => $channel,
            'intent' => $intent,
            'message_text' => $text,
            'interactive_payload' => ['buttons' => $buttons],
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'status_delivery' => $sendRes['simulated'] ? 'queued_local' : ($sendRes['sent'] ? 'delivered' : 'failed'),
            'http_status' => $sendRes['http_status'] ?? 200,
        ]);

        return [[
            'recipient_id' => $recipient->id,
            'recipient_name' => $recipient->name,
            'recipient_role' => $recipient->role,
            'wa_phone' => $toPhone,
            'text' => $text,
            'buttons' => $buttons,
        ]];
    }

    /**
     * @param  array<int, array{id: string, title: string}>  $buttons
     * @param  array<int, array{title: string, rows: array<int, array<string, string>>}>  $listSections
     * @param  array<int, array<string, mixed>>  $notifications
     * @return array<string, mixed>
     */
    private function finalizeReply(
        WaBotConfig $config,
        string $phone,
        ?User $user,
        string $channel,
        ?WaSession $session,
        string $text,
        array $buttons = [],
        array $listSections = [],
        ?string $listButtonLabel = null,
        string $intent = 'reply',
        ?string $referenceType = null,
        ?int $referenceId = null,
        array $notifications = []
    ): array {
        $sendRes = $this->cloudClient->sendReply($config, $phone, $text, $buttons, $listSections, $listButtonLabel);

        $this->logMessage([
            'user_id' => $user?->id,
            'wa_phone' => $phone ?: 'unknown',
            'wa_message_id' => $sendRes['wa_message_id'] ?? null,
            'direction' => 'out',
            'channel' => $channel,
            'intent' => $intent,
            'message_text' => $text,
            'interactive_payload' => [
                'buttons' => $buttons,
                'list_sections' => $listSections,
                'list_button_label' => $listButtonLabel,
            ],
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'status_delivery' => $sendRes['simulated'] ? 'simulated_ok' : ($sendRes['sent'] ? 'delivered' : 'failed'),
            'http_status' => $sendRes['http_status'] ?? 200,
        ]);

        return [
            'reply_text' => $text,
            'buttons' => $buttons,
            'list_sections' => $listSections,
            'list_button_label' => $listButtonLabel,
            'intent' => $intent,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'notifications' => $notifications,
            'session' => $session?->fresh(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function logMessage(array $data): void
    {
        try {
            WaMessageLog::create($data);
        } catch (\Throwable $e) {
            // Jangan gagalkan transaksi utama jika logging gagal
        }
    }
}
