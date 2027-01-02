@php
    $user = auth()->user();
    $currentRole = $user->role ?? 'guest';

    // Definisi warna dan konfigurasi untuk setiap role
    $roleConfig = [
        'superadmin' => [
            'bgGradient' => 'from-slate-900 to-slate-800',
            'badgeText' => 'Operator',
            'badgeColor' => 'bg-red-500/20 text-red-300',
            'navItems' => [
                [
                    'href' => route('superadmin.dashboard'),
                    'label' => 'Dashboard',
                    'icon' => 'fas fa-chart-line',
                    'route' => 'superadmin.dashboard',
                ],
                [
                    'href' => route('superadmin.manajemen-user'),
                    'label' => 'Kelola Pengguna',
                    'icon' => 'fas fa-users',
                    'route' => 'superadmin.manajemen-user',
                ],
                [
                    'href' => route('superadmin.unit_kerja.index'),
                    'label' => 'Kelola Unit Kerja',
                    'icon' => 'fas fa-building',
                    'route' => 'superadmin.unit_kerja.index',
                ],
                [
                    'href' => route('superadmin.kelola-data'),
                    'label' => 'Kelola & Backup Data',
                    'icon' => 'fas fa-database',
                    'route' => 'superadmin.kelola-data*',
                ],
                [
                    'href' => route('superadmin.log-aktivitas'),
                    'label' => 'Log Aktivitas',
                    'icon' => 'fas fa-history',
                    'route' => 'superadmin.log-aktivitas*',
                ],
            ],
        ],
        'pegawai' => [
            'bgGradient' => 'from-blue-900 to-blue-800',
            'badgeText' => 'Pegawai',
            'badgeColor' => 'bg-blue-500/20 text-blue-300',
            'navItems' => [
                [
                    'href' => route('pegawai.dashboard'),
                    'label' => 'Dashboard',
                    'icon' => 'fas fa-home',
                    'route' => 'pegawai.dashboard',
                ],
                [
                    'section' => 'Aset Tetap',
                ],
                [
                    'href' => route('pegawai.ajuan-mutasi.index'),
                    'label' => 'Ajuan Mutasi',
                    'icon' => 'fas fa-map-marker-alt',
                    'route' => 'pegawai.ajuan-mutasi.index',
                ],
                [
                    'href' => route('pegawai.peminjaman-barang'),
                    'label' => 'Peminjaman Barang',
                    'icon' => 'fas fa-box',
                    'route' => 'pegawai.peminjaman-barang',
                ],
                [
                    'href' => route('pegawai.peminjaman-kendaraan'),
                    'label' => 'Peminjaman Kendaraan',
                    'icon' => 'fas fa-car',
                    'route' => 'pegawai.peminjaman-kendaraan',
                ],
                [
                    'href' => route('pegawai.pengembalian-barang'),
                    'label' => 'Pengembalian Barang',
                    'icon' => 'fas fa-undo',
                    'route' => 'pegawai.pengembalian-barang',
                ],
                [
                    'href' => route('pegawai.pengembalian-kendaraan'),
                    'label' => 'Pengembalian Kendaraan',
                    'icon' => 'fas fa-undo',
                    'route' => 'pegawai.pengembalian-kendaraan',
                ],
                [
                    'section' => 'Persediaan',
                ],
                [
                    'href' => route('pegawai.permintaan-persediaan'),
                    'label' => 'Permintaan Persediaan',
                    'icon' => 'fas fa-boxes',
                    'route' => 'pegawai.permintaan-persediaan',
                ],
                [
                    'section' => 'Barang Lainnya',
                ],
                [
                    'href' => \Illuminate\Support\Facades\Route::has('pegawai.peminjaman-barang-lainnya') ? route('pegawai.peminjaman-barang-lainnya') : url('/pegawai/peminjaman-barang-lainnya'),
                    'label' => 'Peminjaman Barang Lainnya',
                    'icon' => 'fas fa-plug',
                    'route' => 'pegawai.peminjaman-barang-lainnya',
                ],
                [
                    'href' => \Illuminate\Support\Facades\Route::has('pegawai.pengembalian-barang-lainnya') ? route('pegawai.pengembalian-barang-lainnya') : url('/pegawai/pengembalian-barang-lainnya'),
                    'label' => 'Pengembalian Barang Lainnya',
                    'icon' => 'fas fa-undo',
                    'route' => 'pegawai.pengembalian-barang-lainnya',
                ],
                [
                    'section' => 'Pengaturan',
                ],
                [
                    'href' => route('pegawai.pengaturan-akun'),
                    'label' => 'Pengaturan Akun',
                    'icon' => 'fas fa-gear',
                    'route' => 'pegawai.pengaturan-akun',
                ],
            ],
        ],
        'adminasettetap' => [
            'bgGradient' => 'from-orange-900 to-orange-800',
            'badgeText' => 'Admin Aset Tetap',
            'badgeColor' => 'bg-orange-500/20 text-orange-300',
            'navItems' => [
                [
                    'href' => route('adminasettetap.dashboard'),
                    'label' => 'Dashboard',
                    'icon' => 'fas fa-tachometer-alt',
                    'route' => 'adminasettetap.dashboard',
                ],
                [
                    'href' => route('adminasettetap.data-aset-tetap'),
                    'label' => 'Data Aset Tetap',
                    'icon' => 'fas fa-database',
                    'route' => 'adminasettetap.data-aset-tetap',
                ],
                [
                    'href' => route('adminasettetap.transaksi-masuk'),
                    'label' => 'Transaksi Masuk',
                    'icon' => 'fas fa-boxes',
                    'route' => 'adminasettetap.transaksi-masuk',
                ],
                [
                    'href' => route('adminasettetap.transaksi-keluar'),
                    'label' => 'Transaksi Keluar',
                    'icon' => 'fas fa-boxes',
                    'route' => 'adminasettetap.transaksi-keluar',
                ],
                [
                    'href' => route('adminasettetap.mutasi-barang'),
                    'label' => 'Mutasi Barang',
                    'icon' => 'fas fa-map-marker-alt',
                    'route' => 'adminasettetap.mutasi-barang',
                ],

                [
                    'href' => route('adminasettetap.info-ajuan.index'),
                    'label' => 'Info Ajuan Mutasi',
                    'icon' => 'fas fa-map-marker-alt',
                    'route' => 'adminasettetap.info-ajuan.index',
                ],

                [
                    'label' => 'Manajemen Peminjaman',
                    'icon' => 'fas fa-exchange-alt',
                    'route' => 'NONE',
                    'children' => [
                        [
                            'href' => route('adminasettetap.peminjaman-barang'),
                            'label' => 'Peminjaman Barang',
                            'route' => 'adminasettetap.peminjaman-barang',
                        ],
                        [
                            'href' => route('adminasettetap.peminjaman-kendaraan'),
                            'label' => 'Peminjaman Kendaraan',
                            'route' => 'adminasettetap.peminjaman-kendaraan',
                        ],
                    ],
                ],
                [
                    'label' => 'Manajemen Pengembalian',
                    'icon' => 'fas fa-undo-alt',
                    'route' => 'NONE',
                    'children' => [
                        [
                            'href' => route('adminasettetap.pengembalian-barang'),
                            'label' => 'Pengembalian Barang',
                            'route' => 'adminasettetap.pengembalian-barang',
                        ],
                        [
                            'href' => route('adminasettetap.pengembalian-kendaraan'),
                            'label' => 'Pengembalian Kendaraan',
                            'route' => 'adminasettetap.pengembalian-kendaraan',
                        ],
                    ],
                ],
                [
                    'label' => 'Laporan & Statistik',
                    'icon' => 'fas fa-chart-pie',
                    'route' => 'NONE',
                    'children' => [
                        [
                            'href' => route('adminasettetap.laporan'),
                            'label' => 'Ringkasan & Analitik',
                            'route' => 'adminasettetap.laporan',
                        ],
                        [
                            'href' => route('adminasettetap.laporan-data-aset-tetap'),
                            'label' => 'Laporan Data Aset Tetap',
                            'route' => 'adminasettetap.laporan-data-aset-tetap',
                        ],
                        [
                            'href' => route('adminasettetap.data-bmn-keseluruhan'),
                            'label' => 'Unduh Data BMN Keseluruhan',
                            'route' => 'adminasettetap.data-bmn-keseluruhan',
                        ],
                        [
                            'href' => route('adminasettetap.laporan-transaksi-masuk'),
                            'label' => 'Laporan Transaksi Masuk',
                            'route' => 'adminasettetap.laporan-transaksi-masuk',
                        ],
                        [
                            'href' => route('adminasettetap.laporan-transaksi-keluar'),
                            'label' => 'Laporan Transaksi Keluar',
                            'route' => 'adminasettetap.laporan-transaksi-keluar',
                        ],
                    ],
                ],
                [
                    'href' => route('adminasettetap.pengaturan-akun'),
                    'label' => 'Pengaturan Akun',
                    'icon' => 'fas fa-gear',
                    'route' => 'adminasettetap.pengaturan-akun',
                ],
            ],
        ],
        'adminpersediaan' => [
            'bgGradient' => 'from-green-900 to-green-800',
            'badgeText' => 'Admin Persediaan',
            'badgeColor' => 'bg-green-500/20 text-green-300',
            'navItems' => [
                [
                    'href' => route('adminpersediaan.dashboard'),
                    'label' => 'Dashboard',
                    'icon' => 'fas fa-tachometer-alt',
                    'route' => 'adminpersediaan.dashboard',
                ],
                [
                    'section' => 'Persediaan',
                ],
                [
                    'href' => route('adminpersediaan.data-persediaan'),
                    'label' => 'Data Persediaan',
                    'icon' => 'fas fa-database',
                    'route' => 'adminpersediaan.data-persediaan',
                ],
                ...(config('features.show_stok_opname') ? [[
                    'href' => route('adminpersediaan.opname.index'),
                    'label' => 'Stok Opname Bulanan',
                    'icon' => 'fas fa-clipboard-check',
                    'route' => 'adminpersediaan.opname.*',
                ]] : []),
                [
                    'href' => route('adminpersediaan.transaksi-masuk'),
                    'label' => 'Transaksi Masuk',
                    'icon' => 'fas fa-boxes',
                    'route' => 'adminpersediaan.transaksi-masuk',
                ],
                [
                    'href' => route('adminpersediaan.transaksi-keluar'),
                    'label' => 'Transaksi Keluar',
                    'icon' => 'fas fa-boxes',
                    'route' => 'adminpersediaan.transaksi-keluar',
                ],

                [
                    'label' => 'Manajemen Permintaan',
                    'icon' => 'fas fa-exchange-alt',
                    'route' => 'NONE',
                    'children' => [
                        [
                            'href' => route('adminpersediaan.permintaan-persediaan'),
                            'label' => 'Permintaan Persediaan',
                            'route' => 'adminpersediaan.permintaan-persediaan',
                        ],
                    ],
                ],
                [
                    'label' => 'Laporan & Statistik',
                    'icon' => 'fas fa-chart-bar',
                    'route' => 'NONE',
                    'children' => [
                        [
                            'href' => route('adminpersediaan.laporan-data-persediaan'),
                            'label' => 'Laporan Data Persediaan',
                            'route' => 'adminpersediaan.laporan-data-persediaan',
                        ],
                        [
                            'href' => route('adminpersediaan.laporan-transaksi-masuk'),
                            'label' => 'Laporan Transaksi Masuk',
                            'route' => 'adminpersediaan.laporan-transaksi-masuk',
                        ],
                        [
                            'href' => route('adminpersediaan.laporan-transaksi-keluar'),
                            'label' => 'Laporan Transaksi Keluar',
                            'route' => 'adminpersediaan.laporan-transaksi-keluar',
                        ],
                        [
                            'href' => route('adminpersediaan.laporan-permintaan-persediaan'),
                            'label' => 'Laporan Permintaan Persediaan',
                            'route' => 'adminpersediaan.laporan-permintaan-persediaan',
                        ],
                    ],
                ],
                [
                    'section' => 'Barang Lainnya',
                ],
                [
                    'href' => \Illuminate\Support\Facades\Route::has('adminpersediaan.barang-lainnya') ? route('adminpersediaan.barang-lainnya') : url('/adminpersediaan/barang-lainnya'),
                    'label' => 'Barang Lainnya',
                    'icon' => 'fas fa-plug',
                    'route' => 'adminpersediaan.barang-lainnya',
                ],
                [
                    'href' => \Illuminate\Support\Facades\Route::has('adminpersediaan.pengembalian-barang-lainnya') ? route('adminpersediaan.pengembalian-barang-lainnya') : url('/adminpersediaan/pengembalian-barang-lainnya'),
                    'label' => 'Pengembalian Barang Lainnya',
                    'icon' => 'fas fa-undo',
                    'route' => 'adminpersediaan.pengembalian-barang-lainnya',
                ],
                [
                    'section' => 'Pengaturan',
                ],
                [
                    'href' => route('adminpersediaan.pengaturan-akun'),
                    'label' => 'Pengaturan Akun',
                    'icon' => 'fas fa-gear',
                    'route' => 'adminpersediaan.pengaturan-akun',
                ],
            ],
        ],

        //ADMIN SARPRAS
        'adminsarpras' => [
            'bgGradient' => 'from-cyan-900 to-cyan-800',
            'badgeText' => 'Admin Sarpras',
            'badgeColor' => 'bg-cyan-500/20 text-cyan-300',
            'navItems' => [
                [
                    'href' => route('adminsarpras.dashboard'),
                    'label' => 'Dashboard',
                    'icon' => 'fas fa-tachometer-alt',
                    'route' => 'adminsarpras.dashboard',
                ],
                [
                    'href' => route('adminsarpras.data-gedung'),
                    'label' => 'Data Gedung',
                    'icon' => 'fas fa-building',
                    'route' => 'adminsarpras.data-gedung',
                ],
                [
                    'href' => route('adminsarpras.daftar-peminjaman'),
                    'label' => 'Peminjaman & Surat Sewa',
                    'icon' => 'fas fa-file-signature',
                    'route' => 'adminsarpras.daftar-peminjaman',
                ],
                [
                    'href' => route('adminsarpras.data-kerusakan'),
                    'label' => 'Data Kerusakan',
                    'icon' => 'fas fa-wrench',
                    'route' => 'adminsarpras.data-kerusakan',
                ],
                [
                    'href' => route('adminsarpras.laporan-kerusakan'),
                    'label' => 'Laporan Kerusakan',
                    'icon' => 'fas fa-file-alt',
                    'route' => 'adminsarpras.laporan-kerusakan',
                ],
                [
                    'href' => route('adminsarpras.laporan-peminjaman-gedung'),
                    'label' => 'Laporan Peminjaman Gedung',
                    'icon' => 'fas fa-file-invoice-dollar',
                    'route' => 'adminsarpras.laporan-peminjaman-gedung',
                ],


                [
                    'href' => route('adminsarpras.pengaturan-akun'),
                    'label' => 'Pengaturan Akun',
                    'icon' => 'fas fa-gear',
                    'route' => 'adminsarpras.pengaturan-akun',
                ],
            ],
        ],
        'kasubag' => [
            'bgGradient' => 'from-indigo-900 to-indigo-800',
            'badgeText' => 'Kasubag Umum',
            'badgeColor' => 'bg-indigo-500/20 text-indigo-300',
            'navItems' => [
                [
                    'href' => route('kasubag.dashboard'),
                    'label' => 'Dashboard',
                    'icon' => 'fas fa-tachometer-alt',
                    'route' => 'kasubag.dashboard',
                ],

                // ✅ DROPDOWN MENU - MANAJEMEN PERSETUJUAN
                [
                    'label' => 'Manajemen Persetujuan',
                    'icon' => 'fas fa-check-square',
                    'route' => 'NONE',
                    'children' => [
                        [
                            'href' => route('kasubag.persetujuan-peminjaman-barang'),
                            'label' => 'Peminjaman Barang',
                            'route' => 'kasubag.persetujuan-peminjaman-barang',
                        ],
                        [
                            'href' => route('kasubag.persetujuan-peminjaman-kendaraan'),
                            'label' => 'Peminjaman Kendaraan',
                            'route' => 'kasubag.persetujuan-peminjaman-kendaraan',
                        ],
                    ],
                ],
                // ✅ DROPDOWN MENU - MONITORING
                [
                    'label' => 'Monitoring',
                    'icon' => 'fas fa-chart-line',
                    'route' => 'NONE',
                    'children' => [
                        [
                            'href' => route('kasubag.monitoring-persediaan'),
                            'label' => 'Permintaan Persediaan',
                            'route' => 'kasubag.monitoring-persediaan*',
                        ],
                        [
                            'href' => route('kasubag.monitoring-aset-tetap'),
                            'label' => 'Barang / Aset Tetap',
                            'route' => 'kasubag.monitoring-aset-tetap*',
                        ],
                        [
                            'href' => route('kasubag.monitoring-kendaraan'),
                            'label' => 'Kendaraan',
                            'route' => 'kasubag.monitoring-kendaraan*',
                        ],
                        [
                            'href' => route('kasubag.monitoring-peminjaman-gedung'),
                            'label' => 'Peminjaman Gedung',
                            'route' => 'kasubag.monitoring-peminjaman-gedung*',
                        ],
                    ],
                ],
                [
                    'href' => route('kasubag.laporan-transaksi-keluar'),
                    'label' => 'Laporan Transaksi Keluar',
                    'icon' => 'fas fa-file-invoice',
                    'route' => 'kasubag.laporan-transaksi-keluar*',
                ],
                [
                    'href' => route('kasubag.laporan-peminjaman-gedung'),
                    'label' => 'Laporan Peminjaman Gedung',
                    'icon' => 'fas fa-file-invoice-dollar',
                    'route' => 'kasubag.laporan-peminjaman-gedung*',
                ],

                [
                    'href' => route('kasubag.pengaturan-akun'),
                    'label' => 'Pengaturan Akun',
                    'icon' => 'fas fa-gear',
                    'route' => 'kasubag.pengaturan-akun',
                ],
            ],
        ],
        'kepalabpmp' => [
            'bgGradient' => 'from-purple-900 to-purple-800',
            'badgeText' => 'Kepala BPMP',
            'badgeColor' => 'bg-purple-500/20 text-purple-300',
            'navItems' => [
                [
                    'href' => route('kepalabpmp.dashboard'),
                    'label' => 'Dashboard',
                    'icon' => 'fas fa-tachometer-alt',
                    'route' => 'kepalabpmp.dashboard',
                ],
                [
                    'href' => route('kepalabpmp.laporan'),
                    'label' => 'Laporan BMN',
                    'icon' => 'fas fa-chart-bar',
                    'route' => 'kepalabpmp.laporan',
                ],
                [
                    'href' => route('kepalabpmp.laporan-peminjaman-gedung'),
                    'label' => 'Laporan Peminjaman Gedung',
                    'icon' => 'fas fa-building',
                    'route' => 'kepalabpmp.laporan-peminjaman-gedung*',
                ],
                [
                    'label' => 'Download Laporan',
                    'icon' => 'fas fa-download',
                    'route' => 'NONE',
                    'children' => [
                        [
                            'href' => route('kepalabpmp.laporan.download-persediaan'),
                            'label' => 'Laporan Persediaan',
                            'route' => 'kepalabpmp.laporan.download-persediaan',
                        ],
                        [
                            'href' => route('kepalabpmp.laporan.download-aset-tetap'),
                            'label' => 'Laporan Aset Tetap',
                            'route' => 'kepalabpmp.laporan.download-aset-tetap',
                        ],
                        [
                            'href' => route('kepalabpmp.laporan.download-sarpras'),
                            'label' => 'Laporan Sarpras',
                            'route' => 'kepalabpmp.laporan.download-sarpras',
                        ],
                        [
                            'href' => route('kepalabpmp.laporan.download-lengkap'),
                            'label' => 'Laporan Lengkap',
                            'route' => 'kepalabpmp.laporan.download-lengkap',
                        ],
                    ],
                ],
                [
                    'href' => route('kepalabpmp.pengaturan-akun'),
                    'label' => 'Pengaturan Akun',
                    'icon' => 'fas fa-gear',
                    'route' => 'kepalabpmp.pengaturan-akun',
                ],
            ],
        ],
    ];

    // Dapatkan konfigurasi dari role saat ini
    $config = $roleConfig[$currentRole] ?? $roleConfig['pegawai'];
@endphp

<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
    rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

<script src="https://cdn.tailwindcss.com/3.4.17"></script>
<script src="https://cdn.jsdelivr.net/npm/lucide@0.263.0/dist/umd/lucide.min.js"></script>
<script src="/_sdk/element_sdk.js"></script>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
    rel="stylesheet">

<script>
    tailwind.config = {
        theme: {
            extend: {
                fontFamily: {
                    jakarta: ['Plus Jakarta Sans', 'sans-serif']
                }
            }
        }
    }
</script>

<style>
    :root {
        --sidebar-width: 256px;
        --primary-color: #2563eb;
        --primary-light: #dbeafe;
        --primary-dark: #1e40af;
        --border-color: #e5e7eb;
        --text-muted: #6b7280;
        --text-dark: #111827;
        --bg-light: #f9fafb;
    }

    .sidebar-wrapper {
        width: var(--sidebar-width);
        background: #ffffff;
        border-right: 1px solid var(--border-color);
        display: flex;
        flex-direction: column;
        position: fixed;
        left: 0;
        top: 0;
        bottom: 0;
        z-index: 100;
        overflow-y: auto;
        /* font-family: 'Plus Jakarta Sans', sans-serif; */
        font-family: 'Inter', sans-serif;
        font-size: 14px;
        font-weight: 500;
    }

    .main {
        margin-left: var(--sidebar-width);
        min-height: 100vh;
    }

    /* ── HEADER ── */
    .sidebar-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 20px 16px;
        border-bottom: 1px solid var(--border-color);
    }

    .sidebar-mobile-close {
        display: none;
        width: 34px;
        height: 34px;
        align-items: center;
        justify-content: center;
        border: 1px solid var(--border-color);
        background: #f8fafc;
        color: #475569;
        border-radius: 8px;
        font-size: 20px;
        line-height: 1;
        cursor: pointer;
        flex-shrink: 0;
    }

    .sidebar-mobile-close:hover {
        background: #f1f5f9;
        color: #0f172a;
    }

    .sidebar-logo {
        width: 40px;
        height: 40px;
        background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 20px;
        flex-shrink: 0;
    }

    .sidebar-brand {
        display: flex;
        flex-direction: column;
        gap: 0;
    }

    .sidebar-brand-name {
        color: var(--text-dark);
        font-weight: 700;
        font-size: 15px;
        line-height: 1.2;
    }

    .sidebar-brand-sub {
        color: var(--text-muted);
        font-size: 11px;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }

    /* ── ROLE BADGE SECTION ── */
    .sidebar-role-section {
        padding: 12px 16px;
        border-bottom: 1px solid var(--border-color);
    }

    .sidebar-role-label {
        font-size: 10px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: var(--text-muted);
        margin-bottom: 8px;
        display: block;
    }

    .sidebar-role-badge {
        display: inline-block;
        background: #dbeafe;
        color: var(--primary-dark);
        padding: 8px 12px;
        border-radius: 6px;
        font-size: 13px;
        font-weight: 600;
        border: 1px solid #bfdbfe;
        width: 100%;
        text-align: center;
    }

    /* ── NAVIGATION ── */
    .sidebar-nav {
        flex: 1;
        padding: 8px 8px;
        overflow-y: auto;
    }

    .nav-group {
        display: flex;
        flex-direction: column;
        gap: 0;
    }

    /* Section Title */
    .sidebar-section-title {
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.7px;
        color: #94a3b8;
        padding: 14px 12px 4px 12px;
        margin-top: 6px;
        border-top: 1px solid #f1f5f9;
    }

    .sidebar-section-title:first-child {
        border-top: none;
        margin-top: 0;
        padding-top: 4px;
    }

    /* Menu Item */
    .nav-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 12px;
        margin: 2px 0;
        border-radius: 6px;
        color: var(--text-muted);
        text-decoration: none;
        font-size: 13px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s ease;
        border-left: 3px solid transparent;
    }

    .nav-item:hover {
        background: var(--bg-light);
        color: var(--text-dark);
    }

    .nav-item.active {
        background: var(--primary-light);
        color: var(--primary-dark);
        border-left-color: var(--primary-color);
        font-weight: 600;
    }

    .nav-icon {
        width: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        flex-shrink: 0;
    }

    /* Toggle Button */
    .nav-item-toggle {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
        cursor: pointer;
        border: none;
        background: none;
        padding: 10px 12px;
        margin: 2px 0;
        border-radius: 6px;
        color: var(--text-muted);
        font-size: 13px;
        font-weight: 500;
        transition: all 0.2s ease;
        border-left: 3px solid transparent;
        font-family: 'Plus Jakarta Sans', sans-serif;
    }

    .nav-item-toggle:hover {
        background: var(--bg-light);
        color: var(--text-dark);
    }

    .nav-item-toggle.active {
        background: var(--primary-light);
        color: var(--primary-dark);
        border-left-color: var(--primary-color);
        font-weight: 600;
    }

    .nav-arrow {
        font-size: 12px;
        transition: transform 0.3s ease;
        margin-left: auto;
        width: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .nav-item-toggle.active .nav-arrow {
        transform: rotate(180deg);
    }

    /* Submenu */
    .nav-submenu {
        max-height: 0;
        overflow: hidden;
        transition: max-height 0.3s ease;
        opacity: 0;
    }

    .nav-submenu.expanded {
        max-height: 500px;
        opacity: 1;
    }

    .nav-subitem {
        display: block;
        padding: 8px 12px 8px 40px;
        margin: 0;
        border-radius: 6px;
        color: var(--text-muted);
        text-decoration: none;
        font-size: 12px;
        font-weight: 500;
        transition: all 0.2s ease;
        border-left: 2px solid transparent;
    }

    .nav-subitem:hover {
        background: var(--bg-light);
        color: var(--text-dark);
    }

    .nav-subitem.active {
        background: var(--primary-light);
        color: var(--primary-dark);
        border-left-color: var(--primary-color);
        font-weight: 600;
    }

    /* ── FOOTER ── */
    .sidebar-footer {
        padding: 12px 8px;
        border-top: 1px solid var(--border-color);
        background: var(--bg-light);
    }

    .sidebar-user {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 12px;
        margin-bottom: 8px;
        background: white;
        border-radius: 6px;
        border: 1px solid var(--border-color);
    }

    .user-avatar {
        width: 36px;
        height: 36px;
        background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 600;
        font-size: 14px;
        flex-shrink: 0;
    }

    .user-info {
        flex: 1;
        min-width: 0;
    }

    .user-name {
        color: var(--text-dark);
        font-weight: 600;
        font-size: 13px;
        line-height: 1.2;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .user-role {
        color: var(--text-muted);
        font-size: 11px;
        line-height: 1.2;
    }

    /* Logout Button */
    .logout-btn {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 10px 12px;
        border: 1px solid #fecaca;
        background: #fef2f2;
        border-radius: 6px;
        color: #dc2626;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
        font-family: 'Plus Jakarta Sans', sans-serif;
    }

    .logout-btn:hover {
        background: #fee2e2;
        border-color: #fca5a5;
    }

    /* Scrollbar */
    .sidebar-nav::-webkit-scrollbar {
        width: 4px;
    }

    .sidebar-nav::-webkit-scrollbar-track {
        background: transparent;
    }

    .sidebar-nav::-webkit-scrollbar-thumb {
        background: #d1d5db;
        border-radius: 2px;
    }

    .sidebar-nav::-webkit-scrollbar-thumb:hover {
        background: #9ca3af;
    }

    /* ── MOBILE HAMBURGER ── */
    .mobile-topbar {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        z-index: 90;
        background: #ffffff;
        border-bottom: 1px solid var(--border-color);
        padding: 10px 16px;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .hamburger-btn {
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: none;
        border: 1px solid var(--border-color);
        border-radius: 8px;
        cursor: pointer;
        color: var(--text-dark);
        font-size: 18px;
        transition: all 0.2s;
    }

    .hamburger-btn:hover {
        background: var(--bg-light);
    }

    .sidebar-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.45);
        z-index: 99;
        opacity: 0;
        transition: opacity 0.3s;
    }

    .sidebar-overlay.active {
        display: block;
        opacity: 1;
    }

    @media (max-width: 1024px) {
        .mobile-topbar {
            display: flex !important;
            height: 58px;
            z-index: 1000;
            padding: 8px 14px;
        }

        .sidebar-wrapper {
            transform: translateX(-100%);
            transition: transform 0.28s ease;
            z-index: 1100;
            width: 264px;
            max-width: 84vw;
            box-shadow: 4px 0 24px rgba(15, 23, 42, 0.18);
        }

        .sidebar-wrapper.mobile-open {
            transform: translateX(0);
        }

        .sidebar-overlay {
            z-index: 1050;
        }

        .sidebar-mobile-close {
            display: inline-flex !important;
        }

        .main, body .main, main.main {
            margin-left: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
            padding-top: 58px !important;
            box-sizing: border-box !important;
        }
    }
</style>

<!-- Mobile Top Bar -->
<div class="mobile-topbar" id="mobileTopbar">
    <button id="mobileMenuBtn" class="hamburger-btn" type="button" aria-label="Buka menu navigasi" aria-expanded="false" onclick="toggleMobileSidebar()">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="3" y1="6" x2="21" y2="6"></line>
            <line x1="3" y1="12" x2="21" y2="12"></line>
            <line x1="3" y1="18" x2="21" y2="18"></line>
        </svg>
    </button>
    <div style="display:flex;align-items:center;gap:8px;min-width:0;">
        <div style="width:28px;height:28px;border-radius:6px;background:linear-gradient(135deg,#2563eb,#1d4ed8);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path>
                <path d="m3.3 7 8.7 5 8.7-5"></path>
                <path d="M12 22V12"></path>
            </svg>
        </div>
        <span style="font-weight:700;font-size:14px;color:#111827;white-space:nowrap;">SIPANDU</span>
    </div>
    <span style="max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:11px;font-weight:700;color:#1d4ed8;background:#eff6ff;border:1px solid #bfdbfe;padding:4px 8px;border-radius:999px;flex-shrink:0;">
        {{ $config['badgeText'] }}
    </span>
</div>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleMobileSidebar(false)"></div>

<aside class="sidebar-wrapper" id="sidebarWrapper">
    <!-- Header -->
    <div class="sidebar-header">
        <div class="flex items-center gap-3" style="display:flex;align-items:center;gap:12px;min-width:0;">
            <div
                class="w-9 h-9 rounded-lg bg-gradient-to-br from-blue-600 to-indigo-600 flex items-center justify-center" style="flex-shrink:0;">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    data-lucide="boxes" class="lucide lucide-boxes w-5 h-5 text-white">
                    <path
                        d="M2.97 12.92A2 2 0 0 0 2 14.63v3.24a2 2 0 0 0 .97 1.71l3 1.8a2 2 0 0 0 2.06 0L12 19v-5.5l-5-3-4.03 2.42Z">
                    </path>
                    <path d="m7 16.5-4.74-2.85"></path>
                    <path d="m7 16.5 5-3"></path>
                    <path d="M7 16.5v5.17"></path>
                    <path
                        d="M12 13.5V19l3.97 2.38a2 2 0 0 0 2.06 0l3-1.8a2 2 0 0 0 .97-1.71v-3.24a2 2 0 0 0-.97-1.71L17 10.5l-5 3Z">
                    </path>
                    <path d="m17 16.5-5-3"></path>
                    <path d="m17 16.5 4.74-2.85"></path>
                    <path d="M17 16.5v5.17"></path>
                    <path
                        d="M7.97 4.42A2 2 0 0 0 7 6.13v4.37l5 3 5-3V6.13a2 2 0 0 0-.97-1.71l-3-1.8a2 2 0 0 0-2.06 0l-3 1.8Z">
                    </path>
                    <path d="M12 8 7.26 5.15"></path>
                    <path d="m12 8 4.74-2.85"></path>
                    <path d="M12 13.5V8"></path>
                </svg>
            </div>
            <div>
                <h1 id="sidebar-title" class="text-slate-800 font-bold text-sm leading-tight">SIPANDU</h1>
                <p class="text-slate-500 text-[10px] tracking-wider">BPMP Provinsi Gorontalo</p>
            </div>
        </div>
        <button type="button" class="sidebar-mobile-close" aria-label="Tutup menu navigasi" onclick="toggleMobileSidebar(false)">&times;</button>
    </div>

    <!-- Role Badge -->
    <div class="sidebar-role-section">
        <label class="sidebar-role-label">Peran Aktif</label>
        <div class="sidebar-role-badge">{{ $config['badgeText'] }}</div>
    </div>

    <!-- Navigation -->
    <nav class="sidebar-nav">
        <div class="nav-group">
            @foreach ($config['navItems'] as $item)
                @if (isset($item['section']))
                    <div class="sidebar-section-title">
                        {{ $item['section'] }}
                    </div>
                @elseif (isset($item['children']))
                    @php
                        $isParentActive = collect($item['children'])->contains(function ($child) {
                            return request()->routeIs($child['route'] ?? '');
                        });
                    @endphp
                    <div class="nav-item-parent">
                        <button class="nav-item-toggle {{ $isParentActive ? 'active' : '' }}"
                            onclick="this.nextElementSibling.classList.toggle('expanded'); this.classList.toggle('active');">
                            <span class="flex items-center gap-2.5"
                                style="display: flex; align-items: center; gap: 10px;">
                                <i class="{{ $item['icon'] }} nav-icon"></i>
                                <span>{{ $item['label'] }}</span>
                            </span>
                            <i class="fas fa-chevron-down nav-arrow"></i>
                        </button>
                        <div class="nav-submenu {{ $isParentActive ? 'expanded' : '' }}">
                            @foreach ($item['children'] as $child)
                                <a href="{{ $child['href'] }}"
                                    class="nav-subitem {{ request()->routeIs($child['route'] ?? '') ? 'active' : '' }}">
                                    {{ $child['label'] }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @else
                    @php
                        $isActive = isset($item['active'])
                            ? (bool)$item['active']
                            : (isset($item['route']) && request()->routeIs($item['route']));
                    @endphp
                    <a href="{{ $item['href'] }}"
                        class="nav-item {{ $isActive ? 'active' : '' }}">
                        <i class="{{ $item['icon'] }} nav-icon"></i>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endif
            @endforeach
        </div>
    </nav>

    <!-- Footer -->
    <!-- GANTI footer di sidebar Anda dengan ini -->
    <div class="sidebar-footer">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    data-lucide="user" class="lucide lucide-user w-4 h-4 text-blue-600">
                    <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
            </div>
            <div>
                <p class="text-slate-800 text-xs font-semibold">{{ $user->name ?? 'Administrator' }}</p>
                <p class="text-slate-500 text-[10px]">{{ $config['badgeText'] }}</p>
            </div>
        </div>
        <form method="POST" action="{{ route('logout', [], false) }}" class="mt-4">
            @csrf
            <button type="submit"
                class="w-full flex items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100 logout-btn">
                <i data-lucide="log-out" class="w-4 h-4"></i>
                Keluar
            </button>
        </form>
    </div>
</aside>

@include('partials.mobile-responsive')

<script>
    function toggleMobileSidebar(forceOpen) {
        const sidebar = document.getElementById('sidebarWrapper');
        const overlay = document.getElementById('sidebarOverlay');
        const menuBtn = document.getElementById('mobileMenuBtn');
        if (!sidebar || !overlay) return;

        const isOpen = typeof forceOpen === 'boolean'
            ? forceOpen
            : !sidebar.classList.contains('mobile-open');

        sidebar.classList.toggle('mobile-open', isOpen);
        overlay.classList.toggle('active', isOpen);
        if (document.body) {
            document.body.classList.toggle('sipandu-drawer-open', isOpen);
        }
        if (menuBtn) {
            menuBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        }
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            toggleMobileSidebar(false);
        }
    });

    document.addEventListener('click', function (e) {
        if (window.innerWidth > 1024) return;
        const link = e.target.closest('#sidebarWrapper a.nav-item, #sidebarWrapper a.nav-subitem');
        if (link) {
            toggleMobileSidebar(false);
        }
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth > 1024) {
            toggleMobileSidebar(false);
        }
    });

    // ──────────────────────────────────────────────────────────────────────
    // SIPANDU: Proteksi Anti-Klik-Ganda / Jaringan Lambat & Auto-Sync Status
    // ──────────────────────────────────────────────────────────────────────
    (function () {
        if (window.__SIPANDU_SYNC_GUARD_INIT__) return;
        window.__SIPANDU_SYNC_GUARD_INIT__ = true;

        function generateToken() {
            if (window.crypto && typeof window.crypto.randomUUID === 'function') {
                return window.crypto.randomUUID();
            }
            return 'tok-' + Date.now() + '-' + Math.random().toString(36).slice(2, 12);
        }

        function isExcludedForm(form) {
            const method = (form.getAttribute('method') || 'GET').toUpperCase();
            if (method === 'GET') return true;
            if ((form.getAttribute('target') || '').toLowerCase() === '_blank') return true;
            const action = (form.getAttribute('action') || '').toLowerCase();
            return action.includes('/logout') || action.includes('/login');
        }

        function attachSubmissionToken(form) {
            if (isExcludedForm(form)) return;
            let input = form.querySelector('input[name="_submission_token"]');
            if (!input) {
                input = document.createElement('input');
                input.type = 'hidden';
                input.name = '_submission_token';
                form.appendChild(input);
            }
            if (!input.value) {
                input.value = generateToken();
            }
        }

        function scanForms() {
            document.querySelectorAll('form').forEach(attachSubmissionToken);
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', scanForms);
        } else {
            scanForms();
        }

        // Tangani form yang muncul dinamis di dalam modal
        if (typeof MutationObserver !== 'undefined') {
            const obs = new MutationObserver(() => scanForms());
            obs.observe(document.documentElement, { childList: true, subtree: true });
        }

        // Kunci tombol submit agar klik berulang / jaringan lambat tidak mengirim data 2x
        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (!(form instanceof HTMLFormElement) || isExcludedForm(form)) return;
            if (e.defaultPrevented) return;

            attachSubmissionToken(form);

            if (form.dataset.sipanduSubmitting === '1') {
                e.preventDefault();
                return;
            }
            form.dataset.sipanduSubmitting = '1';

            const submitter = e.submitter;
            // Jika tombol submit punya atribut name/value (misal name="action" value="setuju"),
            // simpan nilainya pada hidden input sebelum tombol di-disable agar tetap terkirim ke server.
            if (submitter && submitter.name && !form.querySelector('input[data-sipandu-submitter="1"]')) {
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = submitter.name;
                hidden.value = submitter.value || '';
                hidden.setAttribute('data-sipandu-submitter', '1');
                form.appendChild(hidden);
            }

            const buttons = form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]');
            buttons.forEach((btn) => {
                btn.dataset.origHtml = btn.tagName === 'INPUT' ? btn.value : btn.innerHTML;
                btn.disabled = true;
                btn.style.opacity = '0.7';
                btn.style.cursor = 'wait';
                if (submitter && btn === submitter) {
                    if (btn.tagName === 'INPUT') {
                        btn.value = 'Memproses...';
                    } else {
                        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';
                    }
                }
            });
        }, false);

        // Proteksi AJAX fetch() mutating (misal tombol Setujui/Teruskan/Tolak berbasis fetch)
        if (typeof window.fetch === 'function') {
            const origFetch = window.fetch.bind(window);
            const inflightRequests = new Map();

            window.fetch = function (resource, init) {
                const urlStr = typeof resource === 'string' ? resource : (resource && resource.url ? resource.url : '');
                const method = ((init && init.method) || (resource && resource.method) || 'GET').toUpperCase();
                const isMutating = ['POST', 'PUT', 'PATCH', 'DELETE'].includes(method);
                const isSameOrigin = urlStr.startsWith('/') || urlStr.startsWith(window.location.origin);

                if (!isMutating || !isSameOrigin || urlStr.includes('/logout') || urlStr.includes('/api/sync/')) {
                    return origFetch(resource, init);
                }

                const key = method + '|' + urlStr;
                if (inflightRequests.has(key)) {
                    return inflightRequests.get(key);
                }

                const nextInit = Object.assign({}, init || {});
                const headers = new Headers(nextInit.headers || {});
                if (!headers.has('X-Idempotency-Key')) {
                    headers.set('X-Idempotency-Key', generateToken());
                }
                nextInit.headers = headers;

                const promise = origFetch(resource, nextInit).finally(() => {
                    inflightRequests.delete(key);
                });
                inflightRequests.set(key, promise);
                return promise;
            };
        }

        // Anti-bfcache: reload bila pengguna menekan tombol Back browser agar status tidak usang
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                window.location.reload();
            }
        });

        // ── Live Auto-Sync Status (Pegawai, Admin & Kasubag) ──────────────
        const syncEndpoint = {!! json_encode(route('sync.status-signature', [], false), JSON_UNESCAPED_SLASHES) !!};
        const path = window.location.pathname || '';
        const shouldAutoSync = /^\/(pegawai|adminpersediaan|adminasettetap|adminsarpras|kasubag)\//.test(path)
            && !/\/(create|edit|pengaturan-akun)(\/|$)/.test(path);

        if (!shouldAutoSync) return;

        let baselineSignature = null;
        let syncBannerShown = false;
        let isChecking = false;

        function isUserBusy() {
            const active = document.activeElement;
            if (active && ['INPUT', 'TEXTAREA', 'SELECT'].includes(active.tagName)) {
                const type = (active.getAttribute('type') || '').toLowerCase();
                if (!['button', 'submit', 'reset'].includes(type)) {
                    return true;
                }
            }
            // Cek modal yang sedang terbuka
            const modals = document.querySelectorAll('.modal-overlay, .modal.show, [role="dialog"]');
            for (const m of modals) {
                const st = window.getComputedStyle(m);
                if (st.display !== 'none' && st.visibility !== 'hidden' && st.opacity !== '0') {
                    return true;
                }
            }
            // Cek jika ada form yang sedang dalam proses submit
            if (document.querySelector('form[data-sipandu-submitting="1"]')) {
                return true;
            }
            return false;
        }

        function showSyncToast(autoReload) {
            if (syncBannerShown) return;
            syncBannerShown = true;

            const box = document.createElement('div');
            box.id = 'sipandu-live-sync-banner';
            box.style.cssText = 'position:fixed;right:20px;bottom:20px;z-index:99999;background:#0F172A;color:#F8FAFC;padding:12px 16px;border-radius:12px;box-shadow:0 10px 30px rgba(15,23,42,.28);display:flex;align-items:center;gap:12px;font-size:13px;font-weight:600;border:1px solid rgba(148,163,184,.3);max-width:360px;';

            if (autoReload) {
                box.innerHTML = '<span style="width:9px;height:9px;border-radius:50%;background:#10B981;display:inline-block;flex-shrink:0;"></span><span>Status terbaru terdeteksi, memperbarui tampilan...</span>';
                document.body.appendChild(box);
                setTimeout(() => window.location.reload(), 450);
            } else {
                box.innerHTML = '<span style="width:9px;height:9px;border-radius:50%;background:#38BDF8;display:inline-block;flex-shrink:0;"></span><span>Status data baru saja diperbarui.</span><button type="button" style="background:#2563EB;color:#fff;border:none;border-radius:8px;padding:6px 10px;font-size:12px;font-weight:700;cursor:pointer;white-space:nowrap;">Muat Ulang</button>';
                box.querySelector('button').addEventListener('click', () => window.location.reload());
                document.body.appendChild(box);
            }
        }

        async function checkStatusSync() {
            if (isChecking || document.visibilityState !== 'visible' || navigator.onLine === false) return;
            isChecking = true;
            try {
                const res = await window.fetch(syncEndpoint, {
                    method: 'GET',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    cache: 'no-store',
                });
                if (!res.ok) return;
                const data = await res.json();
                if (!data || !data.signature) return;

                if (baselineSignature === null) {
                    baselineSignature = data.signature;
                } else if (data.signature !== baselineSignature) {
                    baselineSignature = data.signature;
                    showSyncToast(!isUserBusy());
                }
            } catch (_) {
                // Abaikan error sementara saat jaringan terputus; akan dicek ulang otomatis saat online
            } finally {
                isChecking = false;
            }
        }

        checkStatusSync();
        setInterval(checkStatusSync, 8000);
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') checkStatusSync();
        });
        window.addEventListener('online', checkStatusSync);
    })();
</script>

{{-- {{-- <div class="sidebar-footer"> --}}
{{-- <div class="sidebar-user">
      <div class="user-avatar">{{ strtoupper(substr($user->name ?? 'U', 0, 1)) }}</div>
<div class="user-info">
  <div class="user-name">{{ $user->name ?? 'User' }}</div>
  <div class="user-role">{{ $config['badgeText'] }}</div>
</div>
</div>
<form method="POST" action="{{ route('logout', [], false) }}" style="margin: 0;">
  @csrf
  <button type="submit" class="logout-btn">
    <i class="fas fa-sign-out-alt"></i>
    <span>Keluar</span>
  </button>
</form>
</div> --}}
{{-- </aside> --}}
