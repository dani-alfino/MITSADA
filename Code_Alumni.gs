// ============================================================
// GOOGLE APPS SCRIPT - SINKRON OTOMATIS DATA ALUMNI
// ============================================================
// Format Header Baris 1 pada Sheet "Alumni":
//   Kolom A: Nama
//   Kolom B: TTL
//   Kolom C: Nama Orang Tua
//   Kolom D: Tahun Lulus
//   Kolom E: Melanjutkan Ke
//   Kolom F: No HP (Privat Admin)
//   Kolom G: Cita-Cita (Privat Admin)
//   Kolom H: Foto (URL gambar / opsional)
//   Kolom I: Pesan (Privat Admin)
//   Kolom J: Kesan (Privat Admin)
//
// Cara Deploy:
// 1. Buka Google Sheets -> Ekstensi -> Apps Script
// 2. Tempel seluruh kode ini lalu Simpan (Ctrl+S)
// 3. Klik Terapkan (Deploy) -> Deployment Baru -> Aplikasi Web
// 4. Jalankan sebagai: Saya | Yang memiliki akses: Siapa saja
// 5. Salin URL Web App ke menu Super Admin -> Data Alumni -> URL Sinkron
// ============================================================

const SHEET_NAME_ALUMNI = 'Alumni';

function getAlumniSheet_() {
  const ss = SpreadsheetApp.getActiveSpreadsheet();
  let sh = ss.getSheetByName(SHEET_NAME_ALUMNI);
  if (!sh) sh = ss.getSheets()[0];
  if (sh.getLastRow() === 0) {
    sh.appendRow(['Nama', 'TTL', 'Nama Orang Tua', 'Tahun Lulus', 'Melanjutkan Ke', 'No HP', 'Cita-Cita', 'Foto', 'Pesan', 'Kesan']);
  }
  return sh;
}

function doGet(e) {
  const sh = getAlumniSheet_();
  const values = sh.getDataRange().getDisplayValues();
  const rows = [];
  for (let i = 1; i < values.length; i++) {
    const r = values[i];
    const nama = String(r[0] || '').trim();
    const ttl = String(r[1] || '').trim();
    const namaOrtu = String(r[2] || '').trim();
    const tahun = String(r[3] || '').trim();
    const melanjutkan = String(r[4] || '').trim();
    const noHp = String(r[5] || '').trim();
    const citaCita = String(r[6] || '').trim();
    const foto = String(r[7] || '').trim();
    const pesan = String(r[8] || '').trim();
    const kesan = String(r[9] || '').trim();
    if (!nama && !ttl && !namaOrtu && !tahun && !melanjutkan) continue;
    rows.push({
      id: 'sheet-' + (i + 1),
      nama: nama, ttl: ttl, nama_ortu: namaOrtu,
      tahun_lulus: tahun, melanjutkan: melanjutkan, no_hp: noHp, cita_cita: citaCita, foto: foto,
      pesan: pesan, kesan: kesan
    });
  }
  return ContentService
    .createTextOutput(JSON.stringify({ ok: true, updated_at: new Date().toISOString(), rows: rows }))
    .setMimeType(ContentService.MimeType.JSON);
}

function doPost(e) {
  try {
    const payload = JSON.parse((e.postData && e.postData.contents) || '{}');
    const sh = getAlumniSheet_();
    if (payload.action === 'replace_all' && Array.isArray(payload.rows)) {
      sh.clearContents();
      sh.appendRow(['Nama', 'TTL', 'Nama Orang Tua', 'Tahun Lulus', 'Melanjutkan Ke', 'Foto', 'Pesan', 'Kesan']);
      payload.rows.forEach(function(item) {
        sh.appendRow([item.nama || '', item.ttl || '', item.nama_ortu || '', item.tahun_lulus || '', item.melanjutkan || '', item.foto || '', item.pesan || '', item.kesan || '']);
      });
      return ContentService.createTextOutput(JSON.stringify({ ok: true, count: payload.rows.length })).setMimeType(ContentService.MimeType.JSON);
    }
    if (payload.nama) {
      sh.appendRow([payload.nama || '', payload.ttl || '', payload.nama_ortu || '', payload.tahun_lulus || '', payload.melanjutkan || '', payload.foto || '', payload.pesan || '', payload.kesan || '']);
      return ContentService.createTextOutput(JSON.stringify({ ok: true })).setMimeType(ContentService.MimeType.JSON);
    }
    return ContentService.createTextOutput(JSON.stringify({ ok: false, error: 'Payload tidak valid' })).setMimeType(ContentService.MimeType.JSON);
  } catch (err) {
    return ContentService.createTextOutput(JSON.stringify({ ok: false, error: String(err) })).setMimeType(ContentService.MimeType.JSON);
  }
}