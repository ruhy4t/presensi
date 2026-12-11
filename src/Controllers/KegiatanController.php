<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../Services/KegiatanStatusService.php';
require_once __DIR__ . '/../Services/KegiatanUrlService.php';
require_once __DIR__ . '/../Services/AttendanceLocationService.php';
require_once __DIR__ . '/../Services/WaveScheduleService.php';
require_once __DIR__ . '/../Services/RegistrationSummaryService.php';
require_once __DIR__ . '/../Services/KegiatanSchoolService.php';

class KegiatanController
{

    public function __construct()
    {
        AuthMiddleware::check();
    }

    public function index()
    {
        global $pdo;
        $user = AuthMiddleware::user();

        try {
            $this->ensureCatatanColumn($pdo);
            KegiatanStatusService::ensureReservationDeadlineColumn($pdo);
            KegiatanStatusService::ensureReservationRequiredColumn($pdo);
            KegiatanStatusService::autoActivateToday($pdo);

            if ($user['role'] === 'admin') {
                $stmt = $pdo->prepare("
                    SELECT k.*, u.fullname as creator_name,
                           (SELECT COUNT(*) FROM attendances a WHERE a.kegiatan_id = k.id AND a.record_status = 'active') as attendance_count
                    FROM kegiatan k
                    LEFT JOIN users u ON k.user_id = u.id
                    WHERE k.status != 'Dihapus'
                    ORDER BY k.created_at DESC
                ");
                $stmt->execute();
            } else {
                $stmt = $pdo->prepare("
                    SELECT k.*,
                           (SELECT COUNT(*) FROM attendances a WHERE a.kegiatan_id = k.id AND a.record_status = 'active') as attendance_count
                    FROM kegiatan k
                    WHERE k.user_id = ? AND k.status != 'Dihapus'
                    ORDER BY k.created_at DESC
                ");
                $stmt->execute([$user['id']]);
            }
            return $this->attachGelombangData(RegistrationSummaryService::attach($pdo, $stmt->fetchAll()));
        } catch (PDOException $e) {
            return [];
        }
    }

    public function store()
    {
        global $pdo;

        if ($_SERVER['REQUEST_METHOD'] !== 'POST')
            return;

        // CSRF Check
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
            die("CSRF Token Invalid");
        }

        $nama = trim($_POST['nama_kegiatan'] ?? '');
        $jenis_kegiatan = $_POST['jenis_kegiatan'] ?? 'Daring';
        $nomor_surat_undangan = trim($_POST['nomor_surat_undangan'] ?? '');
        $perlu_biodata = $_POST['perlu_biodata'] ?? 'Ya';
        $perlu_reservasi = $_POST['perlu_reservasi'] ?? 'Ya';
        $schedule = KegiatanStatusService::normalizeRange($_POST['tanggal_pelaksanaan'] ?? '', $_POST['tanggal_selesai'] ?? '');
        $tanggal_pelaksanaan = $schedule['start'];
        $tanggal_selesai = $schedule['end'];
        $waktu_pelaksanaan = $_POST['waktu_pelaksanaan'] ?? null;
        $reservationDeadlineInput = $perlu_reservasi === 'Ya'
            ? ($_POST['reservation_closes_at'] ?? '')
            : '';
        $tempat_pelaksanaan = $_POST['tempat_pelaksanaan'] ?? null;
        $radius_enabled = !empty($_POST['radius_enabled']);
        $latitude = trim($_POST['latitude'] ?? '');
        $longitude = trim($_POST['longitude'] ?? '');
        $radius_meters = trim($_POST['radius_meters'] ?? '');
        $gelombang_enabled = !empty($_POST['gelombang_enabled']);
        $gelombangRows = $this->parseGelombangRows($_POST);
        $catatan = trim($_POST['catatan'] ?? '');
        $pejabat_penanggung_jawab = trim($_POST['pejabat_penanggung_jawab'] ?? '');
        $jabatan_penanggung_jawab = trim($_POST['jabatan_penanggung_jawab'] ?? '');
        $nip_penanggung_jawab = trim($_POST['nip_penanggung_jawab'] ?? '');
        if(empty($nip_penanggung_jawab)) $nip_penanggung_jawab = '-';
        $user_id = $_SESSION['user_id'];

        if (strlen($nama) < 3) {
            $_SESSION['flash_error'] = "Nama kegiatan minimal 3 karakter.";
            header('Location: /dashboard');
            exit;
        }

        if ($schedule['error'] && !$gelombang_enabled) {
            $_SESSION['flash_error'] = $schedule['error'];
            header('Location: /dashboard');
            exit;
        }

        if (!in_array($jenis_kegiatan, ['Daring', 'Luring'], true)) {
            $jenis_kegiatan = 'Daring';
        }

        if (!in_array($perlu_biodata, ['Ya', 'Tidak'], true)) {
            $perlu_biodata = 'Ya';
        }
        if (!in_array($perlu_reservasi, ['Ya', 'Tidak'], true)) {
            $perlu_reservasi = 'Ya';
        }

        if ($perlu_biodata === 'Ya' && $nomor_surat_undangan === '') {
            $_SESSION['flash_error'] = "Nomor surat undangan wajib diisi jika biodata diperlukan.";
            header('Location: /dashboard');
            exit;
        }

        $locationError = AttendanceLocationService::validateConfiguration(
            $radius_enabled,
            $latitude,
            $longitude,
            $radius_meters
        );
        if ($locationError !== null) {
            $_SESSION['flash_error'] = $locationError;
            header('Location: /dashboard');
            exit;
        }

        if ($gelombang_enabled && $perlu_biodata !== 'Ya') {
            $_SESSION['flash_error'] = "Gelombang hanya dapat digunakan pada kegiatan yang memerlukan biodata.";
            header('Location: /dashboard');
            exit;
        }
        if ($gelombang_enabled) {
            $waveError = WaveScheduleService::validate($gelombangRows);
            if ($waveError !== null) {
                $_SESSION['flash_error'] = $waveError;
                header('Location: /dashboard');
                exit;
            }
            $waveRange = WaveScheduleService::eventRange($gelombangRows);
            $tanggal_pelaksanaan = $waveRange['start'];
            $tanggal_selesai = $waveRange['end'];
            $waktu_pelaksanaan = 'Sesuai jadwal gelombang';
        }

        $reservationDeadline = KegiatanStatusService::normalizeReservationDeadline(
            $reservationDeadlineInput,
            $tanggal_pelaksanaan,
            $waktu_pelaksanaan,
            $perlu_reservasi === 'Ya'
        );
        if ($reservationDeadline['error'] !== null) {
            $_SESSION['flash_error'] = $reservationDeadline['error'];
            header('Location: /dashboard');
            exit;
        }

        try {
            KegiatanStatusService::ensureManualStatusColumn($pdo);
            KegiatanUrlService::ensureTokenColumn($pdo);
            $this->ensureCatatanColumn($pdo);

            KegiatanStatusService::ensureEndDateColumn($pdo);
            KegiatanStatusService::ensureReservationDeadlineColumn($pdo);
            KegiatanStatusService::ensureReservationRequiredColumn($pdo);
            $status = KegiatanStatusService::automaticStatusForDate($tanggal_pelaksanaan, $tanggal_selesai);

            $attendanceToken = KegiatanUrlService::generateUniqueToken($pdo);
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO kegiatan (user_id, nama_kegiatan, jenis_kegiatan, nomor_surat_undangan, perlu_biodata, perlu_reservasi, tanggal_pelaksanaan, tanggal_selesai, waktu_pelaksanaan, reservation_closes_at, tempat_pelaksanaan, radius_enabled, latitude, longitude, radius_meters, gelombang_enabled, catatan, pejabat_penanggung_jawab, jabatan_penanggung_jawab, nip_penanggung_jawab, status, status_manual, attendance_token) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?)");
            $stmt->execute([
                $user_id, $nama, $jenis_kegiatan, $nomor_surat_undangan ?: null, $perlu_biodata, $perlu_reservasi,
                $tanggal_pelaksanaan, $tanggal_selesai, $waktu_pelaksanaan, $reservationDeadline['value'], $tempat_pelaksanaan,
                $radius_enabled ? 1 : 0, $radius_enabled ? $latitude : null,
                $radius_enabled ? $longitude : null, $radius_enabled ? (int) $radius_meters : null,
                $gelombang_enabled ? 1 : 0, $catatan ?: null, $pejabat_penanggung_jawab,
                $jabatan_penanggung_jawab, $nip_penanggung_jawab, $status, $attendanceToken
            ]);
            $newId = (int) $pdo->lastInsertId();
            KegiatanSchoolService::save($pdo, $newId, (string) ($_POST['school_names'] ?? ''));
            $this->syncGelombang($newId, $gelombang_enabled ? $gelombangRows : []);
            $pdo->commit();

            $_SESSION['flash_success'] = "Kegiatan berhasil ditambahkan.";
            $this->logActivity("ADD_KEGIATAN", "Added: $nama");
        } catch (PDOException | RuntimeException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $_SESSION['flash_error'] = $e instanceof RuntimeException ? $e->getMessage() : "Gagal menambah kegiatan.";
        }

        header('Location: /dashboard');
        exit;
    }

    public function update()
    {
        global $pdo;

        if ($_SERVER['REQUEST_METHOD'] !== 'POST')
            return;

        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
            die("CSRF Token Invalid");
        }

        $id = $_POST['kegiatan_id'] ?? null;
        $nama = trim($_POST['nama_kegiatan'] ?? '');
        $jenis_kegiatan = $_POST['jenis_kegiatan'] ?? 'Daring';
        $nomor_surat_undangan = trim($_POST['nomor_surat_undangan'] ?? '');
        $perlu_biodata = $_POST['perlu_biodata'] ?? 'Ya';
        $perlu_reservasi = $_POST['perlu_reservasi'] ?? 'Ya';
        $schedule = KegiatanStatusService::normalizeRange($_POST['tanggal_pelaksanaan'] ?? '', $_POST['tanggal_selesai'] ?? '');
        $tanggal_pelaksanaan = $schedule['start'];
        $tanggal_selesai = $schedule['end'];
        $waktu_pelaksanaan = $_POST['waktu_pelaksanaan'] ?? null;
        $reservationDeadlineInput = $perlu_reservasi === 'Ya'
            ? ($_POST['reservation_closes_at'] ?? '')
            : '';
        $tempat_pelaksanaan = $_POST['tempat_pelaksanaan'] ?? null;
        $radius_enabled = !empty($_POST['radius_enabled']);
        $latitude = trim($_POST['latitude'] ?? '');
        $longitude = trim($_POST['longitude'] ?? '');
        $radius_meters = trim($_POST['radius_meters'] ?? '');
        $gelombang_enabled = !empty($_POST['gelombang_enabled']);
        $gelombangRows = $this->parseGelombangRows($_POST);
        $catatan = trim($_POST['catatan'] ?? '');
        $pejabat_penanggung_jawab = trim($_POST['pejabat_penanggung_jawab'] ?? '');
        $jabatan_penanggung_jawab = trim($_POST['jabatan_penanggung_jawab'] ?? '');
        $nip_penanggung_jawab = trim($_POST['nip_penanggung_jawab'] ?? '');
        if(empty($nip_penanggung_jawab)) $nip_penanggung_jawab = '-';

        if (!in_array($jenis_kegiatan, ['Daring', 'Luring'], true)) {
            $jenis_kegiatan = 'Daring';
        }

        if ($schedule['error'] && !$gelombang_enabled) {
            $_SESSION['flash_error'] = $schedule['error'];
            header('Location: /dashboard');
            exit;
        }

        if (!in_array($perlu_biodata, ['Ya', 'Tidak'], true)) {
            $perlu_biodata = 'Ya';
        }
        if (!in_array($perlu_reservasi, ['Ya', 'Tidak'], true)) {
            $perlu_reservasi = 'Ya';
        }

        if ($perlu_biodata === 'Ya' && $nomor_surat_undangan === '') {
            $_SESSION['flash_error'] = "Nomor surat undangan wajib diisi jika biodata diperlukan.";
            header('Location: /dashboard');
            exit;
        }

        $locationError = AttendanceLocationService::validateConfiguration(
            $radius_enabled,
            $latitude,
            $longitude,
            $radius_meters
        );
        if ($locationError !== null) {
            $_SESSION['flash_error'] = $locationError;
            header('Location: /dashboard');
            exit;
        }
        if ($gelombang_enabled && $perlu_biodata !== 'Ya') {
            $_SESSION['flash_error'] = "Gelombang hanya dapat digunakan pada kegiatan yang memerlukan biodata.";
            header('Location: /dashboard');
            exit;
        }
        if ($gelombang_enabled) {
            $waveError = WaveScheduleService::validate($gelombangRows);
            if ($waveError !== null) {
                $_SESSION['flash_error'] = $waveError;
                header('Location: /dashboard');
                exit;
            }
            $waveRange = WaveScheduleService::eventRange($gelombangRows);
            $tanggal_pelaksanaan = $waveRange['start'];
            $tanggal_selesai = $waveRange['end'];
            $waktu_pelaksanaan = 'Sesuai jadwal gelombang';
        }

        $reservationDeadline = KegiatanStatusService::normalizeReservationDeadline(
            $reservationDeadlineInput,
            $tanggal_pelaksanaan,
            $waktu_pelaksanaan,
            $perlu_reservasi === 'Ya'
        );
        if ($reservationDeadline['error'] !== null) {
            $_SESSION['flash_error'] = $reservationDeadline['error'];
            header('Location: /dashboard');
            exit;
        }
        
        $user_id = $_SESSION['user_id'];
        $user = AuthMiddleware::user();

        try {
            KegiatanStatusService::ensureManualStatusColumn($pdo);
            KegiatanStatusService::ensureEndDateColumn($pdo);
            KegiatanStatusService::ensureReservationDeadlineColumn($pdo);
            KegiatanStatusService::ensureReservationRequiredColumn($pdo);
            $this->ensureCatatanColumn($pdo);

            // Check ownership or admin
            $stmt = $pdo->prepare("SELECT * FROM kegiatan WHERE id = ?");
            $stmt->execute([$id]);
            $kegiatan = $stmt->fetch();

            if (!$kegiatan || ($user['role'] !== 'admin' && $kegiatan['user_id'] != $user_id)) {
                $_SESSION['flash_error'] = "Akses ditolak.";
                header('Location: /dashboard');
                exit;
            }

            $params = [
                $nama, $jenis_kegiatan, $nomor_surat_undangan ?: null, $perlu_biodata, $perlu_reservasi,
                $tanggal_pelaksanaan, $tanggal_selesai, $waktu_pelaksanaan, $reservationDeadline['value'], $tempat_pelaksanaan,
                $radius_enabled ? 1 : 0, $radius_enabled ? $latitude : null,
                $radius_enabled ? $longitude : null, $radius_enabled ? (int) $radius_meters : null,
                $gelombang_enabled ? 1 : 0, $catatan ?: null, $pejabat_penanggung_jawab,
                $jabatan_penanggung_jawab, $nip_penanggung_jawab
            ];
            $statusSql = '';

            if ((int) ($kegiatan['status_manual'] ?? 0) === 0 && in_array($kegiatan['status'], ['Aktif', 'Non-Aktif'], true)) {
                $statusSql = ", status = ?";
                $params[] = KegiatanStatusService::automaticStatusForDate($tanggal_pelaksanaan, $tanggal_selesai);
            }

            $pdo->beginTransaction();
            $stmt = $pdo->prepare("UPDATE kegiatan SET nama_kegiatan = ?, jenis_kegiatan = ?, nomor_surat_undangan = ?, perlu_biodata = ?, perlu_reservasi = ?, tanggal_pelaksanaan = ?, tanggal_selesai = ?, waktu_pelaksanaan = ?, reservation_closes_at = ?, tempat_pelaksanaan = ?, radius_enabled = ?, latitude = ?, longitude = ?, radius_meters = ?, gelombang_enabled = ?, catatan = ?, pejabat_penanggung_jawab = ?, jabatan_penanggung_jawab = ?, nip_penanggung_jawab = ?$statusSql WHERE id = ?");
            $params[] = $id;
            $stmt->execute($params);
            if (array_key_exists('school_names', $_POST)) {
                KegiatanSchoolService::save($pdo, (int) $id, (string) $_POST['school_names']);
            }
            $this->syncGelombang((int) $id, $gelombang_enabled ? $gelombangRows : []);
            $pdo->commit();

            $_SESSION['flash_success'] = "Kegiatan berhasil diperbarui.";
            $this->logActivity("EDIT_KEGIATAN", "Edited ID: $id");
        } catch (PDOException | RuntimeException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $_SESSION['flash_error'] = $e instanceof RuntimeException ? $e->getMessage() : "Gagal memperbarui kegiatan.";
        }

        header('Location: /dashboard');
        exit;
    }

    public function updateStatus()
    {
        global $pdo;

        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
            die("CSRF Token Invalid");
        }

        $id = $_POST['kegiatan_id'] ?? null;
        $status = $_POST['status'] ?? null;
        $validStatuses = ['Aktif', 'Non-Aktif', 'Diarsipkan', 'Dihapus'];

        if (!in_array($status, $validStatuses)) {
            $_SESSION['flash_error'] = "Status tidak valid.";
            header('Location: /dashboard');
            exit;
        }

        $user_id = $_SESSION['user_id'];
        $user = AuthMiddleware::user();

        try {
            KegiatanStatusService::ensureManualStatusColumn($pdo);
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT * FROM kegiatan WHERE id = ? LIMIT 1 FOR UPDATE");
            $stmt->execute([$id]);
            $kegiatan = $stmt->fetch();

            if (!$kegiatan || ($user['role'] !== 'admin' && $kegiatan['user_id'] != $user_id)) {
                $pdo->rollBack();
                $_SESSION['flash_error'] = "Akses ditolak.";
                header('Location: /dashboard');
                exit;
            }

            if ($status === 'Dihapus') {
                $stmtCheck = $pdo->prepare("
                    SELECT
                        (SELECT COUNT(*) FROM attendances WHERE kegiatan_id = ?) +
                        (SELECT COUNT(*) FROM participant_registrations WHERE kegiatan_id = ?) AS participant_count
                ");
                $stmtCheck->execute([$id, $id]);
                $count = (int) $stmtCheck->fetchColumn();

                if ($count > 0) {
                    $pdo->rollBack();
                    $_SESSION['flash_error'] = "Kegiatan tidak bisa dihapus karena sudah memiliki data peserta.";
                    header('Location: /dashboard');
                    exit;
                }
            }

            $statusManual = KegiatanStatusService::manualFlagForStatus($status);
            $stmt = $pdo->prepare("UPDATE kegiatan SET status = ?, status_manual = ? WHERE id = ?");
            $stmt->execute([$status, $statusManual, $id]);
            $pdo->commit();

            $_SESSION['flash_success'] = "Status kegiatan berhasil diubah menjadi $status.";
            $this->logActivity("UPDATE_STATUS_KEGIATAN", "Status changed to $status for ID: $id");
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($e->getMessage());
            $_SESSION['flash_error'] = "Gagal mengubah status kegiatan.";
        }

        header('Location: /dashboard');
        exit;
    }

    private function logActivity($action, $details)
    {
        global $pdo;
        $userId = $_SESSION['user_id'];
        $ip = $_SERVER['REMOTE_ADDR'];
        try {
            $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
            $stmt->execute([$userId, $action, $details, $ip]);
        } catch (Throwable $e) {
            // Audit logging must never make a successful kegiatan operation look failed.
            error_log($e->getMessage());
        }
    }

    private function parseGelombangRows(array $input): array
    {
        $rows = [];
        $names = $input['wave_name'] ?? [];
        foreach ((array) $names as $index => $rawName) {
            $name = trim(preg_replace('/\s+/u', ' ', (string) $rawName) ?? '');
            if ($name === '') {
                continue;
            }
            $name = function_exists('mb_substr') ? mb_substr($name, 0, 100) : substr($name, 0, 100);
            $quotaRaw = trim((string) (($input['wave_quota'][$index] ?? '')));
            $rows[] = [
                'id' => filter_var($input['wave_id'][$index] ?? null, FILTER_VALIDATE_INT) ?: null,
                'nama' => $name,
                'tanggal' => trim((string) ($input['wave_date'][$index] ?? '')),
                'waktu_mulai' => WaveScheduleService::normalizeTime($input['wave_start'][$index] ?? null),
                'waktu_selesai' => WaveScheduleService::normalizeTime($input['wave_end'][$index] ?? null),
                'presensi_mulai' => WaveScheduleService::normalizeTime($input['wave_checkin_start'][$index] ?? null),
                'presensi_selesai' => WaveScheduleService::normalizeTime($input['wave_checkin_end'][$index] ?? null),
                'kuota' => $quotaRaw === '' ? null : (int) $quotaRaw,
            ];
            if (count($rows) >= 50) {
                break;
            }
        }

        return $rows;
    }

    private function syncGelombang(int $kegiatanId, array $waves): void
    {
        global $pdo;

        $pdo->prepare("UPDATE kegiatan_gelombang SET is_active = 0 WHERE kegiatan_id = ?")
            ->execute([$kegiatanId]);

        $insertStmt = $pdo->prepare("
            INSERT INTO kegiatan_gelombang
                (kegiatan_id, nama, tanggal, waktu_mulai, waktu_selesai,
                 presensi_mulai, presensi_selesai, kuota, sort_order, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
            ON DUPLICATE KEY UPDATE
                tanggal = VALUES(tanggal), waktu_mulai = VALUES(waktu_mulai),
                waktu_selesai = VALUES(waktu_selesai), presensi_mulai = VALUES(presensi_mulai),
                presensi_selesai = VALUES(presensi_selesai), kuota = VALUES(kuota),
                sort_order = VALUES(sort_order), is_active = 1
        ");
        $updateStmt = $pdo->prepare("
            UPDATE kegiatan_gelombang
            SET nama = ?, tanggal = ?, waktu_mulai = ?, waktu_selesai = ?,
                presensi_mulai = ?, presensi_selesai = ?, kuota = ?,
                sort_order = ?, is_active = 1
            WHERE id = ? AND kegiatan_id = ?
        ");
        foreach ($waves as $index => $wave) {
            $updated = false;
            if (!empty($wave['id'])) {
                $updateStmt->execute([
                    $wave['nama'], $wave['tanggal'], $wave['waktu_mulai'], $wave['waktu_selesai'],
                    $wave['presensi_mulai'], $wave['presensi_selesai'], $wave['kuota'],
                    $index + 1, $wave['id'], $kegiatanId
                ]);
                $updated = $updateStmt->rowCount() > 0;
            }
            if (!$updated) {
                $insertStmt->execute([
                    $kegiatanId, $wave['nama'], $wave['tanggal'], $wave['waktu_mulai'],
                    $wave['waktu_selesai'], $wave['presensi_mulai'], $wave['presensi_selesai'],
                    $wave['kuota'], $index + 1
                ]);
            }

            if ($wave['kuota'] !== null) {
                $capacityStmt = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM participant_registrations pr
                    INNER JOIN kegiatan_gelombang kg ON kg.id = pr.gelombang_id
                    WHERE kg.kegiatan_id = ? AND kg.nama = ?
                      AND pr.status IN ('registered', 'attended')
                ");
                $capacityStmt->execute([$kegiatanId, $wave['nama']]);
                if ((int) $capacityStmt->fetchColumn() > (int) $wave['kuota']) {
                    throw new RuntimeException(
                        'Kuota ' . $wave['nama'] . ' tidak boleh lebih kecil dari jumlah peserta yang sudah terdaftar.'
                    );
                }
            }
        }
    }

    private function attachGelombangData(array $kegiatanList): array
    {
        global $pdo;

        if ($kegiatanList === []) {
            return [];
        }

        $ids = array_map(static fn(array $row): int => (int) $row['id'], $kegiatanList);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("
            SELECT id, kegiatan_id, nama, tanggal, waktu_mulai, waktu_selesai,
                   presensi_mulai, presensi_selesai, kuota
            FROM kegiatan_gelombang
            WHERE kegiatan_id IN ({$placeholders}) AND is_active = 1
            ORDER BY kegiatan_id, sort_order, id
        ");
        $stmt->execute($ids);
        $byKegiatan = [];
        while ($wave = $stmt->fetch(PDO::FETCH_ASSOC)) {
            foreach (['waktu_mulai', 'waktu_selesai', 'presensi_mulai', 'presensi_selesai'] as $field) {
                $wave[$field] = $wave[$field] !== null ? substr((string) $wave[$field], 0, 5) : '';
            }
            $byKegiatan[(int) $wave['kegiatan_id']][] = $wave;
        }

        $schoolStmt = $pdo->prepare("SELECT kegiatan_id, name FROM kegiatan_schools WHERE kegiatan_id IN ({$placeholders}) ORDER BY sort_order, name");
        $schoolStmt->execute($ids);
        $schools = [];
        while ($school = $schoolStmt->fetch(PDO::FETCH_ASSOC)) {
            $schools[(int) $school['kegiatan_id']][] = $school['name'];
        }
        foreach ($kegiatanList as &$kegiatan) {
            $kegiatan['school_names'] = implode("\n", $schools[(int) $kegiatan['id']] ?? []);
            $waves = $byKegiatan[(int) $kegiatan['id']] ?? [];
            $kegiatan['gelombang_data'] = $waves;
            $kegiatan['gelombang_names'] = implode("\n", array_column($waves, 'nama'));
        }
        unset($kegiatan);

        return $kegiatanList;
    }

    private function ensureCatatanColumn(PDO $pdo)
    {
        $stmt = $pdo->prepare("SHOW COLUMNS FROM kegiatan LIKE 'catatan'");
        $stmt->execute();

        if (!$stmt->fetch()) {
            $pdo->exec("ALTER TABLE kegiatan ADD COLUMN catatan TEXT NULL AFTER tempat_pelaksanaan");
        }
    }

}
