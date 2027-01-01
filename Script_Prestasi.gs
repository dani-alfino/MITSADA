/**
 * =====================================================================
 * GOOGLE APPS SCRIPT — SINKRONISASI PENUH PRESTASI SISWA (WEB ⇄ GOOGLE SHEET)
 * + SEMUA BERKAS (FOTO & SERTIFIKAT) DALAM SATU FOLDER DRIVE
 * MI Tsamrotul Huda
 * =====================================================================
 * Cara Pemasangan:
 * 1. Buka Google Sheets baru (misal: "Data Prestasi MI Tsamrotul Huda").
 * 2. Klik menu: Ekstensi → Apps Script.
 * 3. Hapus semua kode bawaan, lalu tempel (paste) seluruh script ini.
 * 4. Klik tombol Simpan (Ctrl + S).
 * 5. Klik tombol Terapkan (Deploy) → Deployment baru (New deployment).
 *    (Jika sudah pernah deploy: Kelola deployment → Edit → Versi baru).
 * 6. Pilih jenis: Aplikasi Web (Web app).
 *    - Jalankan sebagai (Execute as): Saya (Me)
 *    - Yang memiliki akses (Who has access): Siapa saja (Anyone)
 * 7. Klik Terapkan → Izinkan akses (Authorize access).
 * 8. Salin URL Web App yang berakhir dengan /exec.
 * 9. Buka Admin Website Madrasah → Pengaturan Apps Script →
 *    tempel URL di "2. Tautan Apps Script Khusus Prestasi" → Simpan Prestasi → Uji.
 * =====================================================================
 */

const SHEET_NAME_PRESTASI = 'Prestasi_Records';
const SHEET_NAME_KATEGORI = 'Prestasi_Categories';
const FOLDER_DRIVE_NAME = 'Berkas_Prestasi_MI_Tsamrotul_Huda';
// Opsional: isi ID folder Drive jika ingin memakai folder tertentu.
const FOLDER_DRIVE_ID = '';

const PRESTASI_HEADERS = [
  'ID',
  'Timestamp',
  'Status',
  'Nama Siswa',
  'Kelas',
  'Jenis Kelamin',
  'Sekolah / Madrasah',
  'Nama Lomba / Kejuaraan',
  'Bidang / Kategori',
  'Tingkat',
  'Peringkat / Juara',
  'Tanggal',
  'Penyelenggara',
  'Pelapor',
  'Kontak / WA',
  'Catatan',
  'Foto / Bukti (URL)',
  'Sertifikat / Piagam (URL)'
];

function jsonOut(obj) {
  return ContentService.createTextOutput(JSON.stringify(obj))
    .setMimeType(ContentService.MimeType.JSON);
}

function asText(v) {
  const s = (v === undefined || v === null) ? '' : String(v).trim();
  return s ? "'" + s : '';
}

function stripQuote(v) {
  const s = (v === undefined || v === null) ? '' : String(v).trim();
  return s.replace(/^'/, '');
}

function getSinglePrestasiFolder() {
  if (FOLDER_DRIVE_ID && FOLDER_DRIVE_ID.trim() !== '') {
    try { return DriveApp.getFolderById(FOLDER_DRIVE_ID.trim()); } catch (e) {}
  }
  const root = DriveApp.getRootFolder();
  const iter = root.getFoldersByName(FOLDER_DRIVE_NAME);
  if (iter.hasNext()) return iter.next();
  const created = root.createFolder(FOLDER_DRIVE_NAME);
  try {
    created.setSharing(DriveApp.Access.ANYONE_WITH_LINK, DriveApp.Permission.VIEW);
  } catch (e) {}
  return created;
}

function getOrCreatePrestasiSheet() {
  const ss = SpreadsheetApp.getActiveSpreadsheet();
  let sh = ss.getSheetByName(SHEET_NAME_PRESTASI);
  if (!sh) sh = ss.insertSheet(SHEET_NAME_PRESTASI);
  if (sh.getLastRow() === 0) {
    sh.appendRow(PRESTASI_HEADERS);
    stylePrestasiHeader(sh);
  }
  return sh;
}

function getOrCreateKategoriSheet() {
  const ss = SpreadsheetApp.getActiveSpreadsheet();
  let sh = ss.getSheetByName(SHEET_NAME_KATEGORI);
  if (!sh) sh = ss.insertSheet(SHEET_NAME_KATEGORI);
  if (sh.getLastRow() === 0) {
    sh.appendRow(['Kategori']);
    sh.getRange(1, 1).setBackground('#B45309').setFontColor('#FFFFFF').setFontWeight('bold');
    sh.setFrozenRows(1);
  }
  return sh;
}

function stylePrestasiHeader(sh) {
  sh.getRange(1, 1, 1, PRESTASI_HEADERS.length)
    .setBackground('#B45309')
    .setFontColor('#FFFFFF')
    .setFontWeight('bold')
    .setVerticalAlignment('middle');
  sh.setFrozenRows(1);
}

function buildPrestasiRow(r, ts) {
  const fotoVal = String(r.foto_url || r.fotoUrl || r.photo_url || (String(r.foto || '').indexOf('http') === 0 ? r.foto : '') || '');
  const sertVal = String(r.sertifikat_url || r.sertifikatUrl || r.certificate_url || (String(r.sertifikat || '').indexOf('http') === 0 ? r.sertifikat : '') || '');
  return [
    String(r.id || ('rec-' + Date.now())),
    ts || Utilities.formatDate(new Date(), 'Asia/Jakarta', 'yyyy-MM-dd HH:mm:ss'),
    String(r.status || 'Menunggu'),
    String(r.nama || ''),
    String(r.kelas || ''),
    String(r.gender || ''),
    String(r.sekolah || 'MI Tsamrotul Huda'),
    String(r.lomba || ''),
    String(r.bidang || ''),
    String(r.tingkat || ''),
    String(r.peringkat || ''),
    String(r.tanggal || ''),
    String(r.penyelenggara || ''),
    String(r.pelapor || ''),
    asText(r.kontak),
    String(r.catatan || ''),
    fotoVal,
    sertVal
  ];
}

function readAllPrestasi() {
  const sh = getOrCreatePrestasiSheet();
  const last = sh.getLastRow();
  let records = [];
  if (last >= 2) {
    const vals = sh.getRange(2, 1, last - 1, PRESTASI_HEADERS.length).getValues();
    records = vals
      .filter(function(r) { return String(r[3] || '').trim() !== '' || String(r[7] || '').trim() !== ''; })
      .map(function(r, i) {
        const fotoUrl = String(r[16] || '').trim();
        const sertUrl = String(r[17] || '').trim();
        return {
          id: String(r[0] || ('sh-pr-' + i)).trim(),
          status: String(r[2] || 'Menunggu').trim(),
          nama: String(r[3] || ''),
          kelas: String(r[4] || ''),
          gender: String(r[5] || ''),
          sekolah: String(r[6] || 'MI Tsamrotul Huda'),
          lomba: String(r[7] || ''),
          bidang: String(r[8] || ''),
          tingkat: String(r[9] || ''),
          peringkat: String(r[10] || ''),
          tanggal: String(r[11] || ''),
          penyelenggara: String(r[12] || ''),
          pelapor: String(r[13] || ''),
          kontak: stripQuote(r[14]),
          catatan: String(r[15] || ''),
          foto_url: fotoUrl,
          foto: fotoUrl,
          sertifikat_url: sertUrl,
          sertifikat: sertUrl
        };
      });
  }

  const katSh = getOrCreateKategoriSheet();
  const katLast = katSh.getLastRow();
  let categories = [];
  if (katLast >= 2) {
    categories = katSh.getRange(2, 1, katLast - 1, 1).getValues()
      .map(function(r) { return String(r[0] || '').trim(); })
      .filter(Boolean);
  }
  return { records: records, categories: categories };
}

function doGet(e) {
  try {
    const action = (e && e.parameter && e.parameter.action) || 'ping';
    const ss = SpreadsheetApp.getActiveSpreadsheet();
    const folder = getSinglePrestasiFolder();

    if (action === 'ping') {
      return jsonOut({
        ok: true,
        service: 'Prestasi Siswa MI Tsamrotul Huda',
        message: 'Apps Script Prestasi aktif (1 folder terpusat).',
        sheet_name: ss.getName(),
        sheet_url: ss.getUrl(),
        folder_name: folder.getName(),
        folder_url: folder.getUrl(),
        server_time: new Date().toISOString()
      });
    }

    if (action === 'readAll') {
      const data = readAllPrestasi();
      return jsonOut({
        ok: true,
        count: data.records.length,
        records: data.records,
        categories: data.categories,
        sheet_name: ss.getName(),
        sheet_url: ss.getUrl(),
        folder_name: folder.getName(),
        folder_url: folder.getUrl()
      });
    }

    return jsonOut({ ok: false, error: 'Action GET tidak dikenal: ' + action });
  } catch (err) {
    return jsonOut({ ok: false, error: err.message });
  }
}

function doPost(e) {
  try {
    const raw = (e && e.postData && e.postData.contents) || '{}';
    const body = JSON.parse(raw);
    const action = body.action || '';
    const ss = SpreadsheetApp.getActiveSpreadsheet();
    const folder = getSinglePrestasiFolder();

    // 1. Upload foto / sertifikat ke SATU folder Google Drive
    if (action === 'upload_file') {
      const recId = String(body.record_id || 'PRESTASI').replace(/[^a-zA-Z0-9_-]/g, '_');
      const docType = String(body.doc_type || 'bukti').replace(/[^a-zA-Z0-9_-]/g, '_');
      const studentTag = String(body.student_name || '').trim().replace(/[^a-zA-Z0-9]+/g, '_').replace(/^_|_$/g, '').slice(0, 30);
      const origName = String(body.file_name || (docType + '.jpg'));
      const mimeType = String(body.mime_type || 'application/octet-stream');
      const base64Data = String(body.base64_data || '');

      if (!base64Data) return jsonOut({ ok: false, error: 'Data file base64 kosong.' });

      const bytes = Utilities.base64Decode(base64Data);
      const storedName = recId + (studentTag ? '_' + studentTag : '') + '_' + docType + '_' + origName;
      const blob = Utilities.newBlob(bytes, mimeType, storedName);
      const file = folder.createFile(blob);

      try {
        file.setSharing(DriveApp.Access.ANYONE_WITH_LINK, DriveApp.Permission.VIEW);
      } catch (shareErr) {}

      return jsonOut({
        ok: true,
        drive_file_id: file.getId(),
        storage_url: file.getUrl(),
        sheet_url: ss.getUrl(),
        folder_url: folder.getUrl(),
        folder_name: folder.getName(),
        file_name: storedName
      });
    }

    // 2. Sinkronisasi SEMUA data prestasi + kategori dari Web → Google Sheet
    if (action === 'sync_all_prestasi') {
      const list = Array.isArray(body.records) ? body.records : [];
      const cats = Array.isArray(body.categories) ? body.categories : [];
      const sh = getOrCreatePrestasiSheet();
      sh.clearContents();
      sh.appendRow(PRESTASI_HEADERS);
      stylePrestasiHeader(sh);

      const nowStr = Utilities.formatDate(new Date(), 'Asia/Jakarta', 'yyyy-MM-dd HH:mm:ss');
      if (list.length > 0) {
        const rows = list.map(function(item) { return buildPrestasiRow(item, nowStr); });
        sh.getRange(2, 1, rows.length, PRESTASI_HEADERS.length).setValues(rows);
      }

      if (cats.length > 0) {
        const katSh = getOrCreateKategoriSheet();
        katSh.clearContents();
        katSh.appendRow(['Kategori']);
        katSh.getRange(1, 1).setBackground('#B45309').setFontColor('#FFFFFF').setFontWeight('bold');
        katSh.getRange(2, 1, cats.length, 1).setValues(cats.map(function(c) { return [String(c)]; }));
      }

      return jsonOut({
        ok: true,
        saved_count: list.length,
        sheet_name: ss.getName(),
        sheet_url: ss.getUrl(),
        folder_name: folder.getName(),
        folder_url: folder.getUrl(),
        message: 'Berhasil menyimpan ' + list.length + ' data prestasi ke Google Sheet.'
      });
    }

    return jsonOut({ ok: false, error: 'Action POST tidak dikenal: ' + action });
  } catch (err) {
    return jsonOut({ ok: false, error: err.message });
  }
}
