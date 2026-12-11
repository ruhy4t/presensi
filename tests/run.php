<?php

declare(strict_types=1);

$passed = 0;
$failed = 0;

function test(string $description, callable $callback): void
{
    global $passed, $failed;
    try {
        $callback();
        $passed++;
        echo "PASS  {$description}\n";
    } catch (Throwable $e) {
        $failed++;
        echo "FAIL  {$description}\n      {$e->getMessage()}\n";
    }
}

function assertSameValue(mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(
            'Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true)
        );
    }
}

function assertContainsText(string $needle, string $haystack): void
{
    if (!str_contains($haystack, $needle)) {
        throw new RuntimeException("Missing expected text: {$needle}");
    }
}

require_once dirname(__DIR__) . '/config/env.php';
require_once dirname(__DIR__) . '/src/Services/KegiatanStatusService.php';
require_once dirname(__DIR__) . '/src/Services/KegiatanUrlService.php';
require_once dirname(__DIR__) . '/src/Services/ListFilterService.php';
require_once dirname(__DIR__) . '/src/Services/AttendanceLocationService.php';
require_once dirname(__DIR__) . '/src/Services/WaveScheduleService.php';
require_once dirname(__DIR__) . '/scripts/sql.php';

test('manual active status remains marked as manual', function (): void {
    assertSameValue(1, KegiatanStatusService::manualFlagForStatus('Aktif'));
    assertSameValue(1, KegiatanStatusService::manualFlagForStatus('Non-Aktif'));
});

test('archive and delete statuses do not use the manual active flag', function (): void {
    assertSameValue(0, KegiatanStatusService::manualFlagForStatus('Diarsipkan'));
    assertSameValue(0, KegiatanStatusService::manualFlagForStatus('Dihapus'));
});

test('today is active and other dates are inactive automatically', function (): void {
    $today = KegiatanStatusService::todayDate();
    $tomorrow = (new DateTimeImmutable($today))->modify('+1 day')->format('Y-m-d');
    assertSameValue('Aktif', KegiatanStatusService::automaticStatusForDate($today));
    assertSameValue('Non-Aktif', KegiatanStatusService::automaticStatusForDate($tomorrow));
});

test('multi-day kegiatan stays active throughout its date range', function (): void {
    $today = KegiatanStatusService::todayDate();
    $yesterday = (new DateTimeImmutable($today))->modify('-1 day')->format('Y-m-d');
    $tomorrow = (new DateTimeImmutable($today))->modify('+1 day')->format('Y-m-d');
    assertSameValue('Aktif', KegiatanStatusService::automaticStatusForDate($yesterday, $tomorrow));
    assertSameValue('Non-Aktif', KegiatanStatusService::automaticStatusForDate($tomorrow, null));
});

test('schedule validation rejects reversed date ranges', function (): void {
    $valid = KegiatanStatusService::normalizeRange('2026-07-13', '2026-07-15');
    assertSameValue('2026-07-13', $valid['start']);
    assertSameValue('2026-07-15', $valid['end']);
    assertSameValue(null, $valid['error']);

    $invalid = KegiatanStatusService::normalizeRange('2026-07-15', '2026-07-13');
    assertContainsText('tidak boleh sebelum', $invalid['error']);
});

test('single-day schedule remains backward compatible', function (): void {
    $range = KegiatanStatusService::normalizeRange('2026-07-13', '2026-07-13');
    assertSameValue('2026-07-13', $range['start']);
    assertSameValue(null, $range['end']);
});

test('new kegiatan uses opaque attendance URL', function (): void {
    assertSameValue('/attendance?token=abc123', KegiatanUrlService::attendancePath([
        'id' => 9,
        'attendance_token' => 'abc123',
    ]));
});

test('legacy kegiatan URL remains supported', function (): void {
    assertSameValue('/attendance?id=9', KegiatanUrlService::attendancePath([
        'id' => 9,
        'attendance_token' => null,
    ]));
});

test('initial schema covers every table used by the application', function (): void {
    $schema = file_get_contents(dirname(__DIR__) . '/migrations/2026_05_09_initial_schema.sql');
    if ($schema === false) {
        throw new RuntimeException('Initial schema cannot be read.');
    }
    foreach (['users', 'kegiatan', 'attendances', 'audit_logs'] as $table) {
        assertContainsText("CREATE TABLE IF NOT EXISTS {$table}", $schema);
    }
});

test('sensitive and generated files stay ignored by Git', function (): void {
    $gitignore = file_get_contents(dirname(__DIR__) . '/.gitignore');
    if ($gitignore === false) {
        throw new RuntimeException('.gitignore cannot be read.');
    }
    assertContainsText('.env', $gitignore);
    assertContainsText('/var/backups/', $gitignore);
    assertContainsText('public/uploads/*', $gitignore);
});

test('migration parser preserves semicolons inside SQL strings', function (): void {
    $statements = splitSqlStatements("SET @sql = 'SELECT 1; SELECT 2';\nSELECT 3;");
    assertSameValue(2, count($statements));
    assertContainsText("'SELECT 1; SELECT 2'", $statements[0]);
    assertSameValue('SELECT 3', $statements[1]);
});

test('list filters accept only known statuses', function (): void {
    assertSameValue('attended', ListFilterService::registrationStatus('attended'));
    assertSameValue('', ListFilterService::registrationStatus('unknown'));
    assertSameValue('cancelled', ListFilterService::registrationStatus('cancelled'));
    assertSameValue('Diarsipkan', ListFilterService::kegiatanStatus('Diarsipkan'));
    assertSameValue('', ListFilterService::kegiatanStatus('Dihapus'));
});

test('list filters reject impossible dates and normalize search text', function (): void {
    assertSameValue('2026-07-13', ListFilterService::date('2026-07-13'));
    assertSameValue('', ListFilterService::date('2026-02-31'));
    assertSameValue('peserta', ListFilterService::search("  pes\x00erta  "));
});

test('LIKE filters escape user wildcard characters', function (): void {
    assertSameValue('%100\\%\\_hadir%', ListFilterService::like('100%_hadir'));
});

test('biodata form requires home address', function (): void {
    $view = file_get_contents(dirname(__DIR__) . '/src/Views/attendance_form.php');
    $controller = file_get_contents(dirname(__DIR__) . '/src/Controllers/AttendanceController.php');
    if ($view === false || $controller === false) {
        throw new RuntimeException('Biodata files cannot be read.');
    }
    assertContainsText('x-model="form.alamat_rumah"', $view);
    assertContainsText("'alamat_rumah' => 'Alamat rumah'", $controller);
    assertContainsText('this.signaturePad.isEmpty()', $view);
    assertContainsText('Tanda tangan wajib diisi.', $controller);
});

test('reservations collect willingness, signature, and token without recording attendance', function (): void {
    $view = file_get_contents(dirname(__DIR__) . '/src/Views/attendance_form.php');
    $controller = file_get_contents(dirname(__DIR__) . '/src/Controllers/AttendanceController.php');
    $migration = file_get_contents(dirname(__DIR__) . '/migrations/2026_12_11_reservation_without_biodata.sql');
    if ($view === false || $controller === false || $migration === false) {
        throw new RuntimeException('Reservation files cannot be read.');
    }

    assertContainsText('Saya bersedia hadir sesuai undangan', $view);
    assertContainsText("formData.append('mode', directAttendance ? 'legacy' : 'reservation')", $view);
    assertContainsText("if (\$mode === 'reservation')", $controller);
    assertContainsText("VALUES (?, NULL, ?, 'registered', NULL", $controller);
    assertContainsText("MODIFY COLUMN participant_id BIGINT UNSIGNED NULL", $migration);
    assertContainsText("MODIFY COLUMN biodata_submitted_at DATETIME NULL DEFAULT NULL", $migration);
    assertContainsText('reservation_signature_file', $migration);

    $biodataStart = strpos($controller, 'private function storeBiodata()');
    $reservationStart = strpos($controller, 'private function storeReservation(): void');
    $confirmationStart = strpos($controller, 'private function confirmByToken()');
    if ($biodataStart === false || $reservationStart === false || $confirmationStart === false) {
        throw new RuntimeException('Reservation flow methods cannot be located.');
    }
    $biodataMethod = substr($controller, $biodataStart, $reservationStart - $biodataStart);
    $reservationMethod = substr($controller, $reservationStart, $confirmationStart - $reservationStart);
    if (str_contains($reservationMethod, 'confirmAttendance(') || str_contains($reservationMethod, 'INSERT INTO attendances')) {
        throw new RuntimeException('A reservation must not create an attendance record.');
    }
    assertContainsText('$canDirectNow = $this->canParticipantDirectConfirmNow($kegiatan, $gelombangId)', $biodataMethod);
    assertContainsText('if ($lockedCanDirectNow)', $biodataMethod);
    assertContainsText("if (!\$timing['can_reserve'])", $reservationMethod);
    assertContainsText("if (!\$timing['can_direct_attendance'])", $controller);
    assertContainsText('return this.canDirectAttendance;', $view);
    if (str_contains($biodataMethod, "if (\$timing['is_event_day']")) {
        throw new RuntimeException('The existing biodata attendance flow must remain schedule-based.');
    }

    $legacyStart = strpos($controller, 'private function storeLegacyAttendance()');
    $legacyEnd = strpos($controller, 'private function getKegiatan', $legacyStart);
    if ($legacyStart === false || $legacyEnd === false) {
        throw new RuntimeException('Legacy attendance flow cannot be located.');
    }
    $legacyMethod = substr($controller, $legacyStart, $legacyEnd - $legacyStart);
    if (str_contains($legacyMethod, 'confirm_hadir')) {
        throw new RuntimeException('The existing direct attendance flow must not gain a confirmation requirement.');
    }
});

test('reservation and direct attendance open together at 90 minutes', function (): void {
    require_once dirname(__DIR__) . '/src/Controllers/AttendanceController.php';
    $controller = new AttendanceController();
    $method = new ReflectionMethod(AttendanceController::class, 'getEventTiming');
    $event = [
        'tanggal_pelaksanaan' => '2026-12-12',
        'tanggal_selesai' => null,
        'waktu_pelaksanaan' => '10:00',
        'status' => 'Aktif',
        'status_manual' => 0,
    ];

    $beforeReservation = $method->invoke($controller, $event, new DateTimeImmutable('2026-12-12 08:19:59', new DateTimeZone('Asia/Jakarta')));
    assertSameValue(true, $beforeReservation['can_reserve']);
    assertSameValue(false, $beforeReservation['can_confirm_attendance']);
    assertSameValue(false, $beforeReservation['can_direct_attendance']);

    $attendanceWindow = $method->invoke($controller, $event, new DateTimeImmutable('2026-12-12 08:30:00', new DateTimeZone('Asia/Jakarta')));
    assertSameValue(false, $attendanceWindow['can_reserve']);
    assertSameValue(true, $attendanceWindow['can_confirm_attendance']);
    assertSameValue(true, $attendanceWindow['can_direct_attendance']);
});

test('reservation can be disabled independently from biodata', function (): void {
    require_once dirname(__DIR__) . '/src/Controllers/AttendanceController.php';
    $controller = new AttendanceController();
    $method = new ReflectionMethod(AttendanceController::class, 'getEventTiming');
    $event = [
        'tanggal_pelaksanaan' => '2026-12-12',
        'tanggal_selesai' => null,
        'waktu_pelaksanaan' => '10:00',
        'perlu_reservasi' => 'Tidak',
        'status' => 'Aktif',
        'status_manual' => 0,
    ];

    $beforeAttendance = $method->invoke($controller, $event, new DateTimeImmutable('2026-12-12 08:29:59', new DateTimeZone('Asia/Jakarta')));
    assertSameValue(false, $beforeAttendance['can_reserve']);
    assertSameValue(false, $beforeAttendance['can_confirm_attendance']);
    assertSameValue(false, $beforeAttendance['can_direct_attendance']);

    $attendanceWindow = $method->invoke($controller, $event, new DateTimeImmutable('2026-12-12 08:30:00', new DateTimeZone('Asia/Jakarta')));
    assertSameValue(true, $attendanceWindow['can_confirm_attendance']);
    assertSameValue(true, $attendanceWindow['can_direct_attendance']);
});

test('direct attendance remains available when reservation is required', function (): void {
    $controller = file_get_contents(dirname(__DIR__) . '/src/Controllers/AttendanceController.php');
    $migration = file_get_contents(dirname(__DIR__) . '/migrations/2026_12_11_reservation_without_biodata.sql');
    if ($controller === false || $migration === false) {
        throw new RuntimeException('Attendance security files cannot be read.');
    }

    assertContainsText('if (!$canDirectNow && !$timing[\'can_reserve\'])', $controller);
    assertContainsText('if (!$timing[\'can_direct_attendance\'])', $controller);
    assertContainsText("SELECT * FROM kegiatan WHERE id = ? LIMIT 1 FOR UPDATE", $controller);
    assertContainsText("([01]?[0-9]|2[0-3]):[0-5][0-9]", $migration);
});

test('admin reservation setting and deadline are persisted and required only when enabled', function (): void {
    $dashboard = file_get_contents(dirname(__DIR__) . '/src/Views/dashboard.php');
    $controller = file_get_contents(dirname(__DIR__) . '/src/Controllers/KegiatanController.php');
    $migration = file_get_contents(dirname(__DIR__) . '/migrations/2026_12_11_reservation_without_biodata.sql');
    if ($dashboard === false || $controller === false || $migration === false) {
        throw new RuntimeException('Reservation settings files cannot be read.');
    }

    assertContainsText('name="perlu_reservasi"', $dashboard);
    assertContainsText('Batas Akhir Reservasi *', $dashboard);
    assertContainsText('perlu_reservasi', $controller);
    assertContainsText("ENUM(''Ya'',''Tidak'') NOT NULL DEFAULT ''Ya''", $migration);
    assertContainsText('reservation_closes_at', $migration);

    assertContainsText('Batas akhir reservasi wajib diisi', KegiatanStatusService::normalizeReservationDeadline('', '2026-12-12', '10:00', true)['error']);
    assertSameValue(null, KegiatanStatusService::normalizeReservationDeadline('', '2026-12-12', '10:00', false)['value']);
});

test('public reservation deadline and token verification details are visible', function (): void {
    $view = file_get_contents(dirname(__DIR__) . '/src/Views/attendance_form.php');
    $controller = file_get_contents(dirname(__DIR__) . '/src/Controllers/AttendanceController.php');
    if ($view === false || $controller === false) {
        throw new RuntimeException('Attendance public files cannot be read.');
    }

    assertContainsText('Batas terakhir reservasi', $view);
    assertContainsText('Sisa waktu reservasi', $view);
    assertContainsText('reservationServerNowMs', $view);
    assertContainsText('Periksa data hasil pemeriksaan token berikut', $view);
    assertContainsText('Nomor surat undangan:', $view);
    assertContainsText('@input="clearPrefill()"', $view);
    assertContainsText('$reservationCloseAt = $timing[\'reservation_closes_at\']', $controller);
});

test('dashboard counts use registrations and duplicate reservations have a database constraint', function (): void {
    $dashboard = file_get_contents(dirname(__DIR__) . '/src/Views/dashboard.php');
    $controller = file_get_contents(dirname(__DIR__) . '/src/Controllers/AttendanceController.php');
    $migration = file_get_contents(dirname(__DIR__) . '/migrations/2026_12_11_reservation_without_biodata.sql');
    if ($dashboard === false || $controller === false || $migration === false) {
        throw new RuntimeException('Dashboard or reservation files cannot be read.');
    }
    assertContainsText("registration_count + ' Peserta Terdaftar'", $dashboard);
    assertContainsText('Reservasi / Registrasi', $dashboard);
    assertContainsText('kegiatan.registration_count > 0 || kegiatan.attendance_count > 0', $dashboard);
    assertContainsText('uq_registration_kegiatan_reservation', $migration);
    assertContainsText('reservation_deduplication', $migration);
    assertContainsText('DELETE duplicate_registration', $migration);
    assertContainsText('attendance.registration_id = dedup.keep_id', $migration);
    assertContainsText('legacy_attendance.registration_id = registration.id', $migration);
    assertContainsText("registration.status = ''attended''", $migration);
    assertContainsText('participant_registration_token_aliases', $migration);
    assertContainsText('INSERT INTO participant_registration_token_aliases', $migration);
    assertContainsText('token_alias.id IS NOT NULL', $controller);
    if (str_contains($migration, 'DROP TABLE IF EXISTS audit_logs')) {
        throw new RuntimeException('Audit logs must not be removed by the reservation migration.');
    }
});

test('attendance location errors distinguish permission, secure context, and device failures', function (): void {
    $view = file_get_contents(dirname(__DIR__) . '/src/Views/attendance_form.php');
    if ($view === false) {
        throw new RuntimeException('Attendance view cannot be read.');
    }
    assertContainsText("permission.state === 'denied'", $view);
    assertContainsText('Akses lokasi ditolak browser', $view);
    assertContainsText('enableHighAccuracy: false', $view);
});

test('returning participants can prefill biodata by NIK', function (): void {
    $view = file_get_contents(dirname(__DIR__) . '/src/Views/attendance_form.php');
    $controller = file_get_contents(dirname(__DIR__) . '/src/Controllers/AttendanceController.php');
    $router = file_get_contents(dirname(__DIR__) . '/public/index.php');
    assertContainsText('lookupBiodataByNik', $view);
    assertContainsText('/attendance/biodata-prefill', $view . $router);
    assertContainsText('prefillBiodataByNik', $controller . $router);
    assertContainsText('WHERE nik = ?', $controller);
});

test('authenticated accounts have scoped participant history', function (): void {
    $controller = file_get_contents(dirname(__DIR__) . '/src/Controllers/ParticipantController.php');
    $view = file_get_contents(dirname(__DIR__) . '/src/Views/participants.php');
    $sidebar = file_get_contents(dirname(__DIR__) . '/src/Views/partials/sidebar.php');
    assertContainsText('k.user_id = :user_id', $controller);
    assertContainsText('COUNT(DISTINCT pr.participant_id)', $controller);
    assertContainsText('Riwayat Peserta', $view . $sidebar);
    assertContainsText("\$activeMenu = 'participants'", $view);
});

test('participant actions use a fixed panel that is not clipped by the table', function (): void {
    $view = file_get_contents(dirname(__DIR__) . '/src/Views/registrations.php');
    if ($view === false) {
        throw new RuntimeException('Registration view cannot be read.');
    }
    assertContainsText('x-data="{ activeActionId: null }"', $view);
    assertContainsText('@click="activeActionId = <?= (int) $row[\'id\'] ?>"', $view);
    assertContainsText('class="fixed inset-0 z-40 bg-gray-900/30"', $view);
    assertContainsText('class="fixed right-4 top-20 z-50', $view);
    assertContainsText('max-h-[calc(100vh-6rem)]', $view);
});

test('shared sidebar is used by all authenticated menus', function (): void {
    foreach (['dashboard.php', 'users.php', 'reports.php', 'participants.php'] as $viewName) {
        $view = file_get_contents(dirname(__DIR__) . '/src/Views/' . $viewName);
        if ($view === false) {
            throw new RuntimeException("Cannot read {$viewName}");
        }
        assertContainsText("partials/sidebar.php", $view);
    }
});

test('attendance writes lock identity rows before inserting', function (): void {
    $controller = file_get_contents(dirname(__DIR__) . '/src/Controllers/AttendanceController.php');
    if ($controller === false) {
        throw new RuntimeException('Attendance controller cannot be read.');
    }
    assertContainsText('LIMIT 1 FOR UPDATE', $controller);
    assertContainsText("SELECT * FROM kegiatan WHERE id = ? LIMIT 1 FOR UPDATE", $controller);
    assertContainsText('uq_attendances_kegiatan_identity', file_get_contents(dirname(__DIR__) . '/migrations/2026_07_13_attendance_unique.sql'));
});

test('location distance calculation is accurate enough for attendance radius', function (): void {
    $distance = AttendanceLocationService::distanceMeters(-6.597147, 106.806039, -6.597047, 106.806039);
    if ($distance < 10 || $distance > 12) {
        throw new RuntimeException('Unexpected location distance: ' . $distance);
    }
});

test('radius validation rejects out-of-range and inaccurate locations', function (): void {
    $kegiatan = [
        'radius_enabled' => 1,
        'latitude' => -6.597147,
        'longitude' => 106.806039,
        'radius_meters' => 100,
    ];
    assertSameValue(null, AttendanceLocationService::validateConfiguration(true, -6.597147, 106.806039, 100));
    assertContainsText('10 sampai 5.000', AttendanceLocationService::validateConfiguration(true, -6.597147, 106.806039, 5));

    $inside = AttendanceLocationService::evaluate($kegiatan, -6.597047, 106.806039, 15);
    assertSameValue(true, $inside['ok']);

    $outside = AttendanceLocationService::evaluate($kegiatan, -6.587147, 106.806039, 15);
    assertSameValue(false, $outside['ok']);
    assertContainsText('di luar radius', $outside['message']);

    $inaccurate = AttendanceLocationService::evaluate($kegiatan, -6.597147, 106.806039, 150);
    assertSameValue(false, $inaccurate['ok']);
});

test('radius and wave migration remains phpMyAdmin importable and indexed', function (): void {
    $migration = file_get_contents(dirname(__DIR__) . '/migrations/2026_07_29_radius_gelombang.sql');
    if ($migration === false) {
        throw new RuntimeException('Radius migration cannot be read.');
    }
    foreach (['radius_enabled', 'kegiatan_gelombang', 'gelombang_id', 'attendance_distance_meters'] as $needle) {
        assertContainsText($needle, $migration);
    }
    assertContainsText('idx_gelombang_kegiatan_active', $migration);
    assertContainsText('idx_attendances_gelombang', $migration);
});

test('legacy participant tokens remain usable when an old activity has no invitation number', function (): void {
    $controller = file_get_contents(dirname(__DIR__) . '/src/Controllers/AttendanceController.php');
    $attendanceView = file_get_contents(dirname(__DIR__) . '/src/Views/attendance_form.php');
    if ($controller === false || $attendanceView === false) {
        throw new RuntimeException('Attendance source cannot be read.');
    }

    assertContainsText("NULLIF(TRIM(k.nomor_surat_undangan), '') IS NULL", $controller);
    assertContainsText("TRIM(k.nomor_surat_undangan) = '-'", $controller);
    assertContainsText('$requiresInvitationNumber', $attendanceView);
});

test('printed attendance moves wave information above the participant table', function (): void {
    $printView = file_get_contents(dirname(__DIR__) . '/src/Views/print_attendance.php');
    $reportController = file_get_contents(dirname(__DIR__) . '/src/Controllers/ReportController.php');
    if ($printView === false || $reportController === false) {
        throw new RuntimeException('Printed attendance sources cannot be read.');
    }

    if (str_contains($printView, '<th>Sumber</th>')
        || str_contains($printView, "=== 'admin' ? 'Admin' : 'Peserta'")
        || str_contains($printView, 'class="col-gelombang"')) {
        throw new RuntimeException('Source or wave information is still rendered as a participant table column.');
    }
    assertContainsText("\$kegiatan['gelombang_enabled']", $printView);
    assertContainsText("implode(', ', \$gelombangNames)", $printView);
    assertContainsText('SELECT nama', $reportController);
    assertContainsText('FROM kegiatan_gelombang', $reportController);
    assertContainsText('class="col-ttd">Tanda Tangan', $printView);
    assertContainsText('is_file($signaturePath)', $printView);
    assertContainsText('signature-name-fallback', $printView);
    assertContainsText('firstNameForSignature', $printView);
});

test('application version is visible in authenticated and public interfaces', function (): void {
    $appConfig = file_get_contents(dirname(__DIR__) . '/config/app.php');
    $sidebar = file_get_contents(dirname(__DIR__) . '/src/Views/partials/sidebar.php');
    $attendanceView = file_get_contents(dirname(__DIR__) . '/src/Views/attendance_form.php');
    assertContainsText("APP_VERSION = '1.2.0'", $appConfig);
    assertContainsText('APP_VERSION', $sidebar);
    assertContainsText('APP_VERSION', $attendanceView);
});

test('wave schedules validate dates, times, quota, and duplicate names', function (): void {
    $valid = [[
        'nama' => 'Gelombang 1',
        'tanggal' => '2026-08-05',
        'waktu_mulai' => '08:00',
        'waktu_selesai' => '12:00',
        'presensi_mulai' => '07:30',
        'presensi_selesai' => '12:00',
        'kuota' => 50,
    ]];
    assertSameValue(null, WaveScheduleService::validate($valid));

    $duplicate = array_merge($valid, [array_merge($valid[0], ['tanggal' => '2026-08-06'])]);
    assertContainsText('tidak boleh sama', WaveScheduleService::validate($duplicate));

    $invalidTime = $valid;
    $invalidTime[0]['presensi_selesai'] = '07:00';
    assertContainsText('harus setelah', WaveScheduleService::validate($invalidTime));
});

test('event range and participant confirmation follow wave schedule', function (): void {
    $waves = [
        ['tanggal' => '2026-08-06'],
        ['tanggal' => '2026-08-05'],
    ];
    assertSameValue(['start' => '2026-08-05', 'end' => '2026-08-06'], WaveScheduleService::eventRange($waves));

    $wave = [
        'tanggal' => '2026-08-05',
        'presensi_mulai' => '07:30',
        'presensi_selesai' => '12:00',
    ];
    $inside = WaveScheduleService::timing($wave, new DateTimeImmutable('2026-08-05 08:00:00', new DateTimeZone('Asia/Jakarta')));
    $outside = WaveScheduleService::timing($wave, new DateTimeImmutable('2026-08-05 13:00:00', new DateTimeZone('Asia/Jakarta')));
    assertSameValue(true, $inside['can_confirm']);
    assertSameValue(false, $outside['can_confirm']);
});

test('admin attendance corrections require audit and preserve cancelled records', function (): void {
    $controller = file_get_contents(dirname(__DIR__) . '/src/Controllers/RegistrationController.php');
    $migration = file_get_contents(dirname(__DIR__) . '/migrations/2026_07_29_wave_schedule_admin.sql');
    if ($controller === false || $migration === false) {
        throw new RuntimeException('Admin attendance files cannot be read.');
    }
    foreach (['move_wave', 'admin_confirm', 'cancel_attendance', 'attendance_adjustments'] as $needle) {
        assertContainsText($needle, $controller . $migration);
    }
    assertContainsText("record_status = 'cancelled'", $controller);
    assertContainsText('confirmation_source', $migration);
    assertContainsText('CONVERT(p.nama_lengkap USING utf8mb4) COLLATE utf8mb4_unicode_ci', $migration);
    assertContainsText('CONVERT(a.nama USING utf8mb4) COLLATE utf8mb4_unicode_ci', $migration);
});

require __DIR__ . '/registration_summary.php';

test('short links are stable, distinct, resolve correctly and reject invalid codes', function (): void {
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec('CREATE TABLE kegiatan (id INTEGER PRIMARY KEY, attendance_token TEXT)');
    $db->exec('CREATE TABLE kegiatan_short_links (code TEXT PRIMARY KEY, kegiatan_id INTEGER UNIQUE)');
    $db->exec("INSERT INTO kegiatan VALUES (1, 'old-token'), (2, NULL)");
    $first = KegiatanUrlService::legacyShortAttendancePath($db, ['id' => 1]);
    assertSameValue($first, KegiatanUrlService::legacyShortAttendancePath($db, ['id' => 1]));
    $second = KegiatanUrlService::legacyShortAttendancePath($db, ['id' => 2]);
    assertSameValue(false, $first === $second);
    assertSameValue(19, strlen($first));
    assertSameValue('old-token', KegiatanUrlService::resolveShortCode($db, substr($first, 3))['attendance_token']);
    assertSameValue(2, KegiatanUrlService::resolveShortCode($db, substr($second, 3))['id']);
    assertSameValue(null, KegiatanUrlService::resolveShortCode($db, '../invalid'));
    $db->exec('DELETE FROM kegiatan WHERE id = 1');
    assertSameValue(null, KegiatanUrlService::resolveShortCode($db, substr($first, 3)));
});

require_once dirname(__DIR__) . '/src/Services/KegiatanSchoolService.php';
test('school lists preserve free text when empty and restrict choices per activity', function (): void {
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec('CREATE TABLE kegiatan_schools (kegiatan_id INTEGER, name TEXT, sort_order INTEGER, PRIMARY KEY(kegiatan_id, name))');
    assertSameValue(true, KegiatanSchoolService::valid($db, 1, 'Instansi bebas'));
    KegiatanSchoolService::save($db, 1, " SD A \r\nSMP B\nSD A\n");
    assertSameValue(['SD A', 'SMP B'], KegiatanSchoolService::options($db, 1));
    assertSameValue(true, KegiatanSchoolService::valid($db, 1, 'SD A'));
    assertSameValue(false, KegiatanSchoolService::valid($db, 1, 'Sekolah lain'));
    KegiatanSchoolService::save($db, 2, 'SMA C');
    assertSameValue(false, KegiatanSchoolService::valid($db, 2, 'SD A'));
    KegiatanSchoolService::save($db, 1, 'SD D');
    assertSameValue(['SD D'], KegiatanSchoolService::options($db, 1));
    assertSameValue(['SMA C'], KegiatanSchoolService::options($db, 2));
    KegiatanSchoolService::save($db, 1, '');
    assertSameValue(true, KegiatanSchoolService::valid($db, 1, 'Instansi bebas'));
});

test('initial aliases remain stable and handle collisions without breaking old links', function (): void {
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec('CREATE TABLE kegiatan (id INTEGER PRIMARY KEY, attendance_token TEXT)');
    $db->exec('CREATE TABLE kegiatan_link_aliases (alias TEXT PRIMARY KEY, kegiatan_id INTEGER UNIQUE)');
    $db->exec('CREATE TABLE kegiatan_short_links (code TEXT PRIMARY KEY, kegiatan_id INTEGER UNIQUE)');
    $db->exec("INSERT INTO kegiatan VALUES (1, 'token-one'), (2, 'token-two')");
    $first = ['id' => 1, 'nama_kegiatan' => 'Rapat Koordinasi Sekolah'];
    $second = ['id' => 2, 'nama_kegiatan' => 'Rapat Koordinasi Sekolah'];
    $old = KegiatanUrlService::legacyShortAttendancePath($db, $first);
    assertSameValue('/rks', KegiatanUrlService::shortAttendancePath($db, $first));
    assertSameValue('/rks-2', KegiatanUrlService::shortAttendancePath($db, $second));
    $first['nama_kegiatan'] = 'Nama baru';
    assertSameValue('/rks', KegiatanUrlService::shortAttendancePath($db, $first));
    assertSameValue(1, KegiatanUrlService::resolveAlias($db, 'rks')['id']);
    assertSameValue(2, KegiatanUrlService::resolveAlias($db, 'rks-2')['id']);
    assertSameValue(1, KegiatanUrlService::resolveShortCode($db, substr($old, 3))['id']);
    assertSameValue(null, KegiatanUrlService::resolveAlias($db, '../invalid'));
    assertSameValue('s-k', KegiatanUrlService::activityInitials('Seminar'));
    assertSameValue('login-k', KegiatanUrlService::activityInitials('L O G I N'));
});

echo "\nResult: {$passed} passed, {$failed} failed.\n";
exit($failed === 0 ? 0 : 1);
