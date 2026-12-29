<?php
/**
 * =====================================================================
 * PPDB ISLAMIC MODERN SCHOOL — FULL-STACK APPLICATION (index.php)
 * =====================================================================
 * Siap pakai langsung di hosting PHP / XAMPP / Laragon / cPanel & GitHub.
 * Fitur:
 * - Public Website: Beranda, Profil, Informasi PPDB, Persyaratan, Alur, Pengumuman
 * - Multi-Step Registration Form Tanpa Akun (4 Tahap + Upload JPG/JPEG/PDF)
 * - Cek Status Pendaftaran (Nomor Registrasi + Kode Akses)
 * - Admin Dashboard Dinamis (Verifikasi, Chart.js, Pengumuman, CMS Tema/Identitas)
 * - Storage Lokal Aman (SQLite / JSON Fallback) + Opsional Google Drive (Code.gs)
 */

declare(strict_types=1);
session_start();

// Direktori & File Konfigurasi
define('DATA_DIR', __DIR__ . '/data');
define('UPLOAD_DIR', __DIR__ . '/uploads');
define('DB_SQLITE', DATA_DIR . '/ppdb.sqlite');
define('DB_JSON', DATA_DIR . '/db.json');
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024); // 5 MB per dokumen

if (!is_dir(DATA_DIR)) @mkdir(DATA_DIR, 0755, true);
if (!is_dir(UPLOAD_DIR)) @mkdir(UPLOAD_DIR, 0755, true);

// Buat .htaccess proteksi di data/ dan uploads/ jika belum ada
if (!file_exists(DATA_DIR . '/.htaccess')) {
    @file_put_contents(DATA_DIR . '/.htaccess', "Order Deny,Allow\nDeny from all\n");
}
if (!file_exists(UPLOAD_DIR . '/.htaccess')) {
    @file_put_contents(UPLOAD_DIR . '/.htaccess', "<FilesMatch \"\\.(php|phtml|php3|php4|php5|php7|php8|phps|cgi|pl|py|sh)$\">\nOrder Deny,Allow\nDeny from all\n</FilesMatch>\nOptions -Indexes\n");
}

// CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function get_default_data(): array {
    return [
        'settings' => [
            'school_name' => 'SD Islam Modern Al-Hikmah',
            'tagline' => 'Membentuk Generasi Qurani, Cerdas, dan Berakhlak Mulia',
            'logo_url' => '',
            'academic_year' => '2027/2028',
            'ppdb_status' => 'Dibuka', // Akan Dibuka | Dibuka | Ditutup
            'quota' => 120,
            'registration_fee' => 'Rp 250.000',
            'address' => 'Jl. Pendidikan Islam No. 10, Jepara, Jawa Tengah 59411',
            'phone' => '(0291) 555-0192',
            'whatsapp' => '6281234567890',
            'email' => 'ppdb@sdislammalhikmah.sch.id',
            'principal_name' => 'Dr. H. Ahmad Fauzi, M.Pd.I',
            'principal_title' => 'Kepala Sekolah',
            'principal_greeting' => "Assalamu'alaikum Warahmatullahi Wabarakatuh.\n\nSelamat datang di portal Penerimaan Peserta Didik Baru (PPDB) kami. Kami berkomitmen menghadirkan pendidikan dasar Islam modern yang memadukan kedalaman nilai Al-Qur'an, kecakapan abad ke-21, dan pendampingan karakter yang hangat serta ramah bagi setiap anak.",
            'history' => 'Didirikan dengan semangat menghadirkan sekolah dasar Islam unggulan yang sejuk, modern, dan ramah anak. Sejak awal berdirinya, kami fokus membangun pondasi akidah yang kokoh, adab islami dalam keseharian, serta kemampuan literasi, numerasi, dan teknologi secara seimbang.',
            'vision' => 'Menjadi Sekolah Dasar Islam Modern yang unggul dalam prestasi, kokoh dalam akidah, fasih ber-Al-Qur\'an, dan mulia dalam akhlak.',
            'mission' => "Menyelenggarakan pembelajaran aktif dan bermakna berbasis nilai Islam.\nMengembangkan program Tahfidz Al-Qur'an dan pembiasaan ibadah harian.\nMembekali siswa dengan kecakapan literasi digital, bahasa asing, dan sains.\nMembangun ekosistem sekolah yang aman, ramah anak, dan bersinergi dengan orang tua.",
            'theme_primary' => '#174C3C',
            'theme_secondary' => '#F4EBD8',
            'theme_accent' => '#C6A45A',
            'theme_background' => '#FFFFFF',
            'theme_text' => '#26352E',
            'theme_muted' => '#F5F7F5',
            'gas_webhook_url' => '',
            'supabase_url' => '',
            'supabase_anon_key' => '',
            'schedules' => [
                ['label' => 'Gelombang 1 (Early Bird)', 'period' => '1 Januari – 28 Februari 2027', 'note' => 'Potongan biaya pengembangan'],
                ['label' => 'Gelombang 2 (Reguler)', 'period' => '1 Maret – 30 April 2027', 'note' => 'Selama kuota masih tersedia'],
                ['label' => 'Observasi Kesiapan Anak', 'period' => 'Mei 2027', 'note' => 'Sesi ramah anak & wawancara orang tua'],
                ['label' => 'Pengumuman Hasil Seleksi', 'period' => '20 Mei 2027', 'note' => 'Dapat dicek melalui portal PPDB'],
            ],
            'selection_rules' => [
                'Calon siswa berusia minimal 6 tahun pada tanggal 1 Juli tahun ajaran berjalan (diperbolehkan 5 tahun 6 bulan dengan rekomendasi psikolog).',
                'Mengisi formulir pendaftaran online secara lengkap dan benar.',
                'Mengunggah seluruh dokumen persyaratan yang valid (format JPG, JPEG, atau PDF).',
                'Mengikuti sesi observasi kesiapan belajar yang menyenangkan bersama orang tua.',
            ],
            'faqs' => [
                ['q' => 'Apakah orang tua harus membuat akun untuk mendaftar?', 'a' => 'Tidak perlu. Pendaftaran dilakukan langsung tanpa registrasi akun. Setelah mengirim formulir, sistem otomatis memberikan Nomor Registrasi dan Kode Akses untuk memantau status.'],
                ['q' => 'Format dokumen apa saja yang diterima saat upload?', 'a' => 'Sistem menerima file berformat JPG, JPEG, dan PDF dengan ukuran maksimal 5 MB untuk setiap dokumen.'],
                ['q' => 'Apakah ijazah SD wajib diunggah?', 'a' => 'Tidak. Calon siswa kelas 1 SD hanya perlu melampirkan data asal TK/RA/PAUD dan Ijazah/SKL TK secara opsional bila sudah tersedia.'],
                ['q' => 'Bagaimana jika PPDB sudah ditutup?', 'a' => 'Ketika status PPDB diubah admin menjadi Ditutup, formulir pendaftaran otomatis dikunci dan tidak dapat menerima pengiriman baru.'],
            ],
        ],
        'admin' => [
            'username' => 'admin',
            'password_hash' => password_hash('AdminPPDB2026!', PASSWORD_DEFAULT),
            'full_name' => 'Administrator PPDB',
        ],
        'announcements' => [
            [
                'id' => 'ann-1',
                'title' => 'Pembukaan PPDB Tahun Ajaran 2027/2028',
                'category' => 'Informasi PPDB',
                'content' => 'Pendaftaran Peserta Didik Baru (PPDB) SD Islam Modern resmi dibuka. Orang tua dapat langsung mendaftarkan putra-putrinya secara online tanpa perlu membuat akun.',
                'published_at' => '2026-12-20',
                'is_published' => true,
            ],
            [
                'id' => 'ann-2',
                'title' => 'Jadwal Sesi Ramah Anak & Pengenalan Lingkungan',
                'category' => 'Jadwal',
                'content' => 'Sesi observasi kesiapan belajar dikemas dalam aktivitas bermain edukatif bersama guru pendamping agar anak merasa nyaman dan bahagia.',
                'published_at' => '2026-12-22',
                'is_published' => true,
            ],
            [
                'id' => 'ann-3',
                'title' => 'Panduan Cek Status & Hasil Seleksi Online',
                'category' => 'Pengumuman',
                'content' => 'Gunakan Nomor Registrasi (contoh: PPDB-2026-0001) dan Kode Akses 6 karakter yang Anda terima saat pendaftaran untuk memantau verifikasi berkas.',
                'published_at' => '2026-12-28',
                'is_published' => true,
            ],
        ],
        'registrations' => [],
    ];
}

// =====================================================================
// STORAGE LAYER (SQLite Utama + JSON Fallback Otomatis)
// =====================================================================
class Store {
    private ?PDO $pdo = null;
    private bool $useSqlite = false;

    public function __construct() {
        if (extension_loaded('pdo_sqlite')) {
            try {
                $this->pdo = new PDO('sqlite:' . DB_SQLITE);
                $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $this->initSqlite();
                $this->useSqlite = true;
                return;
            } catch (Throwable $e) {
                $this->useSqlite = false;
            }
        }
        if (!file_exists(DB_JSON)) {
            $this->writeJson(get_default_data());
        }
    }

    private function initSqlite(): void {
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS kv_store (k TEXT PRIMARY KEY, v TEXT NOT NULL)");
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS registrations (
            id TEXT PRIMARY KEY,
            registration_no TEXT UNIQUE NOT NULL,
            access_code TEXT NOT NULL,
            status TEXT NOT NULL,
            admin_note TEXT DEFAULT '',
            payload TEXT NOT NULL,
            documents TEXT NOT NULL,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL
        )");

        $defaults = get_default_data();
        foreach (['settings', 'admin', 'announcements'] as $key) {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM kv_store WHERE k = ?");
            $stmt->execute([$key]);
            if ((int)$stmt->fetchColumn() === 0) {
                $ins = $this->pdo->prepare("INSERT INTO kv_store (k, v) VALUES (?, ?)");
                $ins->execute([$key, json_encode($defaults[$key], JSON_UNESCAPED_UNICODE)]);
            }
        }
    }

    private function readJson(): array {
        $raw = @file_get_contents(DB_JSON);
        $data = $raw ? json_decode($raw, true) : null;
        return is_array($data) ? $data : get_default_data();
    }

    private function writeJson(array $data): void {
        @file_put_contents(DB_JSON, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
    }

    public function getKV(string $key) {
        if ($this->useSqlite) {
            $stmt = $this->pdo->prepare("SELECT v FROM kv_store WHERE k = ?");
            $stmt->execute([$key]);
            $row = $stmt->fetchColumn();
            return $row ? json_decode($row, true) : (get_default_data()[$key] ?? null);
        }
        $data = $this->readJson();
        return $data[$key] ?? (get_default_data()[$key] ?? null);
    }

    public function setKV(string $key, $value): void {
        if ($this->useSqlite) {
            $stmt = $this->pdo->prepare("INSERT INTO kv_store (k, v) VALUES (?, ?) ON CONFLICT(k) DO UPDATE SET v = excluded.v");
            $stmt->execute([$key, json_encode($value, JSON_UNESCAPED_UNICODE)]);
            return;
        }
        $data = $this->readJson();
        $data[$key] = $value;
        $this->writeJson($data);
    }

    public function listRegistrations(): array {
        if ($this->useSqlite) {
            $stmt = $this->pdo->query("SELECT * FROM registrations ORDER BY created_at DESC");
            $rows = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $rows[] = [
                    'id' => $r['id'],
                    'registration_no' => $r['registration_no'],
                    'access_code' => $r['access_code'],
                    'status' => $r['status'],
                    'admin_note' => $r['admin_note'],
                    'data' => json_decode($r['payload'], true) ?: [],
                    'documents' => json_decode($r['documents'], true) ?: [],
                    'created_at' => $r['created_at'],
                    'updated_at' => $r['updated_at'],
                ];
            }
            return $rows;
        }
        $data = $this->readJson();
        $regs = $data['registrations'] ?? [];
        usort($regs, fn($a, $b) => strcmp($b['created_at'] ?? '', $a['created_at'] ?? ''));
        return $regs;
    }

    public function findByRegNo(string $regNo): ?array {
        $regNo = strtoupper(trim($regNo));
        if ($this->useSqlite) {
            $stmt = $this->pdo->prepare("SELECT * FROM registrations WHERE UPPER(registration_no) = ? LIMIT 1");
            $stmt->execute([$regNo]);
            $r = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$r) return null;
            return [
                'id' => $r['id'],
                'registration_no' => $r['registration_no'],
                'access_code' => $r['access_code'],
                'status' => $r['status'],
                'admin_note' => $r['admin_note'],
                'data' => json_decode($r['payload'], true) ?: [],
                'documents' => json_decode($r['documents'], true) ?: [],
                'created_at' => $r['created_at'],
                'updated_at' => $r['updated_at'],
            ];
        }
        foreach ($this->listRegistrations() as $r) {
            if (strtoupper($r['registration_no']) === $regNo) return $r;
        }
        return null;
    }

    public function nextRegistrationNo(): string {
        $year = date('Y');
        $max = 0;
        foreach ($this->listRegistrations() as $r) {
            if (preg_match('/PPDB-' . $year . '-(\d+)/', $r['registration_no'], $m)) {
                $max = max($max, (int)$m[1]);
            }
        }
        return sprintf('PPDB-%s-%04d', $year, $max + 1);
    }

    public function addRegistration(array $record): void {
        if ($this->useSqlite) {
            $stmt = $this->pdo->prepare("INSERT INTO registrations (id, registration_no, access_code, status, admin_note, payload, documents, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $record['id'],
                $record['registration_no'],
                $record['access_code'],
                $record['status'],
                $record['admin_note'],
                json_encode($record['data'], JSON_UNESCAPED_UNICODE),
                json_encode($record['documents'], JSON_UNESCAPED_UNICODE),
                $record['created_at'],
                $record['updated_at'],
            ]);
            return;
        }
        $data = $this->readJson();
        $data['registrations'][] = $record;
        $this->writeJson($data);
    }

    public function updateRegistration(string $regNo, string $status, string $note): bool {
        $now = date('c');
        if ($this->useSqlite) {
            $stmt = $this->pdo->prepare("UPDATE registrations SET status = ?, admin_note = ?, updated_at = ? WHERE registration_no = ?");
            $stmt->execute([$status, $note, $now, $regNo]);
            return $stmt->rowCount() > 0;
        }
        $data = $this->readJson();
        foreach ($data['registrations'] as &$r) {
            if ($r['registration_no'] === $regNo) {
                $r['status'] = $status;
                $r['admin_note'] = $note;
                $r['updated_at'] = $now;
                $this->writeJson($data);
                return true;
            }
        }
        return false;
    }

    public function deleteRegistration(string $regNo): bool {
        $rec = $this->findByRegNo($regNo);
        if (!$rec) return false;
        foreach ($rec['documents'] as $doc) {
            if (!empty($doc['stored_name'])) {
                $p = UPLOAD_DIR . '/' . basename($doc['stored_name']);
                if (is_file($p)) @unlink($p);
            }
        }
        if ($this->useSqlite) {
            $stmt = $this->pdo->prepare("DELETE FROM registrations WHERE registration_no = ?");
            $stmt->execute([$regNo]);
            return $stmt->rowCount() > 0;
        }
        $data = $this->readJson();
        $data['registrations'] = array_values(array_filter($data['registrations'], fn($r) => $r['registration_no'] !== $regNo));
        $this->writeJson($data);
        return true;
    }
}

$store = new Store();

function json_out(array $payload, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function check_csrf(): void {
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!hash_equals($_SESSION['csrf_token'] ?? '', (string)$token)) {
        json_out(['ok' => false, 'error' => 'Sesi keamanan kedaluwarsa. Muat ulang halaman lalu coba lagi.'], 419);
    }
}

function is_admin(): bool {
    return !empty($_SESSION['ppdb_admin_auth']);
}

function require_admin(): void {
    if (!is_admin()) {
        json_out(['ok' => false, 'error' => 'Akses ditolak. Silakan login sebagai administrator.'], 401);
    }
}

function clean_str($v, int $max = 250): string {
    $s = trim((string)($v ?? ''));
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s);
    return mb_substr($s, 0, $max);
}

function valid_id_phone(string $phone): bool {
    $p = preg_replace('/[\s\-]/', '', $phone);
    return (bool)preg_match('/^(\+62|62|0)8[1-9][0-9]{6,11}$/', $p);
}

function generate_access_code(int $len = 6): string {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $out = '';
    for ($i = 0; $i < $len; $i++) {
        $out .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $out;
}

function forward_to_gas(string $gasUrl, array $payload): ?array {
    if (!$gasUrl || !filter_var($gasUrl, FILTER_VALIDATE_URL)) return null;
    if (!function_exists('curl_init')) return null;
    $ch = curl_init($gasUrl);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($payload),
    ]);
    $res = @curl_exec($ch);
    curl_close($ch);
    if (!$res) return null;
    $decoded = json_decode($res, true);
    return is_array($decoded) ? $decoded : null;
}

// =====================================================================
// API ROUTER
// =====================================================================
$api = $_GET['api'] ?? '';
if ($api !== '') {
    try {
        if ($api === 'bootstrap') {
            $settings = $store->getKV('settings');
            $publicSettings = $settings;
            unset($publicSettings['supabase_anon_key']); // Jangan expose key sensitif ke publik bila tidak perlu
            $announcements = array_values(array_filter(
                $store->getKV('announcements') ?: [],
                fn($a) => !empty($a['is_published']) || is_admin()
            ));
            usort($announcements, fn($a, $b) => strcmp($b['published_at'] ?? '', $a['published_at'] ?? ''));
            $allRegs = $store->listRegistrations();
            json_out([
                'ok' => true,
                'csrf_token' => $_SESSION['csrf_token'],
                'is_admin' => is_admin(),
                'settings' => is_admin() ? $settings : $publicSettings,
                'announcements' => $announcements,
                'registered_count' => count($allRegs),
            ]);
        }

        if ($api === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            check_csrf();
            $settings = $store->getKV('settings');
            if (($settings['ppdb_status'] ?? 'Ditutup') !== 'Dibuka') {
                json_out([
                    'ok' => false,
                    'error' => 'Pendaftaran sedang ' . ($settings['ppdb_status'] ?? 'Ditutup') . '. Formulir tidak dapat menerima pengiriman baru saat ini.'
                ], 403);
            }

            // Ambil & sanitasi Tahap 1-3
            $d = [
                'student_name' => clean_str($_POST['student_name'] ?? '', 120),
                'student_nik' => preg_replace('/\D/', '', (string)($_POST['student_nik'] ?? '')),
                'student_nisn' => preg_replace('/\D/', '', (string)($_POST['student_nisn'] ?? '')),
                'birth_place' => clean_str($_POST['birth_place'] ?? '', 80),
                'birth_date' => clean_str($_POST['birth_date'] ?? '', 20),
                'gender' => clean_str($_POST['gender'] ?? '', 20),
                'religion' => clean_str($_POST['religion'] ?? 'Islam', 30),
                'address' => clean_str($_POST['address'] ?? '', 250),
                'rt_rw' => clean_str($_POST['rt_rw'] ?? '', 20),
                'village' => clean_str($_POST['village'] ?? '', 80),
                'district' => clean_str($_POST['district'] ?? '', 80),
                'city' => clean_str($_POST['city'] ?? '', 80),
                'province' => clean_str($_POST['province'] ?? '', 80),
                'postal_code' => preg_replace('/\D/', '', (string)($_POST['postal_code'] ?? '')),

                'father_name' => clean_str($_POST['father_name'] ?? '', 120),
                'father_nik' => preg_replace('/\D/', '', (string)($_POST['father_nik'] ?? '')),
                'father_education' => clean_str($_POST['father_education'] ?? '', 50),
                'father_job' => clean_str($_POST['father_job'] ?? '', 80),
                'father_phone' => clean_str($_POST['father_phone'] ?? '', 25),

                'mother_name' => clean_str($_POST['mother_name'] ?? '', 120),
                'mother_nik' => preg_replace('/\D/', '', (string)($_POST['mother_nik'] ?? '')),
                'mother_education' => clean_str($_POST['mother_education'] ?? '', 50),
                'mother_job' => clean_str($_POST['mother_job'] ?? '', 80),
                'mother_phone' => clean_str($_POST['mother_phone'] ?? '', 25),

                'guardian_name' => clean_str($_POST['guardian_name'] ?? '', 120),
                'guardian_relation' => clean_str($_POST['guardian_relation'] ?? '', 50),
                'guardian_phone' => clean_str($_POST['guardian_phone'] ?? '', 25),

                'origin_school' => clean_str($_POST['origin_school'] ?? '', 120),
                'origin_npsn' => preg_replace('/\D/', '', (string)($_POST['origin_npsn'] ?? '')),
                'origin_address' => clean_str($_POST['origin_address'] ?? '', 200),
                'graduation_year' => clean_str($_POST['graduation_year'] ?? '', 10),
                'education_notes' => clean_str($_POST['education_notes'] ?? '', 300),
            ];

            // Validasi Wajib Server-Side
            $required = [
                'student_name' => 'Nama lengkap siswa',
                'birth_place' => 'Tempat lahir',
                'birth_date' => 'Tanggal lahir',
                'gender' => 'Jenis kelamin',
                'address' => 'Alamat lengkap',
                'rt_rw' => 'RT/RW',
                'village' => 'Desa/Kelurahan',
                'district' => 'Kecamatan',
                'city' => 'Kabupaten/Kota',
                'province' => 'Provinsi',
                'postal_code' => 'Kode pos',
                'father_name' => 'Nama ayah',
                'father_education' => 'Pendidikan ayah',
                'father_job' => 'Pekerjaan ayah',
                'father_phone' => 'Nomor HP/WA ayah',
                'mother_name' => 'Nama ibu',
                'mother_education' => 'Pendidikan ibu',
                'mother_job' => 'Pekerjaan ibu',
                'mother_phone' => 'Nomor HP/WA ibu',
                'origin_school' => 'Asal TK/RA/PAUD',
                'origin_address' => 'Alamat sekolah asal',
                'graduation_year' => 'Tahun kelulusan',
            ];
            foreach ($required as $k => $label) {
                if ($d[$k] === '') json_out(['ok' => false, 'error' => "Kolom wajib belum diisi: {$label}."], 422);
            }
            if (strlen($d['student_nik']) !== 16) json_out(['ok' => false, 'error' => 'NIK calon siswa harus terdiri dari 16 digit angka.'], 422);
            if (strlen($d['father_nik']) !== 16) json_out(['ok' => false, 'error' => 'NIK ayah harus terdiri dari 16 digit angka.'], 422);
            if (strlen($d['mother_nik']) !== 16) json_out(['ok' => false, 'error' => 'NIK ibu harus terdiri dari 16 digit angka.'], 422);
            if (!in_array($d['gender'], ['Laki-laki', 'Perempuan'], true)) json_out(['ok' => false, 'error' => 'Jenis kelamin tidak valid.'], 422);
            if (!valid_id_phone($d['father_phone'])) json_out(['ok' => false, 'error' => 'Format nomor HP/WA ayah harus menggunakan format Indonesia (contoh: 081234567890).'], 422);
            if (!valid_id_phone($d['mother_phone'])) json_out(['ok' => false, 'error' => 'Format nomor HP/WA ibu harus menggunakan format Indonesia (contoh: 081234567890).'], 422);
            if ($d['guardian_phone'] !== '' && !valid_id_phone($d['guardian_phone'])) json_out(['ok' => false, 'error' => 'Format nomor HP wali tidak valid.'], 422);

            // Validasi & Simpan Upload Dokumen (JPG, JPEG, PDF)
            $docDefs = [
                'akta' => ['label' => 'Akta Kelahiran', 'required' => true],
                'kk' => ['label' => 'Kartu Keluarga', 'required' => true],
                'ktp_ayah' => ['label' => 'KTP Ayah', 'required' => true],
                'ktp_ibu' => ['label' => 'KTP Ibu', 'required' => true],
                'pas_foto' => ['label' => 'Pas Foto Calon Siswa', 'required' => true],
                'ijazah_tk' => ['label' => 'Ijazah/SKL TK/RA', 'required' => false],
            ];
            $allowedExt = ['jpg', 'jpeg', 'pdf'];
            $allowedMime = ['image/jpeg', 'image/jpg', 'application/pdf'];

            $regNo = $store->nextRegistrationNo();
            $accessCode = generate_access_code(6);
            $gasUrl = trim((string)($settings['gas_webhook_url'] ?? ''));
            $savedDocs = [];

            foreach ($docDefs as $field => $meta) {
                if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
                    if ($meta['required']) {
                        json_out(['ok' => false, 'error' => "Dokumen wajib belum diunggah: {$meta['label']}."], 422);
                    }
                    continue;
                }
                $f = $_FILES[$field];
                if ($f['error'] !== UPLOAD_ERR_OK) {
                    json_out(['ok' => false, 'error' => "Gagal mengunggah {$meta['label']}."], 422);
                }
                if ($f['size'] > MAX_UPLOAD_BYTES) {
                    json_out(['ok' => false, 'error' => "Ukuran {$meta['label']} melebihi batas maksimal 5 MB."], 422);
                }
                $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, $allowedExt, true)) {
                    json_out(['ok' => false, 'error' => "Format {$meta['label']} harus JPG, JPEG, atau PDF."], 422);
                }
                $mime = $f['type'];
                if (function_exists('finfo_open')) {
                    $fi = finfo_open(FILEINFO_MIME_TYPE);
                    $detected = finfo_file($fi, $f['tmp_name']);
                    finfo_close($fi);
                    if ($detected) $mime = $detected;
                }
                if (!in_array($mime, $allowedMime, true)) {
                    json_out(['ok' => false, 'error' => "Tipe berkas {$meta['label']} tidak valid (hanya JPG, JPEG, atau PDF)."], 422);
                }

                $safeName = $regNo . '_' . $field . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $dest = UPLOAD_DIR . '/' . $safeName;
                if (!move_uploaded_file($f['tmp_name'], $dest)) {
                    json_out(['ok' => false, 'error' => "Gagal menyimpan {$meta['label']} di server."], 500);
                }

                $driveUrl = '';
                $driveId = '';
                if ($gasUrl !== '') {
                    $rawBytes = @file_get_contents($dest);
                    if ($rawBytes !== false) {
                        $gasRes = forward_to_gas($gasUrl, [
                            'action' => 'upload_file',
                            'registration_no' => $regNo,
                            'doc_type' => $field,
                            'file_name' => $f['name'],
                            'mime_type' => $mime,
                            'base64_data' => base64_encode($rawBytes),
                        ]);
                        if (!empty($gasRes['ok'])) {
                            $driveUrl = $gasRes['storage_url'] ?? '';
                            $driveId = $gasRes['drive_file_id'] ?? '';
                        }
                    }
                }

                $savedDocs[] = [
                    'doc_type' => $field,
                    'label' => $meta['label'],
                    'original_name' => clean_str($f['name'], 120),
                    'stored_name' => $safeName,
                    'mime_type' => $mime,
                    'file_size' => (int)$f['size'],
                    'drive_url' => $driveUrl,
                    'drive_file_id' => $driveId,
                ];
            }

            $now = date('c');
            $record = [
                'id' => bin2hex(random_bytes(8)),
                'registration_no' => $regNo,
                'access_code' => $accessCode,
                'status' => 'Menunggu Verifikasi',
                'admin_note' => 'Pendaftaran telah diterima sistem dan sedang menunggu pemeriksaan dokumen oleh panitia.',
                'data' => $d,
                'documents' => $savedDocs,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $store->addRegistration($record);

            if ($gasUrl !== '') {
                forward_to_gas($gasUrl, [
                    'action' => 'log_registration',
                    'data' => array_merge($d, [
                        'registration_no' => $regNo,
                        'access_code' => $accessCode,
                        'status' => 'Menunggu Verifikasi',
                    ]),
                ]);
            }

            json_out([
                'ok' => true,
                'receipt' => [
                    'registration_no' => $regNo,
                    'access_code' => $accessCode,
                    'student_name' => $d['student_name'],
                    'origin_school' => $d['origin_school'],
                    'status' => 'Menunggu Verifikasi',
                    'created_at' => $now,
                    'doc_count' => count($savedDocs),
                ],
            ]);
        }

        if ($api === 'check_status' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            check_csrf();
            $regNo = strtoupper(clean_str($_POST['registration_no'] ?? '', 40));
            $code = strtoupper(clean_str($_POST['access_code'] ?? '', 20));
            if ($regNo === '' || $code === '') {
                json_out(['ok' => false, 'error' => 'Masukkan Nomor Registrasi dan Kode Akses.'], 422);
            }
            $rec = $store->findByRegNo($regNo);
            if (!$rec || !hash_equals(strtoupper($rec['access_code']), $code)) {
                json_out(['ok' => false, 'error' => 'Nomor Registrasi atau Kode Akses tidak cocok.'], 404);
            }
            json_out([
                'ok' => true,
                'result' => [
                    'registration_no' => $rec['registration_no'],
                    'student_name' => $rec['data']['student_name'] ?? '-',
                    'origin_school' => $rec['data']['origin_school'] ?? '-',
                    'gender' => $rec['data']['gender'] ?? '-',
                    'status' => $rec['status'],
                    'admin_note' => $rec['admin_note'],
                    'doc_count' => count($rec['documents']),
                    'created_at' => $rec['created_at'],
                    'updated_at' => $rec['updated_at'],
                ],
            ]);
        }

        if ($api === 'admin_login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            check_csrf();
            $username = clean_str($_POST['username'] ?? '', 60);
            $password = (string)($_POST['password'] ?? '');
            $admin = $store->getKV('admin');
            if ($username === ($admin['username'] ?? 'admin') && password_verify($password, $admin['password_hash'] ?? '')) {
                session_regenerate_id(true);
                $_SESSION['ppdb_admin_auth'] = true;
                $_SESSION['ppdb_admin_name'] = $admin['full_name'] ?? 'Administrator PPDB';
                json_out(['ok' => true, 'name' => $_SESSION['ppdb_admin_name']]);
            }
            json_out(['ok' => false, 'error' => 'Username atau password admin salah.'], 401);
        }

        if ($api === 'admin_logout') {
            unset($_SESSION['ppdb_admin_auth'], $_SESSION['ppdb_admin_name']);
            json_out(['ok' => true]);
        }

        if ($api === 'admin_registrations') {
            require_admin();
            json_out(['ok' => true, 'registrations' => $store->listRegistrations()]);
        }

        if ($api === 'admin_update_registration' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            require_admin();
            check_csrf();
            $regNo = clean_str($_POST['registration_no'] ?? '', 40);
            $status = clean_str($_POST['status'] ?? '', 40);
            $note = clean_str($_POST['admin_note'] ?? '', 500);
            $allowed = ['Menunggu Verifikasi', 'Terverifikasi', 'Perlu Perbaikan', 'Diterima', 'Cadangan', 'Tidak Diterima'];
            if (!in_array($status, $allowed, true)) json_out(['ok' => false, 'error' => 'Status tidak valid.'], 422);
            if (!$store->updateRegistration($regNo, $status, $note)) {
                json_out(['ok' => false, 'error' => 'Data pendaftar tidak ditemukan.'], 404);
            }
            json_out(['ok' => true]);
        }

        if ($api === 'admin_delete_registration' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            require_admin();
            check_csrf();
            $regNo = clean_str($_POST['registration_no'] ?? '', 40);
            if (!$store->deleteRegistration($regNo)) {
                json_out(['ok' => false, 'error' => 'Data gagal dihapus.'], 404);
            }
            json_out(['ok' => true]);
        }

        if ($api === 'admin_save_announcement' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            require_admin();
            check_csrf();
            $anns = $store->getKV('announcements') ?: [];
            $id = clean_str($_POST['id'] ?? '', 40);
            $item = [
                'id' => $id ?: ('ann-' . bin2hex(random_bytes(4))),
                'title' => clean_str($_POST['title'] ?? '', 160),
                'category' => clean_str($_POST['category'] ?? 'Informasi PPDB', 50),
                'content' => clean_str($_POST['content'] ?? '', 2000),
                'published_at' => clean_str($_POST['published_at'] ?? date('Y-m-d'), 20),
                'is_published' => !empty($_POST['is_published']),
            ];
            if ($item['title'] === '' || $item['content'] === '') {
                json_out(['ok' => false, 'error' => 'Judul dan isi pengumuman wajib diisi.'], 422);
            }
            $updated = false;
            foreach ($anns as &$a) {
                if ($a['id'] === $item['id']) {
                    $a = $item;
                    $updated = true;
                    break;
                }
            }
            if (!$updated) array_unshift($anns, $item);
            $store->setKV('announcements', $anns);
            json_out(['ok' => true, 'announcements' => $anns]);
        }

        if ($api === 'admin_delete_announcement' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            require_admin();
            check_csrf();
            $id = clean_str($_POST['id'] ?? '', 40);
            $anns = array_values(array_filter($store->getKV('announcements') ?: [], fn($a) => $a['id'] !== $id));
            $store->setKV('announcements', $anns);
            json_out(['ok' => true, 'announcements' => $anns]);
        }

        if ($api === 'admin_save_settings' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            require_admin();
            check_csrf();
            $cur = $store->getKV('settings');
            $raw = json_decode($_POST['settings_json'] ?? '{}', true);
            if (!is_array($raw)) json_out(['ok' => false, 'error' => 'Payload pengaturan tidak valid.'], 422);

            $textKeys = [
                'school_name', 'tagline', 'logo_url', 'academic_year', 'ppdb_status',
                'registration_fee', 'address', 'phone', 'whatsapp', 'email',
                'principal_name', 'principal_title', 'principal_greeting',
                'history', 'vision', 'mission',
                'theme_primary', 'theme_secondary', 'theme_accent',
                'theme_background', 'theme_text', 'theme_muted',
                'gas_webhook_url', 'supabase_url', 'supabase_anon_key'
            ];
            foreach ($textKeys as $k) {
                if (array_key_exists($k, $raw)) {
                    $cur[$k] = clean_str($raw[$k], 2500);
                }
            }
            if (isset($raw['quota'])) $cur['quota'] = max(1, (int)$raw['quota']);
            if (!in_array($cur['ppdb_status'], ['Akan Dibuka', 'Dibuka', 'Ditutup'], true)) {
                $cur['ppdb_status'] = 'Dibuka';
            }
            if (isset($raw['new_password']) && trim((string)$raw['new_password']) !== '') {
                $np = (string)$raw['new_password'];
                if (strlen($np) < 8) json_out(['ok' => false, 'error' => 'Password baru minimal 8 karakter.'], 422);
                $adm = $store->getKV('admin');
                $adm['password_hash'] = password_hash($np, PASSWORD_DEFAULT);
                $store->setKV('admin', $adm);
            }
            $store->setKV('settings', $cur);
            json_out(['ok' => true, 'settings' => $cur]);
        }

        if ($api === 'download_doc') {
            require_admin();
            $file = basename((string)($_GET['file'] ?? ''));
            $path = UPLOAD_DIR . '/' . $file;
            if (!$file || !is_file($path)) {
                http_response_code(404);
                echo 'Dokumen tidak ditemukan.';
                exit;
            }
            $mime = 'application/octet-stream';
            if (function_exists('finfo_open')) {
                $fi = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($fi, $path) ?: $mime;
                finfo_close($fi);
            }
            header('Content-Type: ' . $mime);
            header('Content-Disposition: inline; filename="' . $file . '"');
            header('Content-Length: ' . filesize($path));
            readfile($path);
            exit;
        }

        if ($api === 'admin_export_csv') {
            require_admin();
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="rekap-ppdb-' . date('Y-m-d') . '.csv"');
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'No. Registrasi', 'Kode Akses', 'Status', 'Waktu Daftar', 'Nama Siswa', 'NIK Siswa', 'NISN',
                'Tempat Lahir', 'Tanggal Lahir', 'Jenis Kelamin', 'Agama', 'Alamat', 'RT/RW', 'Desa/Kelurahan',
                'Kecamatan', 'Kabupaten/Kota', 'Provinsi', 'Kode Pos', 'Nama Ayah', 'HP Ayah', 'Nama Ibu', 'HP Ibu',
                'Asal TK/RA/PAUD', 'Tahun Lulus', 'Catatan Admin'
            ]);
            foreach ($store->listRegistrations() as $r) {
                $d = $r['data'];
                fputcsv($out, [
                    $r['registration_no'], $r['access_code'], $r['status'], $r['created_at'],
                    $d['student_name'] ?? '', "'" . ($d['student_nik'] ?? ''), "'" . ($d['student_nisn'] ?? ''),
                    $d['birth_place'] ?? '', $d['birth_date'] ?? '', $d['gender'] ?? '', $d['religion'] ?? '',
                    $d['address'] ?? '', $d['rt_rw'] ?? '', $d['village'] ?? '', $d['district'] ?? '',
                    $d['city'] ?? '', $d['province'] ?? '', $d['postal_code'] ?? '',
                    $d['father_name'] ?? '', "'" . ($d['father_phone'] ?? ''),
                    $d['mother_name'] ?? '', "'" . ($d['mother_phone'] ?? ''),
                    $d['origin_school'] ?? '', $d['graduation_year'] ?? '', $r['admin_note'] ?? ''
                ]);
            }
            fclose($out);
            exit;
        }

        json_out(['ok' => false, 'error' => 'Endpoint API tidak ditemukan.'], 404);
    } catch (Throwable $e) {
        json_out(['ok' => false, 'error' => 'Terjadi kesalahan server: ' . $e->getMessage()], 500);
    }
}

$initialSettings = $store->getKV('settings');
$sEsc = fn(string $k, string $def = '') => htmlspecialchars((string)($initialSettings[$k] ?? $def), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>PPDB — <?= $sEsc('school_name', 'SD Islam Modern Al-Hikmah') ?></title>
  <meta name="description" content="Portal Penerimaan Peserta Didik Baru (PPDB) Online <?= $sEsc('school_name') ?> — Islamic Modern School" />
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
  <style>
    :root {
      --primary: <?= $sEsc('theme_primary', '#174C3C') ?>;
      --secondary: <?= $sEsc('theme_secondary', '#F4EBD8') ?>;
      --accent: <?= $sEsc('theme_accent', '#C6A45A') ?>;
      --bg: <?= $sEsc('theme_background', '#FFFFFF') ?>;
      --text: <?= $sEsc('theme_text', '#26352E') ?>;
      --muted: <?= $sEsc('theme_muted', '#F5F7F5') ?>;
    }
    body {
      font-family: 'Inter', system-ui, -apple-system, sans-serif;
      background-color: var(--bg);
      color: var(--text);
    }
    h1, h2, h3, h4, .font-heading {
      font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
    }
    .bg-primary { background-color: var(--primary); }
    .text-primary { color: var(--primary); }
    .border-primary { border-color: var(--primary); }
    .bg-secondary { background-color: var(--secondary); }
    .bg-accent { background-color: var(--accent); }
    .text-accent { color: var(--accent); }
    .border-accent { border-color: var(--accent); }
    .bg-muted { background-color: var(--muted); }
    .islamic-pattern {
      background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' stroke='%23C6A45A' stroke-width='0.6' stroke-opacity='0.22'%3E%3Cpath d='M30 0 L37.5 22.5 L60 30 L37.5 37.5 L30 60 L22.5 37.5 L0 30 L22.5 22.5 Z'/%3E%3Ccircle cx='30' cy='30' r='8'/%3E%3C/g%3E%3C/svg%3E");
    }
    .card-soft {
      background: #fff;
      border: 1px solid rgba(23, 76, 60, 0.08);
      box-shadow: 0 6px 24px -12px rgba(23, 76, 60, 0.10);
      border-radius: 1rem;
    }
    .btn-primary {
      background-color: var(--primary);
      color: #fff;
      transition: all 0.2s ease;
    }
    .btn-primary:hover { filter: brightness(1.08); transform: translateY(-1px); }
    .btn-accent {
      background-color: var(--accent);
      color: #fff;
      transition: all 0.2s ease;
    }
    .btn-accent:hover { filter: brightness(1.06); }
    .input-field {
      width: 100%;
      border: 1px solid #d7ded9;
      border-radius: 0.75rem;
      padding: 0.65rem 0.9rem;
      font-size: 0.925rem;
      background-color: #fff;
      color: var(--text);
      transition: border-color .15s, box-shadow .15s;
    }
    .input-field:focus {
      outline: none;
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(23, 76, 60, 0.12);
    }
    .fade-in { animation: fadeIn 0.28s ease-out; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }
    @media print {
      .no-print { display: none !important; }
      body { background: #fff !important; }
      .print-box { box-shadow: none !important; border: 1px solid #ccc !important; }
    }
  </style>
</head>
<body class="min-h-screen flex flex-col antialiased">

  <!-- Toast Notification -->
  <div id="toast-container" class="no-print fixed bottom-5 right-5 z-50 flex flex-col gap-2 max-w-sm"></div>

  <!-- Header -->
  <header id="main-header" class="no-print sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-black/5">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-18 py-3 flex items-center justify-between gap-4">
      <a href="#beranda" onclick="navigate('beranda'); return false;" class="flex items-center gap-3 min-w-0">
        <div id="header-logo" class="w-10 h-10 rounded-xl bg-primary text-white flex items-center justify-center shrink-0 shadow-sm overflow-hidden">
          <i data-lucide="book-open-check" class="w-5 h-5"></i>
        </div>
        <div class="min-w-0">
          <div id="header-school-name" class="font-heading font-bold text-base sm:text-lg leading-tight truncate text-primary"><?= $sEsc('school_name') ?></div>
          <div class="text-[11px] text-slate-500 truncate">Portal PPDB Online</div>
        </div>
      </a>

      <nav class="hidden lg:flex items-center gap-6 text-sm font-medium text-slate-700" id="desktop-nav">
        <a href="#beranda" data-nav="beranda" class="nav-link hover:text-primary transition">Beranda</a>
        <a href="#profil" data-nav="profil" class="nav-link hover:text-primary transition">Profil</a>
        <a href="#ppdb" data-nav="ppdb" class="nav-link hover:text-primary transition">Info PPDB</a>
        <a href="#persyaratan" data-nav="persyaratan" class="nav-link hover:text-primary transition">Persyaratan</a>
        <a href="#alur" data-nav="alur" class="nav-link hover:text-primary transition">Alur</a>
        <a href="#pengumuman" data-nav="pengumuman" class="nav-link hover:text-primary transition">Pengumuman</a>
      </nav>

      <div class="flex items-center gap-2 shrink-0">
        <button onclick="navigate('status')" class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold border border-black/10 hover:bg-muted transition">
          <i data-lucide="search" class="w-3.5 h-3.5"></i> Cek Status
        </button>
        <button onclick="navigate('daftar')" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold btn-primary shadow-sm">
          <i data-lucide="user-plus" class="w-3.5 h-3.5"></i> Daftar
        </button>
        <button onclick="navigate('admin')" title="Dashboard Admin" class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-black/10 hover:bg-muted transition text-slate-600">
          <i data-lucide="shield-check" class="w-4 h-4"></i>
        </button>
        <button onclick="toggleMobileMenu()" class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-xl border border-black/10 hover:bg-muted transition">
          <i data-lucide="menu" class="w-4 h-4"></i>
        </button>
      </div>
    </div>

    <!-- Mobile Nav Drawer -->
    <div id="mobile-menu" class="hidden lg:hidden border-t border-black/5 bg-white px-4 py-3 space-y-2 text-sm font-medium">
      <a href="#beranda" onclick="navigate('beranda'); toggleMobileMenu();" class="block py-1.5">Beranda</a>
      <a href="#profil" onclick="navigate('profil'); toggleMobileMenu();" class="block py-1.5">Profil Sekolah</a>
      <a href="#ppdb" onclick="navigate('ppdb'); toggleMobileMenu();" class="block py-1.5">Informasi PPDB</a>
      <a href="#persyaratan" onclick="navigate('persyaratan'); toggleMobileMenu();" class="block py-1.5">Persyaratan</a>
      <a href="#alur" onclick="navigate('alur'); toggleMobileMenu();" class="block py-1.5">Alur Pendaftaran</a>
      <a href="#pengumuman" onclick="navigate('pengumuman'); toggleMobileMenu();" class="block py-1.5">Pengumuman</a>
      <a href="#status" onclick="navigate('status'); toggleMobileMenu();" class="block py-1.5">Cek Status Pendaftaran</a>
    </div>
  </header>

  <!-- Main Content -->
  <main id="app-root" class="flex-1"></main>

  <!-- Footer -->
  <footer id="main-footer" class="no-print bg-primary text-white mt-16 islamic-pattern">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-1 md:grid-cols-3 gap-8">
      <div>
        <div class="flex items-center gap-3 mb-3">
          <div class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center"><i data-lucide="book-open-check" class="w-5 h-5 text-white"></i></div>
          <span id="footer-school-name" class="font-heading font-bold text-lg"><?= $sEsc('school_name') ?></span>
        </div>
        <p id="footer-tagline" class="text-white/80 text-sm leading-relaxed mb-4"><?= $sEsc('tagline') ?></p>
      </div>
      <div>
        <h4 class="font-heading font-bold text-sm uppercase tracking-wider text-white/90 mb-3">Tautan Cepat</h4>
        <ul class="space-y-2 text-sm text-white/80">
          <li><a href="#profil" onclick="navigate('profil');return false;" class="hover:text-white">Profil Sekolah</a></li>
          <li><a href="#ppdb" onclick="navigate('ppdb');return false;" class="hover:text-white">Informasi & Jadwal PPDB</a></li>
          <li><a href="#persyaratan" onclick="navigate('persyaratan');return false;" class="hover:text-white">Persyaratan Dokumen</a></li>
          <li><a href="#daftar" onclick="navigate('daftar');return false;" class="hover:text-white">Formulir Pendaftaran</a></li>
          <li><a href="#status" onclick="navigate('status');return false;" class="hover:text-white">Cek Status Pendaftaran</a></li>
        </ul>
      </div>
      <div>
        <h4 class="font-heading font-bold text-sm uppercase tracking-wider text-white/90 mb-3">Kontak Panitia PPDB</h4>
        <ul class="space-y-2.5 text-sm text-white/85">
          <li class="flex items-start gap-2.5"><i data-lucide="map-pin" class="w-4 h-4 mt-0.5 shrink-0"></i><span id="footer-address"><?= $sEsc('address') ?></span></li>
          <li class="flex items-center gap-2.5"><i data-lucide="phone" class="w-4 h-4 shrink-0"></i><span id="footer-phone"><?= $sEsc('phone') ?></span></li>
          <li class="flex items-center gap-2.5"><i data-lucide="mail" class="w-4 h-4 shrink-0"></i><span id="footer-email"><?= $sEsc('email') ?></span></li>
        </ul>
      </div>
    </div>
    <div class="border-t border-white/10 py-4 text-center text-xs text-white/70">
      &copy; <span id="footer-year"><?= date('Y') ?></span> <span id="footer-copy-name"><?= $sEsc('school_name') ?></span>. Portal PPDB Islamic Modern School.
    </div>
  </footer>

  <!-- Modal Container -->
  <div id="modal-root" class="no-print hidden fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4"></div>

<script>
const STATE = {
  route: 'beranda',
  csrfToken: '',
  isAdmin: false,
  settings: {},
  announcements: [],
  registeredCount: 0,
  adminTab: 'overview',
  registrations: [],
  adminFilter: 'ALL',
  adminSearch: '',
  formStep: 1,
  lastReceipt: null,
  charts: {},
};

const API = async (endpoint, opts = {}) => {
  const res = await fetch(`?api=${endpoint}`, opts);
  const data = await res.json();
  if (!res.ok || data.ok === false) {
    throw new Error(data.error || 'Terjadi kesalahan saat menghubungi server.');
  }
  return data;
};

const esc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));

function showToast(msg, type = 'success') {
  const c = document.getElementById('toast-container');
  const el = document.createElement('div');
  const color = type === 'error' ? 'bg-red-700' : type === 'info' ? 'bg-slate-800' : 'bg-primary';
  el.className = `${color} text-white px-4 py-3 rounded-xl shadow-lg text-sm flex items-start gap-2.5 fade-in`;
  el.innerHTML = `<span class="mt-0.5">${type === 'error' ? '⚠️' : '✓'}</span><span>${esc(msg)}</span>`;
  c.appendChild(el);
  setTimeout(() => el.remove(), 4200);
}

function toggleMobileMenu() {
  document.getElementById('mobile-menu').classList.toggle('hidden');
}

function applyThemeAndBrand() {
  const s = STATE.settings || {};
  const r = document.documentElement.style;
  if (s.theme_primary) r.setProperty('--primary', s.theme_primary);
  if (s.theme_secondary) r.setProperty('--secondary', s.theme_secondary);
  if (s.theme_accent) r.setProperty('--accent', s.theme_accent);
  if (s.theme_background) r.setProperty('--bg', s.theme_background);
  if (s.theme_text) r.setProperty('--text', s.theme_text);
  if (s.theme_muted) r.setProperty('--muted', s.theme_muted);

  document.title = `PPDB — ${s.school_name || 'SD Islam Modern'}`;
  document.getElementById('header-school-name').textContent = s.school_name || '';
  document.getElementById('footer-school-name').textContent = s.school_name || '';
  document.getElementById('footer-copy-name').textContent = s.school_name || '';
  document.getElementById('footer-tagline').textContent = s.tagline || '';
  document.getElementById('footer-address').textContent = s.address || '';
  document.getElementById('footer-phone').textContent = s.phone || '';
  document.getElementById('footer-email').textContent = s.email || '';

  const logoBox = document.getElementById('header-logo');
  if (s.logo_url) {
    logoBox.innerHTML = `<img src="${esc(s.logo_url)}" alt="Logo" class="w-full h-full object-cover bg-white">`;
  } else {
    logoBox.innerHTML = `<i data-lucide="book-open-check" class="w-5 h-5"></i>`;
  }
}

function statusBadge(status) {
  const map = {
    'Dibuka': 'bg-emerald-100 text-emerald-800 border-emerald-200',
    'Akan Dibuka': 'bg-amber-100 text-amber-800 border-amber-200',
    'Ditutup': 'bg-rose-100 text-rose-800 border-rose-200',
    'Menunggu Verifikasi': 'bg-amber-100 text-amber-800 border-amber-200',
    'Terverifikasi': 'bg-sky-100 text-sky-800 border-sky-200',
    'Perlu Perbaikan': 'bg-orange-100 text-orange-800 border-orange-200',
    'Diterima': 'bg-emerald-100 text-emerald-800 border-emerald-200',
    'Cadangan': 'bg-indigo-100 text-indigo-800 border-indigo-200',
    'Tidak Diterima': 'bg-rose-100 text-rose-800 border-rose-200',
  };
  return `<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border ${map[status] || 'bg-slate-100 text-slate-700'}">${esc(status)}</span>`;
}

function navigate(route) {
  STATE.route = route;
  window.location.hash = route;
  document.querySelectorAll('.nav-link').forEach(a => {
    a.classList.toggle('text-primary', a.dataset.nav === route);
    a.classList.toggle('font-bold', a.dataset.nav === route);
  });
  window.scrollTo({ top: 0, behavior: 'smooth' });
  render();
}

async function bootstrap() {
  try {
    const res = await API('bootstrap');
    STATE.csrfToken = res.csrf_token;
    STATE.isAdmin = res.is_admin;
    STATE.settings = res.settings;
    STATE.announcements = res.announcements || [];
    STATE.registeredCount = res.registered_count || 0;
    applyThemeAndBrand();
    const hash = (window.location.hash || '#beranda').replace('#', '');
    STATE.route = ['beranda','profil','ppdb','persyaratan','alur','pengumuman','daftar','status','admin'].includes(hash) ? hash : 'beranda';
    if (STATE.route === 'admin' && STATE.isAdmin) await loadAdminRegistrations();
    render();
  } catch (err) {
    showToast(err.message, 'error');
  }
}

function render() {
  const root = document.getElementById('app-root');
  if (STATE.route === 'beranda') root.innerHTML = viewHome();
  else if (STATE.route === 'profil') root.innerHTML = viewProfil();
  else if (STATE.route === 'ppdb') root.innerHTML = viewInfoPPDB();
  else if (STATE.route === 'persyaratan') root.innerHTML = viewPersyaratan();
  else if (STATE.route === 'alur') root.innerHTML = viewAlur();
  else if (STATE.route === 'pengumuman') root.innerHTML = viewPengumuman();
  else if (STATE.route === 'daftar') root.innerHTML = viewDaftar();
  else if (STATE.route === 'status') root.innerHTML = viewStatus();
  else if (STATE.route === 'admin') root.innerHTML = STATE.isAdmin ? viewAdminDashboard() : viewAdminLogin();
  lucide.createIcons();
  if (STATE.route === 'admin' && STATE.isAdmin && STATE.adminTab === 'overview') {
    setTimeout(renderAdminCharts, 50);
  }
}

// =====================================================================
// PUBLIC VIEWS
// =====================================================================
function viewHome() {
  const s = STATE.settings;
  const missions = (s.mission || '').split('\n').filter(Boolean);
  const waLink = `https://wa.me/${(s.whatsapp || '').replace(/\D/g,'')}`;
  return `
    <!-- Hero -->
    <section class="relative overflow-hidden bg-primary text-white islamic-pattern">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-22 grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
        <div class="lg:col-span-7 space-y-6 fade-in">
          <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 border border-white/20 text-xs font-semibold">
            <span class="w-2 h-2 rounded-full ${s.ppdb_status==='Dibuka'?'bg-emerald-300':s.ppdb_status==='Akan Dibuka'?'bg-amber-300':'bg-rose-300'}"></span>
            PPDB ${esc(s.academic_year)} • Status: ${esc(s.ppdb_status)}
          </div>
          <h1 class="font-heading font-extrabold text-3xl sm:text-5xl leading-[1.14] tracking-tight">
            ${esc(s.tagline || 'Membentuk Generasi Qurani, Cerdas, dan Berakhlak Mulia')}
          </h1>
          <p class="text-white/85 text-base sm:text-lg leading-relaxed max-w-2xl">
            Daftarkan putra-putri Anda di <strong>${esc(s.school_name)}</strong> secara online tanpa membuat akun. Proses cepat, transparan, dan terpantau langsung dengan Nomor Registrasi.
          </p>
          <div class="flex flex-wrap gap-3 pt-1">
            <button onclick="navigate('daftar')" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl font-semibold text-sm btn-accent shadow-lg">
              <i data-lucide="file-pen-line" class="w-4 h-4"></i> Daftar Sekarang
            </button>
            <button onclick="navigate('status')" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl font-semibold text-sm bg-white/12 hover:bg-white/20 border border-white/25 transition">
              <i data-lucide="search-check" class="w-4 h-4"></i> Cek Status Pendaftaran
            </button>
          </div>
        </div>
        <div class="lg:col-span-5 fade-in">
          <div class="rounded-3xl bg-white/10 border border-white/20 p-6 backdrop-blur-xs space-y-5">
            <div class="flex items-center justify-between border-b border-white/15 pb-4">
              <div>
                <div class="text-xs uppercase tracking-wider text-white/70">Tahun Ajaran</div>
                <div class="font-heading font-bold text-2xl">${esc(s.academic_year)}</div>
              </div>
              <div class="w-12 h-12 rounded-2xl bg-accent/25 border border-accent/40 flex items-center justify-center">
                <i data-lucide="graduation-cap" class="w-6 h-6 text-white"></i>
              </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
              <div class="rounded-2xl bg-white/10 p-4">
                <div class="text-xs text-white/75">Kuota Siswa</div>
                <div class="font-heading font-bold text-2xl mt-1">${esc(s.quota)}</div>
              </div>
              <div class="rounded-2xl bg-white/10 p-4">
                <div class="text-xs text-white/75">Pendaftar Masuk</div>
                <div class="font-heading font-bold text-2xl mt-1">${STATE.registeredCount}</div>
              </div>
            </div>
            <div class="rounded-2xl bg-secondary text-[#26352E] p-4 flex items-center justify-between gap-3">
              <div>
                <div class="text-xs font-medium text-slate-600">Biaya Pendaftaran</div>
                <div class="font-heading font-bold text-lg text-primary">${esc(s.registration_fee)}</div>
              </div>
              <a href="${waLink}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-primary text-white text-xs font-semibold">
                <i data-lucide="message-circle" class="w-3.5 h-3.5"></i> Tanya Panitia
              </a>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Sambutan Kepala Sekolah -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
        <div class="lg:col-span-4">
          <div class="card-soft p-6 bg-secondary/40 text-center space-y-3">
            <div class="w-24 h-24 mx-auto rounded-full bg-primary text-white flex items-center justify-center shadow-md">
              <i data-lucide="user-round" class="w-11 h-11"></i>
            </div>
            <div class="font-heading font-bold text-lg text-primary">${esc(s.principal_name)}</div>
            <div class="text-xs font-semibold uppercase tracking-wider text-accent">${esc(s.principal_title || 'Kepala Sekolah')}</div>
          </div>
        </div>
        <div class="lg:col-span-8 space-y-4">
          <div class="text-xs font-bold uppercase tracking-widest text-accent">Sambutan Kepala Sekolah</div>
          <h2 class="font-heading font-bold text-2xl sm:text-3xl text-primary">Selamat Datang di ${esc(s.school_name)}</h2>
          <p class="text-slate-600 leading-relaxed whitespace-pre-line">${esc(s.principal_greeting)}</p>
          <button onclick="navigate('profil')" class="inline-flex items-center gap-1.5 text-sm font-semibold text-primary hover:underline">
            Baca Profil Lengkap <i data-lucide="arrow-right" class="w-4 h-4"></i>
          </button>
        </div>
      </div>
    </section>

    <!-- Visi & Misi -->
    <section class="bg-muted py-16">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="card-soft p-8 space-y-3">
          <div class="w-10 h-10 rounded-xl bg-secondary text-primary flex items-center justify-center"><i data-lucide="compass" class="w-5 h-5"></i></div>
          <h3 class="font-heading font-bold text-xl text-primary">Visi Sekolah</h3>
          <p class="text-slate-600 leading-relaxed">${esc(s.vision)}</p>
        </div>
        <div class="card-soft p-8 space-y-3">
          <div class="w-10 h-10 rounded-xl bg-secondary text-primary flex items-center justify-center"><i data-lucide="target" class="w-5 h-5"></i></div>
          <h3 class="font-heading font-bold text-xl text-primary">Misi Sekolah</h3>
          <ul class="space-y-2 text-slate-600 text-sm">
            ${missions.map(m => `<li class="flex items-start gap-2.5"><i data-lucide="check-circle-2" class="w-4 h-4 text-accent mt-0.5 shrink-0"></i><span>${esc(m)}</span></li>`).join('')}
          </ul>
        </div>
      </div>
    </section>

    <!-- Keunggulan & Program -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
      <div class="text-center max-w-2xl mx-auto mb-10">
        <div class="text-xs font-bold uppercase tracking-widest text-accent">Program Unggulan</div>
        <h2 class="font-heading font-bold text-2xl sm:text-3xl text-primary mt-1">Pendidikan Seimbang Dunia & Akhirat</h2>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        ${[
          ['book-marked','Tahfidz & Tahsin','Target hafalan terstruktur Juz 30 & pilihan dengan bimbingan intensif.'],
          ['sparkles','Pembiasaan Adab','Membangun karakter jujur, santun, mandiri, dan peduli sejak kelas awal.'],
          ['laptop','Literasi Digital','Pengenalan teknologi kreatif dan logika berpikir komputasional ramah anak.'],
          ['globe','Bilingual Dasar','Penguatan kosakata Bahasa Arab dan Bahasa Inggris secara menyenangkan.']
        ].map(([icon,title,desc]) => `
          <div class="card-soft p-6 hover:-translate-y-1 transition">
            <div class="w-11 h-11 rounded-2xl bg-muted text-primary flex items-center justify-center mb-4"><i data-lucide="${icon}" class="w-5 h-5"></i></div>
            <h3 class="font-heading font-bold text-base text-primary mb-1.5">${title}</h3>
            <p class="text-sm text-slate-600 leading-relaxed">${desc}</p>
          </div>
        `).join('')}
      </div>
    </section>

    <!-- Jadwal PPDB -->
    <section class="bg-secondary/35 py-16">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
          <div>
            <div class="text-xs font-bold uppercase tracking-widest text-accent">Timeline</div>
            <h2 class="font-heading font-bold text-2xl sm:text-3xl text-primary mt-1">Jadwal PPDB ${esc(s.academic_year)}</h2>
          </div>
          <button onclick="navigate('ppdb')" class="text-sm font-semibold text-primary inline-flex items-center gap-1 hover:underline">Detail Informasi PPDB <i data-lucide="chevron-right" class="w-4 h-4"></i></button>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
          ${(s.schedules || []).map((sch, idx) => `
            <div class="card-soft p-5 border-t-4 border-accent">
              <div class="text-xs font-bold text-accent mb-1">TAHAP ${idx+1}</div>
              <div class="font-heading font-bold text-primary text-sm">${esc(sch.label)}</div>
              <div class="text-xs font-semibold text-slate-700 mt-2">${esc(sch.period)}</div>
              <div class="text-xs text-slate-500 mt-1">${esc(sch.note || '')}</div>
            </div>
          `).join('')}
        </div>
      </div>
    </section>

    <!-- FAQ -->
    <section class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
      <div class="text-center mb-8">
        <div class="text-xs font-bold uppercase tracking-widest text-accent">FAQ</div>
        <h2 class="font-heading font-bold text-2xl sm:text-3xl text-primary mt-1">Pertanyaan yang Sering Diajukan</h2>
      </div>
      <div class="space-y-3">
        ${(s.faqs || []).map((f, i) => `
          <details class="card-soft p-5 group" ${i===0?'open':''}>
            <summary class="font-heading font-semibold text-primary cursor-pointer flex items-center justify-between gap-4 list-none">
              <span>${esc(f.q)}</span>
              <i data-lucide="chevron-down" class="w-4 h-4 shrink-0 transition group-open:rotate-180"></i>
            </summary>
            <p class="text-sm text-slate-600 mt-3 leading-relaxed">${esc(f.a)}</p>
          </details>
        `).join('')}
      </div>
    </section>
  `;
}

function viewProfil() {
  const s = STATE.settings;
  const missions = (s.mission || '').split('\n').filter(Boolean);
  return `
    <section class="bg-primary text-white py-12 islamic-pattern">
      <div class="max-w-5xl mx-auto px-4 sm:px-6">
        <div class="text-xs uppercase tracking-widest text-accent font-bold">Profil Sekolah</div>
        <h1 class="font-heading font-extrabold text-3xl sm:text-4xl mt-1">${esc(s.school_name)}</h1>
      </div>
    </section>
    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-12 space-y-8">
      <div class="card-soft p-8 space-y-3">
        <h2 class="font-heading font-bold text-xl text-primary">Sejarah Singkat</h2>
        <p class="text-slate-600 leading-relaxed">${esc(s.history)}</p>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="card-soft p-6 space-y-2"><h3 class="font-heading font-bold text-lg text-primary">Visi</h3><p class="text-sm text-slate-600">${esc(s.vision)}</p></div>
        <div class="card-soft p-6 space-y-2"><h3 class="font-heading font-bold text-lg text-primary">Misi</h3><ul class="space-y-1.5 text-sm text-slate-600">${missions.map(m=>`<li>• ${esc(m)}</li>`).join('')}</ul></div>
      </div>
      <div class="card-soft p-8 space-y-4">
        <h2 class="font-heading font-bold text-xl text-primary">Fasilitas & Lingkungan Belajar</h2>
        <div class="grid grid-cols-2 md:grid-cols-3 gap-3 text-sm">
          ${['Ruang Kelas Ber-AC & Proyektor','Masjid & Mushola Sekolah','Perpustakaan Ramah Anak','Laboratorium Komputer','Area Bermain Edukatif','UKS & Kantin Sehat'].map(x => `<div class="p-3.5 rounded-xl bg-muted font-medium text-primary flex items-center gap-2"><i data-lucide="check" class="w-4 h-4 text-accent"></i>${x}</div>`).join('')}
        </div>
      </div>
    </div>
  `;
}

function viewInfoPPDB() {
  const s = STATE.settings;
  return `
    <section class="bg-primary text-white py-12 islamic-pattern">
      <div class="max-w-5xl mx-auto px-4 sm:px-6 flex flex-wrap items-center justify-between gap-4">
        <div>
          <div class="text-xs uppercase tracking-widest text-accent font-bold">Informasi Penerimaan</div>
          <h1 class="font-heading font-extrabold text-3xl mt-1">PPDB Tahun Ajaran ${esc(s.academic_year)}</h1>
        </div>
        ${statusBadge(s.ppdb_status)}
      </div>
    </section>
    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-12 space-y-8">
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <div class="card-soft p-6"><div class="text-xs text-slate-500">Status Pendaftaran</div><div class="mt-2">${statusBadge(s.ppdb_status)}</div></div>
        <div class="card-soft p-6"><div class="text-xs text-slate-500">Kuota Penerimaan</div><div class="font-heading font-bold text-2xl text-primary mt-1">${esc(s.quota)} Siswa</div></div>
        <div class="card-soft p-6"><div class="text-xs text-slate-500">Biaya Pendaftaran</div><div class="font-heading font-bold text-2xl text-primary mt-1">${esc(s.registration_fee)}</div></div>
      </div>
      <div class="card-soft p-8 space-y-4">
        <h2 class="font-heading font-bold text-xl text-primary">Ketentuan Seleksi</h2>
        <ul class="space-y-2.5 text-sm text-slate-600">
          ${(s.selection_rules || []).map(r => `<li class="flex items-start gap-2.5"><i data-lucide="shield-check" class="w-4 h-4 text-accent mt-0.5 shrink-0"></i><span>${esc(r)}</span></li>`).join('')}
        </ul>
      </div>
      <div class="flex flex-wrap gap-3">
        <button onclick="navigate('daftar')" class="px-6 py-3 rounded-xl font-semibold text-sm btn-primary inline-flex items-center gap-2"><i data-lucide="user-plus" class="w-4 h-4"></i> Mulai Pendaftaran</button>
        <button onclick="navigate('persyaratan')" class="px-6 py-3 rounded-xl font-semibold text-sm border border-black/10 hover:bg-muted">Lihat Persyaratan Dokumen</button>
      </div>
    </div>
  `;
}

function viewPersyaratan() {
  const docs = [
    ['Akta Kelahiran', 'Wajib', 'Scan/foto asli yang jelas terbaca (JPG, JPEG, PDF maks. 5 MB).'],
    ['Kartu Keluarga (KK)', 'Wajib', 'Pastikan NIK calon siswa dan orang tua terlihat jelas.'],
    ['KTP Ayah', 'Wajib', 'Scan/foto KTP ayah kandung atau wali resmi.'],
    ['KTP Ibu', 'Wajib', 'Scan/foto KTP ibu kandung.'],
    ['Pas Foto Calon Siswa', 'Wajib', 'Latar belakang polos, rapi, dan terbaru.'],
    ['Ijazah / SKL TK / RA', 'Opsional', 'Bila sudah diterbitkan oleh sekolah asal (tidak mewajibkan ijazah SD).'],
  ];
  return `
    <section class="bg-primary text-white py-12 islamic-pattern">
      <div class="max-w-5xl mx-auto px-4 sm:px-6">
        <div class="text-xs uppercase tracking-widest text-accent font-bold">Persyaratan Dokumen</div>
        <h1 class="font-heading font-extrabold text-3xl mt-1">Dokumen Pendaftaran Kelas 1 SD</h1>
      </div>
    </section>
    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-12 space-y-6">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        ${docs.map(([name,req,desc]) => `
          <div class="card-soft p-5 flex items-start gap-4">
            <div class="w-10 h-10 rounded-xl bg-muted text-primary flex items-center justify-center shrink-0"><i data-lucide="file-text" class="w-5 h-5"></i></div>
            <div>
              <div class="flex items-center gap-2"><span class="font-heading font-bold text-primary">${name}</span><span class="text-[11px] font-semibold px-2 py-0.5 rounded-full ${req==='Wajib'?'bg-emerald-100 text-emerald-800':'bg-slate-100 text-slate-600'}">${req}</span></div>
              <p class="text-xs text-slate-600 mt-1">${desc}</p>
            </div>
          </div>
        `).join('')}
      </div>
      <div class="pt-4">
        <button onclick="navigate('daftar')" class="px-6 py-3.5 rounded-xl font-semibold text-sm btn-primary inline-flex items-center gap-2">
          <i data-lucide="arrow-right-circle" class="w-4 h-4"></i> Siapkan Dokumen & Mulai Daftar
        </button>
      </div>
    </div>
  `;
}

function viewAlur() {
  const steps = [
    ['1','Membuka Halaman PPDB','Kunjungi portal resmi PPDB sekolah dari ponsel atau komputer.'],
    ['2','Mengisi Formulir','Lengkapi data calon siswa, orang tua/wali, dan pendidikan asal TK/RA/PAUD.'],
    ['3','Mengunggah Dokumen','Unggah Akta, KK, KTP Ayah & Ibu, Pas Foto, serta dokumen pendukung opsional.'],
    ['4','Memeriksa Data','Tinjau kembali seluruh isian untuk memastikan NIK dan nomor HP sudah benar.'],
    ['5','Mengirim Pendaftaran','Klik tombol Kirim Pendaftaran untuk menyimpan berkas secara aman.'],
    ['6','Mendapatkan Nomor Registrasi','Simpan Nomor Registrasi & Kode Akses yang tampil di bukti pendaftaran.'],
    ['7','Menunggu Verifikasi','Panitia memeriksa kelengkapan berkas dan validitas dokumen Anda.'],
    ['8','Melihat Hasil Seleksi','Cek status verifikasi dan pengumuman hasil seleksi melalui portal PPDB.'],
  ];
  return `
    <section class="bg-primary text-white py-12 islamic-pattern">
      <div class="max-w-5xl mx-auto px-4 sm:px-6">
        <div class="text-xs uppercase tracking-widest text-accent font-bold">Alur Pendaftaran</div>
        <h1 class="font-heading font-extrabold text-3xl mt-1">8 Tahap Mudah Mendaftar Online</h1>
      </div>
    </section>
    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-12">
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        ${steps.map(([n,t,d]) => `
          <div class="card-soft p-6 relative overflow-hidden">
            <div class="w-9 h-9 rounded-full bg-primary text-white font-heading font-bold text-sm flex items-center justify-center mb-4">${n}</div>
            <h3 class="font-heading font-bold text-primary text-sm mb-1.5">${t}</h3>
            <p class="text-xs text-slate-600 leading-relaxed">${d}</p>
          </div>
        `).join('')}
      </div>
    </div>
  `;
}

function viewPengumuman() {
  return `
    <section class="bg-primary text-white py-12 islamic-pattern">
      <div class="max-w-5xl mx-auto px-4 sm:px-6">
        <div class="text-xs uppercase tracking-widest text-accent font-bold">Informasi & Pengumuman</div>
        <h1 class="font-heading font-extrabold text-3xl mt-1">Pengumuman Terbaru</h1>
      </div>
    </section>
    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-12 space-y-6">
      <div class="card-soft p-6 bg-secondary/45 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h3 class="font-heading font-bold text-primary">Cek Hasil Seleksi Pribadi</h3>
          <p class="text-sm text-slate-600">Gunakan Nomor Registrasi dan Kode Akses untuk menjaga privasi data anak.</p>
        </div>
        <button onclick="navigate('status')" class="px-5 py-2.5 rounded-xl font-semibold text-sm btn-primary shrink-0">Buka Cek Status</button>
      </div>
      <div class="space-y-4">
        ${STATE.announcements.length ? STATE.announcements.map(a => `
          <article class="card-soft p-6 space-y-2">
            <div class="flex flex-wrap items-center gap-2 text-xs">
              <span class="px-2.5 py-0.5 rounded-full bg-muted text-primary font-semibold">${esc(a.category)}</span>
              <span class="text-slate-500">${esc(a.published_at)}</span>
            </div>
            <h3 class="font-heading font-bold text-lg text-primary">${esc(a.title)}</h3>
            <p class="text-sm text-slate-600 leading-relaxed whitespace-pre-line">${esc(a.content)}</p>
          </article>
        `).join('') : '<div class="card-soft p-8 text-center text-slate-500 text-sm">Belum ada pengumuman yang dipublikasikan.</div>'}
      </div>
    </div>
  `;
}

// =====================================================================
// MULTI-STEP REGISTRATION FORM (TANPA AKUN)
// =====================================================================
function viewDaftar() {
  const s = STATE.settings;
  if (s.ppdb_status !== 'Dibuka') {
    return `
      <div class="max-w-2xl mx-auto px-4 py-16">
        <div class="card-soft p-10 text-center space-y-4">
          <div class="w-16 h-16 rounded-2xl bg-rose-50 text-rose-700 mx-auto flex items-center justify-center"><i data-lucide="lock" class="w-8 h-8"></i></div>
          <h1 class="font-heading font-bold text-2xl text-primary">Pendaftaran Sedang ${esc(s.ppdb_status)}</h1>
          <p class="text-slate-600 text-sm leading-relaxed">Saat ini formulir PPDB tidak menerima pengiriman baru. Silakan cek halaman Informasi PPDB atau hubungi panitia untuk jadwal terbaru.</p>
          <div class="flex justify-center gap-3 pt-2">
            <button onclick="navigate('ppdb')" class="px-5 py-2.5 rounded-xl text-sm font-semibold btn-primary">Informasi PPDB</button>
            <button onclick="navigate('status')" class="px-5 py-2.5 rounded-xl text-sm font-semibold border border-black/10">Cek Status</button>
          </div>
        </div>
      </div>
    `;
  }

  if (STATE.lastReceipt) {
    const r = STATE.lastReceipt;
    return `
      <div class="max-w-2xl mx-auto px-4 py-12">
        <div class="card-soft print-box p-8 space-y-6">
          <div class="text-center space-y-2 border-b pb-5">
            <div class="w-14 h-14 rounded-full bg-emerald-100 text-emerald-700 mx-auto flex items-center justify-center"><i data-lucide="check-circle-2" class="w-8 h-8"></i></div>
            <h1 class="font-heading font-extrabold text-2xl text-primary">Pendaftaran Berhasil Dikirim!</h1>
            <p class="text-sm text-slate-600">Simpan baik-baik Nomor Registrasi dan Kode Akses berikut untuk memantau status seleksi.</p>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-muted p-5 rounded-2xl">
            <div><div class="text-xs text-slate-500">Nomor Registrasi</div><div class="font-heading font-extrabold text-xl text-primary tracking-wide">${esc(r.registration_no)}</div></div>
            <div><div class="text-xs text-slate-500">Kode Akses (Rahasia)</div><div class="font-heading font-extrabold text-xl text-accent tracking-widest">${esc(r.access_code)}</div></div>
            <div><div class="text-xs text-slate-500">Nama Calon Siswa</div><div class="font-semibold text-sm">${esc(r.student_name)}</div></div>
            <div><div class="text-xs text-slate-500">Asal TK/RA/PAUD</div><div class="font-semibold text-sm">${esc(r.origin_school)}</div></div>
          </div>
          <div class="flex flex-wrap gap-3 justify-center no-print">
            <button onclick="window.print()" class="px-5 py-2.5 rounded-xl text-sm font-semibold btn-primary inline-flex items-center gap-2"><i data-lucide="printer" class="w-4 h-4"></i> Cetak Bukti</button>
            <button onclick="STATE.lastReceipt=null; navigate('status');" class="px-5 py-2.5 rounded-xl text-sm font-semibold border border-black/10 hover:bg-muted">Cek Status Sekarang</button>
          </div>
        </div>
      </div>
    `;
  }

  return `
    <section class="bg-primary text-white py-10 islamic-pattern">
      <div class="max-w-4xl mx-auto px-4 sm:px-6">
        <div class="text-xs uppercase tracking-widest text-accent font-bold">Formulir Online • Tanpa Akun</div>
        <h1 class="font-heading font-extrabold text-2xl sm:text-3xl mt-1">Pendaftaran Peserta Didik Baru</h1>
      </div>
    </section>

    <div class="max-w-4xl mx-auto px-4 sm:px-6 py-10">
      <!-- Progress Bar -->
      <div class="grid grid-cols-4 gap-2 sm:gap-4 mb-8" id="step-indicator">
        ${[
          [1,'Data Siswa'],
          [2,'Orang Tua'],
          [3,'Pendidikan'],
          [4,'Dokumen']
        ].map(([n,lbl]) => `
          <div class="flex flex-col items-center gap-1.5" data-step-box="${n}">
            <div class="step-circle w-9 h-9 rounded-full flex items-center justify-center font-heading font-bold text-sm transition ${n===1?'bg-primary text-white':'bg-muted text-slate-500'}">${n}</div>
            <div class="text-[11px] sm:text-xs font-semibold text-center ${n===1?'text-primary':'text-slate-500'}">${lbl}</div>
          </div>
        `).join('')}
      </div>

      <form id="ppdb-form" onsubmit="submitRegistration(event)" class="card-soft p-6 sm:p-8 space-y-6">
        <!-- TAHAP 1 -->
        <div data-step="1" class="space-y-4">
          <h2 class="font-heading font-bold text-lg text-primary border-b pb-3">Tahap 1: Data Calon Siswa</h2>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2"><label class="text-xs font-semibold block mb-1">Nama Lengkap *</label><input name="student_name" required class="input-field" placeholder="Sesuai Akta Kelahiran"></div>
            <div><label class="text-xs font-semibold block mb-1">NIK (16 Digit) *</label><input name="student_nik" required maxlength="16" pattern="[0-9]{16}" class="input-field" placeholder="3320xxxxxxxxxxxx"></div>
            <div><label class="text-xs font-semibold block mb-1">NISN (Opsional)</label><input name="student_nisn" maxlength="10" class="input-field" placeholder="Jika sudah memiliki"></div>
            <div><label class="text-xs font-semibold block mb-1">Tempat Lahir *</label><input name="birth_place" required class="input-field"></div>
            <div><label class="text-xs font-semibold block mb-1">Tanggal Lahir *</label><input name="birth_date" type="date" required class="input-field"></div>
            <div><label class="text-xs font-semibold block mb-1">Jenis Kelamin *</label>
              <select name="gender" required class="input-field"><option value="">Pilih</option><option value="Laki-laki">Laki-laki</option><option value="Perempuan">Perempuan</option></select>
            </div>
            <div><label class="text-xs font-semibold block mb-1">Agama *</label><input name="religion" value="Islam" required class="input-field"></div>
            <div class="sm:col-span-2"><label class="text-xs font-semibold block mb-1">Alamat Lengkap *</label><textarea name="address" rows="2" required class="input-field" placeholder="Nama jalan, dusun, nomor rumah"></textarea></div>
            <div><label class="text-xs font-semibold block mb-1">RT / RW *</label><input name="rt_rw" required class="input-field" placeholder="002/004"></div>
            <div><label class="text-xs font-semibold block mb-1">Desa / Kelurahan *</label><input name="village" required class="input-field"></div>
            <div><label class="text-xs font-semibold block mb-1">Kecamatan *</label><input name="district" required class="input-field"></div>
            <div><label class="text-xs font-semibold block mb-1">Kabupaten / Kota *</label><input name="city" required class="input-field"></div>
            <div><label class="text-xs font-semibold block mb-1">Provinsi *</label><input name="province" required class="input-field" value="Jawa Tengah"></div>
            <div><label class="text-xs font-semibold block mb-1">Kode Pos *</label><input name="postal_code" required maxlength="5" pattern="[0-9]{5}" class="input-field"></div>
          </div>
        </div>

        <!-- TAHAP 2 -->
        <div data-step="2" class="hidden space-y-6">
          <h2 class="font-heading font-bold text-lg text-primary border-b pb-3">Tahap 2: Data Orang Tua / Wali</h2>
          <div class="space-y-3">
            <h3 class="font-heading font-bold text-sm text-primary">Data Ayah</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div><label class="text-xs font-semibold block mb-1">Nama Lengkap Ayah *</label><input name="father_name" required class="input-field"></div>
              <div><label class="text-xs font-semibold block mb-1">NIK Ayah (16 Digit) *</label><input name="father_nik" required maxlength="16" pattern="[0-9]{16}" class="input-field"></div>
              <div><label class="text-xs font-semibold block mb-1">Pendidikan Terakhir *</label><select name="father_education" required class="input-field"><option value="">Pilih</option><option>SD/MI</option><option>SMP/MTs</option><option>SMA/MA/SMK</option><option>D3</option><option>S1</option><option>S2</option><option>S3</option></select></div>
              <div><label class="text-xs font-semibold block mb-1">Pekerjaan *</label><input name="father_job" required class="input-field"></div>
              <div class="sm:col-span-2"><label class="text-xs font-semibold block mb-1">Nomor HP / WhatsApp Ayah *</label><input name="father_phone" required class="input-field" placeholder="081234567890"></div>
            </div>
          </div>
          <div class="space-y-3 pt-2 border-t">
            <h3 class="font-heading font-bold text-sm text-primary">Data Ibu</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div><label class="text-xs font-semibold block mb-1">Nama Lengkap Ibu *</label><input name="mother_name" required class="input-field"></div>
              <div><label class="text-xs font-semibold block mb-1">NIK Ibu (16 Digit) *</label><input name="mother_nik" required maxlength="16" pattern="[0-9]{16}" class="input-field"></div>
              <div><label class="text-xs font-semibold block mb-1">Pendidikan Terakhir *</label><select name="mother_education" required class="input-field"><option value="">Pilih</option><option>SD/MI</option><option>SMP/MTs</option><option>SMA/MA/SMK</option><option>D3</option><option>S1</option><option>S2</option><option>S3</option></select></div>
              <div><label class="text-xs font-semibold block mb-1">Pekerjaan *</label><input name="mother_job" required class="input-field"></div>
              <div class="sm:col-span-2"><label class="text-xs font-semibold block mb-1">Nomor HP / WhatsApp Ibu *</label><input name="mother_phone" required class="input-field" placeholder="081234567890"></div>
            </div>
          </div>
          <div class="space-y-3 pt-2 border-t">
            <h3 class="font-heading font-bold text-sm text-slate-600">Data Wali (Opsional)</h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
              <div><label class="text-xs font-semibold block mb-1">Nama Wali</label><input name="guardian_name" class="input-field"></div>
              <div><label class="text-xs font-semibold block mb-1">Hubungan</label><input name="guardian_relation" class="input-field" placeholder="Paman / Nenek"></div>
              <div><label class="text-xs font-semibold block mb-1">Nomor HP</label><input name="guardian_phone" class="input-field" placeholder="08..."></div>
            </div>
          </div>
        </div>

        <!-- TAHAP 3 -->
        <div data-step="3" class="hidden space-y-4">
          <h2 class="font-heading font-bold text-lg text-primary border-b pb-3">Tahap 3: Data Pendidikan Asal</h2>
          <p class="text-xs text-slate-500">Isi data TK/RA/PAUD asal calon siswa. Ijazah SD tidak diperlukan untuk pendaftar kelas 1 SD.</p>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2"><label class="text-xs font-semibold block mb-1">Asal TK / RA / PAUD *</label><input name="origin_school" required class="input-field" placeholder="Contoh: TK Islam Al-Hikmah"></div>
            <div><label class="text-xs font-semibold block mb-1">NPSN Sekolah Asal (Opsional)</label><input name="origin_npsn" class="input-field"></div>
            <div><label class="text-xs font-semibold block mb-1">Tahun Kelulusan *</label><input name="graduation_year" required value="2027" maxlength="4" class="input-field"></div>
            <div class="sm:col-span-2"><label class="text-xs font-semibold block mb-1">Alamat Sekolah Asal *</label><textarea name="origin_address" rows="2" required class="input-field"></textarea></div>
            <div class="sm:col-span-2"><label class="text-xs font-semibold block mb-1">Keterangan Tambahan (Opsional)</label><textarea name="education_notes" rows="2" class="input-field" placeholder="Prestasi, kebutuhan pendampingan khusus, atau informasi lainnya"></textarea></div>
          </div>
        </div>

        <!-- TAHAP 4 -->
        <div data-step="4" class="hidden space-y-4">
          <h2 class="font-heading font-bold text-lg text-primary border-b pb-3">Tahap 4: Upload Dokumen Persyaratan</h2>
          <p class="text-xs text-slate-500">Format yang diizinkan: <strong>JPG, JPEG, atau PDF</strong> (maks. 5 MB per file).</p>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            ${[
              ['akta','Akta Kelahiran *',true],
              ['kk','Kartu Keluarga *',true],
              ['ktp_ayah','KTP Ayah *',true],
              ['ktp_ibu','KTP Ibu *',true],
              ['pas_foto','Pas Foto Calon Siswa *',true],
              ['ijazah_tk','Ijazah/SKL TK (Opsional)',false],
            ].map(([name,label,req]) => `
              <div class="border border-dashed border-slate-300 rounded-xl p-4 bg-muted/40">
                <label class="text-xs font-bold text-primary block mb-2">${label}</label>
                <input type="file" name="${name}" ${req?'required':''} accept=".jpg,.jpeg,.pdf" onchange="previewFileLabel(this)" class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-primary file:text-white file:text-xs file:font-semibold hover:file:opacity-90">
                <div class="file-meta text-[11px] text-slate-500 mt-1.5">Belum ada file dipilih.</div>
              </div>
            `).join('')}
          </div>
        </div>

        <!-- Nav Buttons -->
        <div class="flex items-center justify-between pt-4 border-t">
          <button type="button" id="btn-prev" onclick="moveStep(-1)" class="hidden px-5 py-2.5 rounded-xl text-sm font-semibold border border-black/10 hover:bg-muted">Kembali</button>
          <div class="ml-auto flex gap-2">
            <button type="button" id="btn-next" onclick="moveStep(1)" class="px-6 py-2.5 rounded-xl text-sm font-semibold btn-primary">Lanjut</button>
            <button type="submit" id="btn-submit" class="hidden px-6 py-2.5 rounded-xl text-sm font-semibold btn-accent">Kirim Pendaftaran</button>
          </div>
        </div>
      </form>
    </div>
  `;
}

function previewFileLabel(input) {
  const box = input.parentElement.querySelector('.file-meta');
  if (!input.files || !input.files[0]) { box.textContent = 'Belum ada file dipilih.'; return; }
  const f = input.files[0];
  const ext = f.name.split('.').pop().toLowerCase();
  if (!['jpg','jpeg','pdf'].includes(ext)) {
    input.value = '';
    box.textContent = '❌ Format harus JPG, JPEG, atau PDF.';
    showToast('Format file harus JPG, JPEG, atau PDF.', 'error');
    return;
  }
  if (f.size > 5 * 1024 * 1024) {
    input.value = '';
    box.textContent = '❌ Ukuran melebihi 5 MB.';
    showToast('Ukuran maksimal file 5 MB.', 'error');
    return;
  }
  box.textContent = `✓ ${f.name} (${(f.size/1024).toFixed(0)} KB)`;
}

function moveStep(delta) {
  const form = document.getElementById('ppdb-form');
  if (delta > 0) {
    const currentDiv = form.querySelector(`[data-step="${STATE.formStep}"]`);
    const inputs = currentDiv.querySelectorAll('input, select, textarea');
    for (const inp of inputs) {
      if (!inp.checkValidity()) { inp.reportValidity(); return; }
    }
    if (STATE.formStep === 2) {
      const idPhone = /^(\+62|62|0)8[1-9][0-9]{6,11}$/;
      const fp = form.father_phone.value.replace(/[\s-]/g,'');
      const mp = form.mother_phone.value.replace(/[\s-]/g,'');
      if (!idPhone.test(fp)) { showToast('Format Nomor HP/WA Ayah harus format Indonesia (contoh: 081234567890).', 'error'); return; }
      if (!idPhone.test(mp)) { showToast('Format Nomor HP/WA Ibu harus format Indonesia (contoh: 081234567890).', 'error'); return; }
    }
  }
  STATE.formStep = Math.max(1, Math.min(4, STATE.formStep + delta));
  form.querySelectorAll('[data-step]').forEach(el => {
    el.classList.toggle('hidden', Number(el.dataset.step) !== STATE.formStep);
  });
  document.querySelectorAll('[data-step-box]').forEach(box => {
    const n = Number(box.dataset.stepBox);
    const circle = box.querySelector('.step-circle');
    circle.className = `step-circle w-9 h-9 rounded-full flex items-center justify-center font-heading font-bold text-sm transition ${n<=STATE.formStep?'bg-primary text-white':'bg-muted text-slate-500'}`;
  });
  document.getElementById('btn-prev').classList.toggle('hidden', STATE.formStep === 1);
  document.getElementById('btn-next').classList.toggle('hidden', STATE.formStep === 4);
  document.getElementById('btn-submit').classList.toggle('hidden', STATE.formStep !== 4);
  window.scrollTo({ top: 180, behavior: 'smooth' });
}

async function submitRegistration(e) {
  e.preventDefault();
  const btn = document.getElementById('btn-submit');
  btn.disabled = true;
  btn.textContent = 'Mengirim...';
  try {
    const fd = new FormData(e.target);
    fd.append('csrf_token', STATE.csrfToken);
    const res = await API('register', { method: 'POST', body: fd });
    STATE.lastReceipt = res.receipt;
    STATE.registeredCount++;
    STATE.formStep = 1;
    showToast('Pendaftaran berhasil! Simpan nomor registrasi Anda.');
    render();
  } catch (err) {
    showToast(err.message, 'error');
    btn.disabled = false;
    btn.textContent = 'Kirim Pendaftaran';
  }
}

// =====================================================================
// CEK STATUS PENDAFTARAN
// =====================================================================
function viewStatus() {
  return `
    <section class="bg-primary text-white py-12 islamic-pattern">
      <div class="max-w-3xl mx-auto px-4">
        <div class="text-xs uppercase tracking-widest text-accent font-bold">Pantau Pendaftaran</div>
        <h1 class="font-heading font-extrabold text-3xl mt-1">Cek Status & Hasil Seleksi</h1>
      </div>
    </section>
    <div class="max-w-3xl mx-auto px-4 py-12 space-y-6">
      <form onsubmit="checkStatusSubmit(event)" class="card-soft p-6 sm:p-8 space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div><label class="text-xs font-semibold block mb-1">Nomor Registrasi</label><input name="registration_no" required class="input-field uppercase" placeholder="PPDB-2026-0001"></div>
          <div><label class="text-xs font-semibold block mb-1">Kode Akses</label><input name="access_code" required class="input-field uppercase" placeholder="6 karakter"></div>
        </div>
        <button type="submit" class="px-6 py-3 rounded-xl text-sm font-semibold btn-primary inline-flex items-center gap-2"><i data-lucide="search" class="w-4 h-4"></i> Periksa Status</button>
      </form>
      <div id="status-result"></div>
    </div>
  `;
}

async function checkStatusSubmit(e) {
  e.preventDefault();
  const fd = new FormData(e.target);
  fd.append('csrf_token', STATE.csrfToken);
  const box = document.getElementById('status-result');
  try {
    const res = await API('check_status', { method: 'POST', body: fd });
    const r = res.result;
    box.innerHTML = `
      <div class="card-soft p-6 sm:p-8 space-y-4 fade-in">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b pb-4">
          <div>
            <div class="text-xs text-slate-500">Nomor Registrasi</div>
            <div class="font-heading font-extrabold text-xl text-primary">${esc(r.registration_no)}</div>
          </div>
          ${statusBadge(r.status)}
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
          <div><span class="text-slate-500 text-xs block">Nama Calon Siswa</span><strong>${esc(r.student_name)}</strong></div>
          <div><span class="text-slate-500 text-xs block">Asal TK/RA/PAUD</span><strong>${esc(r.origin_school)}</strong></div>
          <div><span class="text-slate-500 text-xs block">Jenis Kelamin</span><strong>${esc(r.gender)}</strong></div>
          <div><span class="text-slate-500 text-xs block">Dokumen Terunggah</span><strong>${esc(r.doc_count)} berkas</strong></div>
        </div>
        <div class="p-4 rounded-xl bg-muted text-sm text-slate-700">
          <div class="text-xs font-bold text-primary mb-1">Catatan Panitia:</div>
          ${esc(r.admin_note || '-')}
        </div>
      </div>
    `;
  } catch (err) {
    box.innerHTML = `<div class="card-soft p-6 text-rose-700 bg-rose-50 text-sm">${esc(err.message)}</div>`;
  }
}

// =====================================================================
// ADMIN LOGIN & DASHBOARD
// =====================================================================
function viewAdminLogin() {
  return `
    <div class="max-w-md mx-auto px-4 py-16">
      <form onsubmit="adminLoginSubmit(event)" class="card-soft p-8 space-y-5">
        <div class="text-center space-y-2">
          <div class="w-12 h-12 rounded-2xl bg-primary text-white mx-auto flex items-center justify-center"><i data-lucide="shield-check" class="w-6 h-6"></i></div>
          <h1 class="font-heading font-bold text-2xl text-primary">Login Administrator</h1>
          <p class="text-xs text-slate-500">Khusus panitia PPDB untuk mengelola pendaftar, pengumuman, dan identitas sekolah.</p>
        </div>
        <div><label class="text-xs font-semibold block mb-1">Username</label><input name="username" required class="input-field" value="admin"></div>
        <div><label class="text-xs font-semibold block mb-1">Password</label><input name="password" type="password" required class="input-field" placeholder="••••••••"></div>
        <button type="submit" class="w-full py-3 rounded-xl text-sm font-semibold btn-primary">Masuk Dashboard</button>
        <p class="text-[11px] text-center text-slate-400">Default awal: <code>admin</code> / <code>AdminPPDB2026!</code> (ubah di Pengaturan).</p>
      </form>
    </div>
  `;
}

async function adminLoginSubmit(e) {
  e.preventDefault();
  const fd = new FormData(e.target);
  fd.append('csrf_token', STATE.csrfToken);
  try {
    await API('admin_login', { method: 'POST', body: fd });
    STATE.isAdmin = true;
    await bootstrap();
    await loadAdminRegistrations();
    showToast('Selamat datang di Dashboard Admin.');
    render();
  } catch (err) {
    showToast(err.message, 'error');
  }
}

async function adminLogout() {
  await API('admin_logout');
  STATE.isAdmin = false;
  navigate('beranda');
}

async function loadAdminRegistrations() {
  const res = await API('admin_registrations');
  STATE.registrations = res.registrations || [];
  STATE.registeredCount = STATE.registrations.length;
}

function viewAdminDashboard() {
  const tabs = [
    ['overview','layout-dashboard','Ringkasan'],
    ['registrations','users','Pendaftar'],
    ['announcements','megaphone','Pengumuman'],
    ['settings','settings','Identitas & Tema'],
  ];
  return `
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
          <div class="text-xs font-bold uppercase tracking-widest text-accent">Dashboard Administrator</div>
          <h1 class="font-heading font-extrabold text-2xl text-primary">${esc(STATE.settings.school_name)}</h1>
        </div>
        <div class="flex items-center gap-2">
          ${statusBadge(STATE.settings.ppdb_status)}
          <button onclick="adminLogout()" class="px-4 py-2 rounded-xl text-xs font-semibold border border-black/10 hover:bg-muted inline-flex items-center gap-1.5"><i data-lucide="log-out" class="w-3.5 h-3.5"></i> Keluar</button>
        </div>
      </div>

      <div class="flex flex-wrap gap-2 border-b pb-3">
        ${tabs.map(([id,icon,lbl]) => `
          <button onclick="STATE.adminTab='${id}'; render();" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold transition ${STATE.adminTab===id?'bg-primary text-white':'bg-muted text-slate-700 hover:bg-slate-200'}">
            <i data-lucide="${icon}" class="w-4 h-4"></i> ${lbl}
          </button>
        `).join('')}
      </div>

      ${STATE.adminTab === 'overview' ? adminOverviewHTML() : ''}
      ${STATE.adminTab === 'registrations' ? adminRegistrationsHTML() : ''}
      ${STATE.adminTab === 'announcements' ? adminAnnouncementsHTML() : ''}
      ${STATE.adminTab === 'settings' ? adminSettingsHTML() : ''}
    </div>
  `;
}

function adminOverviewHTML() {
  const regs = STATE.registrations;
  const count = (st) => regs.filter(r => r.status === st).length;
  const quotaLeft = Math.max(0, (STATE.settings.quota || 0) - count('Diterima'));
  return `
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
      ${[
        ['Total Pendaftar', regs.length, 'text-primary'],
        ['Menunggu', count('Menunggu Verifikasi'), 'text-amber-700'],
        ['Terverifikasi', count('Terverifikasi'), 'text-sky-700'],
        ['Diterima', count('Diterima'), 'text-emerald-700'],
        ['Sisa Kuota', quotaLeft, 'text-accent'],
      ].map(([lbl,val,cls]) => `<div class="card-soft p-5"><div class="text-xs text-slate-500">${lbl}</div><div class="font-heading font-extrabold text-2xl mt-1 ${cls}">${val}</div></div>`).join('')}
    </div>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <div class="card-soft p-6"><h3 class="font-heading font-bold text-sm text-primary mb-4">Distribusi Status Pendaftaran</h3><canvas id="chart-status" height="220"></canvas></div>
      <div class="card-soft p-6"><h3 class="font-heading font-bold text-sm text-primary mb-4">Komposisi Jenis Kelamin</h3><canvas id="chart-gender" height="220"></canvas></div>
    </div>
  `;
}

function renderAdminCharts() {
  const c1 = document.getElementById('chart-status');
  const c2 = document.getElementById('chart-gender');
  if (!c1 || !c2 || typeof Chart === 'undefined') return;
  Object.values(STATE.charts).forEach(ch => ch?.destroy?.());
  const regs = STATE.registrations;
  const statuses = ['Menunggu Verifikasi','Terverifikasi','Perlu Perbaikan','Diterima','Cadangan','Tidak Diterima'];
  STATE.charts.status = new Chart(c1, {
    type: 'bar',
    data: {
      labels: statuses,
      datasets: [{ label: 'Jumlah', data: statuses.map(st => regs.filter(r => r.status === st).length), backgroundColor: STATE.settings.theme_primary || '#174C3C', borderRadius: 8 }]
    },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
  });
  const male = regs.filter(r => r.data?.gender === 'Laki-laki').length;
  const female = regs.filter(r => r.data?.gender === 'Perempuan').length;
  STATE.charts.gender = new Chart(c2, {
    type: 'doughnut',
    data: {
      labels: ['Laki-laki', 'Perempuan'],
      datasets: [{ data: [male, female], backgroundColor: [STATE.settings.theme_primary || '#174C3C', STATE.settings.theme_accent || '#C6A45A'] }]
    }
  });
}

function adminRegistrationsHTML() {
  const filtered = STATE.registrations.filter(r => {
    const okStatus = STATE.adminFilter === 'ALL' || r.status === STATE.adminFilter;
    const q = STATE.adminSearch.toLowerCase();
    const okSearch = !q || r.registration_no.toLowerCase().includes(q) || (r.data?.student_name || '').toLowerCase().includes(q);
    return okStatus && okSearch;
  });
  return `
    <div class="space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2">
          <input value="${esc(STATE.adminSearch)}" oninput="STATE.adminSearch=this.value; render();" class="input-field w-64" placeholder="Cari nama / no. registrasi...">
          <select onchange="STATE.adminFilter=this.value; render();" class="input-field w-48">
            <option value="ALL">Semua Status</option>
            ${['Menunggu Verifikasi','Terverifikasi','Perlu Perbaikan','Diterima','Cadangan','Tidak Diterima'].map(s=>`<option value="${s}" ${STATE.adminFilter===s?'selected':''}>${s}</option>`).join('')}
          </select>
        </div>
        <a href="?api=admin_export_csv" class="px-4 py-2.5 rounded-xl text-xs font-semibold btn-primary inline-flex items-center gap-1.5"><i data-lucide="download" class="w-4 h-4"></i> Ekspor CSV</a>
      </div>
      <div class="card-soft overflow-x-auto">
        <table class="w-full text-sm text-left">
          <thead class="bg-muted text-xs uppercase text-slate-600">
            <tr><th class="p-4">No. Registrasi</th><th class="p-4">Nama Siswa</th><th class="p-4">Asal TK/RA</th><th class="p-4">HP Ayah</th><th class="p-4">Status</th><th class="p-4 text-right">Aksi</th></tr>
          </thead>
          <tbody class="divide-y">
            ${filtered.length ? filtered.map(r => `
              <tr class="hover:bg-muted/40">
                <td class="p-4 font-mono text-xs font-bold text-primary">${esc(r.registration_no)}</td>
                <td class="p-4 font-semibold">${esc(r.data?.student_name)}</td>
                <td class="p-4 text-slate-600">${esc(r.data?.origin_school)}</td>
                <td class="p-4 text-slate-600">${esc(r.data?.father_phone)}</td>
                <td class="p-4">${statusBadge(r.status)}</td>
                <td class="p-4 text-right"><button onclick="openRegDetail('${esc(r.registration_no)}')" class="px-3 py-1.5 rounded-lg bg-primary text-white text-xs font-semibold">Periksa</button></td>
              </tr>
            `).join('') : `<tr><td colspan="6" class="p-8 text-center text-slate-500">Belum ada data pendaftar yang cocok.</td></tr>`}
          </tbody>
        </table>
      </div>
    </div>
  `;
}

function openRegDetail(regNo) {
  const r = STATE.registrations.find(x => x.registration_no === regNo);
  if (!r) return;
  const d = r.data || {};
  const m = document.getElementById('modal-root');
  m.classList.remove('hidden');
  m.innerHTML = `
    <div class="bg-white rounded-2xl max-w-3xl w-full max-h-[90vh] overflow-y-auto p-6 space-y-5 shadow-2xl">
      <div class="flex items-center justify-between border-b pb-3">
        <div><div class="text-xs text-slate-500">Detail Pendaftar • Kode Akses: <strong>${esc(r.access_code)}</strong></div><h3 class="font-heading font-bold text-xl text-primary">${esc(r.registration_no)} — ${esc(d.student_name)}</h3></div>
        <button onclick="closeModal()" class="p-2 rounded-lg hover:bg-muted"><i data-lucide="x" class="w-5 h-5"></i></button>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs bg-muted/60 p-4 rounded-xl">
        <div><strong>NIK Siswa:</strong> ${esc(d.student_nik)}</div><div><strong>NISN:</strong> ${esc(d.student_nisn || '-')}</div>
        <div><strong>TTL:</strong> ${esc(d.birth_place)}, ${esc(d.birth_date)}</div><div><strong>Jenis Kelamin:</strong> ${esc(d.gender)}</div>
        <div class="sm:col-span-2"><strong>Alamat:</strong> ${esc(d.address)}, RT/RW ${esc(d.rt_rw)}, ${esc(d.village)}, ${esc(d.district)}, ${esc(d.city)}, ${esc(d.province)} ${esc(d.postal_code)}</div>
        <div><strong>Ayah:</strong> ${esc(d.father_name)} (${esc(d.father_phone)})</div><div><strong>Ibu:</strong> ${esc(d.mother_name)} (${esc(d.mother_phone)})</div>
        <div class="sm:col-span-2"><strong>Asal TK/RA/PAUD:</strong> ${esc(d.origin_school)} (${esc(d.graduation_year)})</div>
      </div>
      <div>
        <h4 class="font-heading font-bold text-sm text-primary mb-2">Dokumen Terunggah</h4>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
          ${(r.documents || []).map(doc => `
            <div class="border rounded-xl p-3 flex items-center justify-between gap-2 text-xs">
              <div class="truncate"><strong>${esc(doc.label)}</strong><div class="text-slate-500 truncate">${esc(doc.original_name)}</div></div>
              <div class="flex gap-1 shrink-0">
                <a href="?api=download_doc&file=${encodeURIComponent(doc.stored_name)}" target="_blank" class="px-2.5 py-1 rounded-lg bg-primary text-white">Lihat</a>
                ${doc.drive_url ? `<a href="${esc(doc.drive_url)}" target="_blank" class="px-2.5 py-1 rounded-lg bg-accent text-white">Drive</a>` : ''}
              </div>
            </div>
          `).join('')}
        </div>
      </div>
      <form onsubmit="saveRegStatus(event, '${esc(r.registration_no)}')" class="space-y-3 border-t pt-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div><label class="text-xs font-semibold block mb-1">Status Verifikasi / Seleksi</label>
            <select name="status" class="input-field">
              ${['Menunggu Verifikasi','Terverifikasi','Perlu Perbaikan','Diterima','Cadangan','Tidak Diterima'].map(s=>`<option value="${s}" ${r.status===s?'selected':''}>${s}</option>`).join('')}
            </select>
          </div>
          <div><label class="text-xs font-semibold block mb-1">Catatan untuk Orang Tua</label><input name="admin_note" value="${esc(r.admin_note)}" class="input-field"></div>
        </div>
        <div class="flex items-center justify-between pt-2">
          <button type="button" onclick="deleteReg('${esc(r.registration_no)}')" class="px-4 py-2 rounded-xl text-xs font-semibold text-rose-700 hover:bg-rose-50">Hapus Data</button>
          <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-semibold btn-primary">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  `;
  lucide.createIcons();
}

function closeModal() { document.getElementById('modal-root').classList.add('hidden'); }

async function saveRegStatus(e, regNo) {
  e.preventDefault();
  const fd = new FormData(e.target);
  fd.append('registration_no', regNo);
  fd.append('csrf_token', STATE.csrfToken);
  try {
    await API('admin_update_registration', { method: 'POST', body: fd });
    await loadAdminRegistrations();
    closeModal();
    showToast('Status pendaftar berhasil diperbarui.');
    render();
  } catch (err) { showToast(err.message, 'error'); }
}

async function deleteReg(regNo) {
  if (!confirm(`Hapus permanen data ${regNo}?`)) return;
  const fd = new FormData();
  fd.append('registration_no', regNo);
  fd.append('csrf_token', STATE.csrfToken);
  try {
    await API('admin_delete_registration', { method: 'POST', body: fd });
    await loadAdminRegistrations();
    closeModal();
    showToast('Data pendaftar dihapus.');
    render();
  } catch (err) { showToast(err.message, 'error'); }
}

function adminAnnouncementsHTML() {
  return `
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
      <form onsubmit="saveAnnouncement(event)" class="lg:col-span-5 card-soft p-6 space-y-4 h-fit">
        <h3 class="font-heading font-bold text-primary">Tambah Pengumuman</h3>
        <div><label class="text-xs font-semibold block mb-1">Judul</label><input name="title" required class="input-field"></div>
        <div class="grid grid-cols-2 gap-3">
          <div><label class="text-xs font-semibold block mb-1">Kategori</label><select name="category" class="input-field"><option>Informasi PPDB</option><option>Jadwal</option><option>Pengumuman</option><option>Hasil Seleksi</option></select></div>
          <div><label class="text-xs font-semibold block mb-1">Tanggal</label><input name="published_at" type="date" value="${new Date().toISOString().slice(0,10)}" class="input-field"></div>
        </div>
        <div><label class="text-xs font-semibold block mb-1">Isi Pengumuman</label><textarea name="content" rows="4" required class="input-field"></textarea></div>
        <label class="flex items-center gap-2 text-xs font-medium"><input type="checkbox" name="is_published" value="1" checked> Publikasikan langsung</label>
        <button type="submit" class="w-full py-2.5 rounded-xl text-xs font-semibold btn-primary">Simpan Pengumuman</button>
      </form>
      <div class="lg:col-span-7 space-y-3">
        ${STATE.announcements.map(a => `
          <div class="card-soft p-5 flex items-start justify-between gap-4">
            <div>
              <div class="text-[11px] font-semibold text-accent">${esc(a.category)} • ${esc(a.published_at)}</div>
              <div class="font-heading font-bold text-primary mt-0.5">${esc(a.title)}</div>
              <p class="text-xs text-slate-600 mt-1">${esc(a.content)}</p>
            </div>
            <button onclick="deleteAnnouncement('${esc(a.id)}')" class="text-rose-600 hover:bg-rose-50 p-2 rounded-lg shrink-0"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
          </div>
        `).join('')}
      </div>
    </div>
  `;
}

async function saveAnnouncement(e) {
  e.preventDefault();
  const fd = new FormData(e.target);
  fd.append('csrf_token', STATE.csrfToken);
  try {
    const res = await API('admin_save_announcement', { method: 'POST', body: fd });
    STATE.announcements = res.announcements;
    showToast('Pengumuman berhasil disimpan.');
    render();
  } catch (err) { showToast(err.message, 'error'); }
}

async function deleteAnnouncement(id) {
  if (!confirm('Hapus pengumuman ini?')) return;
  const fd = new FormData();
  fd.append('id', id);
  fd.append('csrf_token', STATE.csrfToken);
  try {
    const res = await API('admin_delete_announcement', { method: 'POST', body: fd });
    STATE.announcements = res.announcements;
    showToast('Pengumuman dihapus.');
    render();
  } catch (err) { showToast(err.message, 'error'); }
}

function adminSettingsHTML() {
  const s = STATE.settings;
  return `
    <form onsubmit="saveSettings(event)" class="card-soft p-6 sm:p-8 space-y-6">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div><label class="text-xs font-semibold block mb-1">Nama Sekolah</label><input name="school_name" value="${esc(s.school_name)}" class="input-field"></div>
        <div><label class="text-xs font-semibold block mb-1">Status PPDB</label>
          <select name="ppdb_status" class="input-field">
            ${['Akan Dibuka','Dibuka','Ditutup'].map(st=>`<option value="${st}" ${s.ppdb_status===st?'selected':''}>${st}</option>`).join('')}
          </select>
        </div>
        <div class="md:col-span-2"><label class="text-xs font-semibold block mb-1">Tagline / Headline</label><input name="tagline" value="${esc(s.tagline)}" class="input-field"></div>
        <div><label class="text-xs font-semibold block mb-1">URL Logo Sekolah (Opsional)</label><input name="logo_url" value="${esc(s.logo_url)}" class="input-field" placeholder="https://.../logo.png"></div>
        <div><label class="text-xs font-semibold block mb-1">Tahun Ajaran</label><input name="academic_year" value="${esc(s.academic_year)}" class="input-field"></div>
        <div><label class="text-xs font-semibold block mb-1">Kuota Siswa</label><input name="quota" type="number" value="${esc(s.quota)}" class="input-field"></div>
        <div><label class="text-xs font-semibold block mb-1">Biaya Pendaftaran</label><input name="registration_fee" value="${esc(s.registration_fee)}" class="input-field"></div>
        <div><label class="text-xs font-semibold block mb-1">Nomor Telepon</label><input name="phone" value="${esc(s.phone)}" class="input-field"></div>
        <div><label class="text-xs font-semibold block mb-1">Nomor WhatsApp (628...)</label><input name="whatsapp" value="${esc(s.whatsapp)}" class="input-field"></div>
        <div><label class="text-xs font-semibold block mb-1">Email</label><input name="email" value="${esc(s.email)}" class="input-field"></div>
        <div><label class="text-xs font-semibold block mb-1">Nama Kepala Sekolah</label><input name="principal_name" value="${esc(s.principal_name)}" class="input-field"></div>
        <div class="md:col-span-2"><label class="text-xs font-semibold block mb-1">Alamat Sekolah</label><input name="address" value="${esc(s.address)}" class="input-field"></div>
        <div class="md:col-span-2"><label class="text-xs font-semibold block mb-1">Sambutan Kepala Sekolah</label><textarea name="principal_greeting" rows="3" class="input-field">${esc(s.principal_greeting)}</textarea></div>
        <div class="md:col-span-2"><label class="text-xs font-semibold block mb-1">Visi</label><textarea name="vision" rows="2" class="input-field">${esc(s.vision)}</textarea></div>
        <div class="md:col-span-2"><label class="text-xs font-semibold block mb-1">Misi (1 baris per poin)</label><textarea name="mission" rows="3" class="input-field">${esc(s.mission)}</textarea></div>
      </div>

      <div class="border-t pt-5">
        <h3 class="font-heading font-bold text-sm text-primary mb-3">Tema Warna Dinamis</h3>
        <div class="grid grid-cols-2 sm:grid-cols-6 gap-3">
          ${[
            ['theme_primary','Primary'],
            ['theme_secondary','Secondary'],
            ['theme_accent','Accent'],
            ['theme_background','Background'],
            ['theme_text','Text'],
            ['theme_muted','Muted'],
          ].map(([k,lbl]) => `<div><label class="text-[11px] font-semibold block mb-1">${lbl}</label><input type="color" name="${k}" value="${esc(s[k]||'#174C3C')}" class="w-full h-10 rounded-lg border cursor-pointer"></div>`).join('')}
        </div>
      </div>

      <div class="border-t pt-5 grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="md:col-span-2"><h3 class="font-heading font-bold text-sm text-primary">Integrasi Google Drive (Apps Script) & Keamanan</h3></div>
        <div class="md:col-span-2"><label class="text-xs font-semibold block mb-1">Web App URL Google Apps Script (<code>Code.gs</code>)</label><input name="gas_webhook_url" value="${esc(s.gas_webhook_url)}" class="input-field" placeholder="https://script.google.com/macros/s/.../exec"></div>
        <div><label class="text-xs font-semibold block mb-1">Ubah Password Admin (Kosongkan jika tetap)</label><input name="new_password" type="password" class="input-field" placeholder="Minimal 8 karakter"></div>
      </div>

      <button type="submit" class="px-6 py-3 rounded-xl text-sm font-semibold btn-primary inline-flex items-center gap-2"><i data-lucide="save" class="w-4 h-4"></i> Simpan Semua Pengaturan</button>
    </form>
  `;
}

async function saveSettings(e) {
  e.preventDefault();
  const obj = Object.fromEntries(new FormData(e.target).entries());
  const fd = new FormData();
  fd.append('settings_json', JSON.stringify(obj));
  fd.append('csrf_token', STATE.csrfToken);
  try {
    const res = await API('admin_save_settings', { method: 'POST', body: fd });
    STATE.settings = res.settings;
    applyThemeAndBrand();
    showToast('Pengaturan & tema berhasil diperbarui secara langsung.');
    render();
  } catch (err) { showToast(err.message, 'error'); }
}

window.addEventListener('hashchange', () => {
  const h = (window.location.hash || '#beranda').replace('#','');
  if (h !== STATE.route) { STATE.route = h; render(); }
});

bootstrap();
</script>
</body>
</html>
