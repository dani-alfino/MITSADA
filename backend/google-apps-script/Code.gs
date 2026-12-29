/**
 * =====================================================================
 * GOOGLE APPS SCRIPT — SERVER-SIDE PROCESSING & GOOGLE DRIVE STORAGE
 * =====================================================================
 * Gratis, berjalan di infrastruktur Google sendiri.
 * Fungsi:
 * 1. Menerima file dokumen pendaftaran (JPG, JPEG, PDF) dalam bentuk Base64.
 * 2. Membuat folder per nomor registrasi di Google Drive.
 * 3. Mengembalikan URL file Google Drive ke aplikasi PPDB.
 * 4. Mencatat data pendaftar secara otomatis ke Google Sheets (backup).
 *
 * Cara Pasang:
 * 1. Buka https://script.google.com -> Proyek Baru.
 * 2. Tempel seluruh kode ini ke Code.gs.
 * 3. Buat 1 folder di Google Drive, salin ID foldernya ke DRIVE_FOLDER_ID.
 * 4. Buat 1 Google Sheet (opsional), salin ID-nya ke SPREADSHEET_ID.
 * 5. Klik Deploy -> New deployment -> Web app:
 *    - Execute as: Me
 *    - Who has access: Anyone
 * 6. Salin Web App URL dan tempel di Dashboard Admin PPDB -> Pengaturan Integrasi.
 */

const DRIVE_FOLDER_ID = 'GANTI_DENGAN_ID_FOLDER_GOOGLE_DRIVE';
const SPREADSHEET_ID  = 'GANTI_DENGAN_ID_GOOGLE_SHEET_OPSIONAL';

function doGet() {
  return ContentService
    .createTextOutput(JSON.stringify({ ok: true, service: 'PPDB Google Drive Webhook Aktif' }))
    .setMimeType(ContentService.MimeType.JSON);
}

function doPost(e) {
  try {
    const payload = JSON.parse(e.postData.contents || '{}');
    const action = payload.action || 'upload_registration';

    if (action === 'upload_file') {
      const result = saveFileToDrive(
        payload.registration_no || 'UMUM',
        payload.doc_type || 'dokumen',
        payload.file_name || 'berkas',
        payload.mime_type || 'application/octet-stream',
        payload.base64_data || ''
      );
      return jsonResponse({ ok: true, ...result });
    }

    if (action === 'log_registration') {
      appendToSheet(payload.data || {});
      return jsonResponse({ ok: true, message: 'Tercatat di Google Sheets' });
    }

    return jsonResponse({ ok: false, error: 'Action tidak dikenali' });
  } catch (err) {
    return jsonResponse({ ok: false, error: err.message });
  }
}

function saveFileToDrive(regNo, docType, fileName, mimeType, base64Data) {
  const allowed = ['image/jpeg', 'image/jpg', 'application/pdf'];
  if (!allowed.includes(mimeType)) {
    throw new Error('Format file tidak diizinkan. Gunakan JPG, JPEG, atau PDF.');
  }

  const rootFolder = DriveApp.getFolderById(DRIVE_FOLDER_ID);
  const subFolders = rootFolder.getFoldersByName(regNo);
  const targetFolder = subFolders.hasNext() ? subFolders.next() : rootFolder.createFolder(regNo);

  const decoded = Utilities.base64Decode(base64Data);
  const safeName = docType.toUpperCase() + '_' + fileName.replace(/[^a-zA-Z0-9._-]/g, '_');
  const blob = Utilities.newBlob(decoded, mimeType, safeName);
  const file = targetFolder.createFile(blob);

  return {
    drive_file_id: file.getId(),
    storage_url: file.getUrl(),
    file_name: safeName
  };
}

function appendToSheet(data) {
  if (!SPREADSHEET_ID || SPREADSHEET_ID.indexOf('GANTI_DENGAN') === 0) return;
  const ss = SpreadsheetApp.openById(SPREADSHEET_ID);
  const sheet = ss.getSheets()[0];

  if (sheet.getLastRow() === 0) {
    sheet.appendRow([
      'Waktu Daftar', 'No. Registrasi', 'Kode Akses', 'Status', 'Program Kelas',
      'Nama Siswa', 'NIK Siswa', 'NISN', 'TTL', 'Jenis Kelamin', 'Agama',
      'Alamat Lengkap', 'RT/RW', 'Desa/Kelurahan', 'Kecamatan', 'Kabupaten/Kota', 'Provinsi', 'Kode Pos',
      'Nama Ayah', 'NIK Ayah', 'Pendidikan Ayah', 'Pekerjaan Ayah', 'HP Ayah',
      'Nama Ibu', 'NIK Ibu', 'Pendidikan Ibu', 'Pekerjaan Ibu', 'HP Ibu',
      'Nama Wali', 'Hubungan Wali', 'HP Wali',
      'Asal TK/RA/PAUD', 'NPSN Asal', 'Alamat Sekolah Asal', 'Tahun Lulus', 'Catatan',
      'Link Akta Kelahiran', 'Link Kartu Keluarga', 'Link KTP Ayah', 'Link KTP Ibu', 'Link Pas Foto', 'Link Ijazah/SKL TK'
    ]);
  }

  sheet.appendRow([
    new Date(),
    data.registration_no || '',
    data.access_code || '',
    data.status || 'Menunggu Verifikasi',
    data.program_class || 'Kelas Reguler',
    data.student_name || '',
    "'" + (data.student_nik || ''),
    "'" + (data.student_nisn || ''),
    (data.birth_place || '') + ', ' + (data.birth_date || ''),
    data.gender || '',
    data.religion || '',
    data.address || '',
    data.rt_rw || '',
    data.village || '',
    data.district || '',
    data.city || '',
    data.province || '',
    "'" + (data.postal_code || ''),
    data.father_name || '',
    "'" + (data.father_nik || ''),
    data.father_education || '',
    data.father_job || '',
    "'" + (data.father_phone || ''),
    data.mother_name || '',
    "'" + (data.mother_nik || ''),
    data.mother_education || '',
    data.mother_job || '',
    "'" + (data.mother_phone || ''),
    data.guardian_name || '',
    data.guardian_relation || '',
    "'" + (data.guardian_phone || ''),
    data.origin_school || '',
    "'" + (data.origin_npsn || ''),
    data.origin_address || '',
    data.graduation_year || '',
    data.education_notes || '',
    data.doc_akta_url || '',
    data.doc_kk_url || '',
    data.doc_ktp_ayah_url || '',
    data.doc_ktp_ibu_url || '',
    data.doc_pas_foto_url || '',
    data.doc_ijazah_tk_url || ''
  ]);
}

function jsonResponse(obj) {
  return ContentService
    .createTextOutput(JSON.stringify(obj))
    .setMimeType(ContentService.MimeType.JSON);
}
