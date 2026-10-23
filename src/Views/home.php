<?php
require_once __DIR__ . '/../Services/KegiatanUrlService.php';

function formatTanggalIndoHome($tgl) {
    if (!$tgl || $tgl === '-') return '-';
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) {
        $hari_inggris = date('l', strtotime($tgl));
        $hari_indo = ['Monday'=>'Senin', 'Tuesday'=>'Selasa', 'Wednesday'=>'Rabu', 'Thursday'=>'Kamis', 'Friday'=>'Jumat', 'Saturday'=>'Sabtu', 'Sunday'=>'Minggu'];
        $hari = $hari_indo[$hari_inggris] ?? '';
        
        $bulan = ['01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'];
        $parts = explode('-', $tgl);
        return $hari . ', ' . $parts[2] . ' ' . $bulan[$parts[1]] . ' ' . $parts[0];
    }
    return htmlspecialchars($tgl);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f5f8ff">
    <title>Daftar Hadir Online</title>
    <link rel="stylesheet" href="/assets/css/public.css">
</head>
<body class="public-page">
    <nav class="public-nav" aria-label="Navigasi utama">
        <a class="brand" href="/" aria-label="E-Presensi beranda">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" focusable="false"><path d="M7 3v2m10-2v2M4.5 9h15M6 5h12a1.5 1.5 0 0 1 1.5 1.5v12A1.5 1.5 0 0 1 18 20H6a1.5 1.5 0 0 1-1.5-1.5v-12A1.5 1.5 0 0 1 6 5Zm3 8 2 2 4-4"/></svg>
            </span>
            <span>E-Presensi</span>
        </a>
        <a class="admin-link" href="/login">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 5 6v5c0 4.5 2.9 8.2 7 10 4.1-1.8 7-5.5 7-10V6l-7-3Zm0 5v4m0 4h.01"/></svg>
            Login Admin
        </a>
    </nav>

    <main class="public-main">
        <section class="public-intro" aria-labelledby="page-title">
            <p class="eyebrow">Sistem presensi digital</p>
            <h1 id="page-title">Pilih Kegiatan</h1>
            <p>Silakan pilih kegiatan yang sedang berlangsung untuk mengisi daftar hadir.</p>
        </section>

        <section class="activity-list" aria-label="Kegiatan aktif">
            <?php if (empty($kegiatanList)): ?>
                <div class="empty-state">
                    <span class="empty-mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24" focusable="false"><path d="M7 3v2m10-2v2M4.5 9h15M6 5h12a1.5 1.5 0 0 1 1.5 1.5v12A1.5 1.5 0 0 1 18 20H6a1.5 1.5 0 0 1-1.5-1.5v-12A1.5 1.5 0 0 1 6 5Zm3 8h6"/></svg>
                    </span>
                    <h2>Tidak ada kegiatan aktif</h2>
                    <p>Saat ini belum ada kegiatan yang dibuka untuk presensi.</p>
                </div>
            <?php else: ?>
                <?php foreach ($kegiatanList as $k): ?>
                    <a class="activity-card" href="<?= htmlspecialchars(KegiatanUrlService::attendancePath($k), ENT_QUOTES, 'UTF-8') ?>">
                        <span class="activity-content">
                            <span class="activity-title"><?= htmlspecialchars($k['nama_kegiatan']) ?></span>
                            <span class="activity-date">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3v2m10-2v2M4.5 9h15M6 5h12a1.5 1.5 0 0 1 1.5 1.5v12A1.5 1.5 0 0 1 18 20H6a1.5 1.5 0 0 1-1.5-1.5v-12A1.5 1.5 0 0 1 6 5Z"/></svg>
                                <span>
                                    <?= formatTanggalIndoHome($k['tanggal_pelaksanaan'] ?? '-') ?>
                                    <?php if (!empty($k['tanggal_selesai']) && $k['tanggal_selesai'] !== $k['tanggal_pelaksanaan']): ?>
                                        s.d. <?= formatTanggalIndoHome($k['tanggal_selesai']) ?>
                                    <?php endif; ?>
                                </span>
                            </span>
                        </span>
                        <span class="activity-arrow" aria-hidden="true">
                            <svg viewBox="0 0 24 24" focusable="false"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                        </span>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </main>

    <footer class="public-footer">
        &copy; <?= date('Y') ?> Sistem Daftar Hadir Digital
    </footer>
</body>
</html>
