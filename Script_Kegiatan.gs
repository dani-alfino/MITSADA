/**
 * =====================================================================
 * GOOGLE APPS SCRIPT — SINKRONISASI PENDAFTARAN KEGIATAN
 * MI Tsamrotul Huda (Web ⇄ Google Sheet)
 * =====================================================================
 * Cara Pemasangan:
 * 1. Buka Google Sheets baru (misal: "Pendaftaran Kegiatan MI Tsamrotul Huda").
 * 2. Klik menu: Ekstensi → Apps Script.
 * 3. Hapus kode bawaan, tempel seluruh script ini, lalu Simpan (Ctrl+S).
 * 4. Klik Terapkan (Deploy) → Deployment baru → Aplikasi Web.
 *    - Jalankan sebagai (Execute as): Saya (Me)
 *    - Yang memiliki akses (Who has access): Siapa saja (Anyone)
 * 5. Salin URL berakhiran /exec.
 * 6. Tempel di Super Admin → Pengaturan Apps Script →
 *    "6. Tautan Apps Script Khusus Pendaftaran Kegiatan" → Simpan → Uji.
 * =====================================================================
 */

const SHEET_KEGIATAN = 'Pendaftaran_Kegiatan';
const SHEET_PENGATURAN = 'Pengaturan_Kegiatan';

const KEGIATAN_HEADERS = [
  'ID', 'No. Pendaftaran', 'Tanggal Daftar', 'Nama Anak',
  'Kelas / Jenjang', 'Status', 'Jawaban Lengkap (JSON)'
];

function jsonOut(obj) {
  return ContentService.createTextOutput(JSON.stringify(obj))
    .setMimeType(ContentService.MimeType.JSON);
}

function getOrCreateSheet(name, headers, bg) {
  const ss = SpreadsheetApp.getActiveSpreadsheet();
  let sh = ss.getSheetByName(name);
  if (!sh) sh = ss.insertSheet(name);
  if (sh.getLastRow() === 0) {
    sh.appendRow(headers);
    sh.getRange(1, 1, 1, headers.length)
      .setBackground(bg || '#D97706')
      .setFontColor('#FFFFFF')
      .setFontWeight('bold')
      .setVerticalAlignment('middle');
    sh.setFrozenRows(1);
  }
  return sh;
}

function readAllKegiatan() {
  const sh = getOrCreateSheet(SHEET_KEGIATAN, KEGIATAN_HEADERS, '#D97706');
  const last = sh.getLastRow();
  let records = [];
  if (last >= 2) {
    const vals = sh.getRange(2, 1, last - 1, KEGIATAN_HEADERS.length).getValues();
    records = vals
      .filter(function(r) { return String(r[1] || r[3] || '').trim() !== ''; })
      .map(function(r, i) {
        let answers = {};
        try { answers = JSON.parse(r[6] || '{}'); } catch (e) {}
        return {
          id: String(r[0] || ('keg-sh-' + i)).trim(),
          registration_no: String(r[1] || '').trim(),
          created_at: String(r[2] || '').trim(),
          nama_anak: String(r[3] || '').trim(),
          kelas_anak: String(r[4] || '').trim(),
          status: String(r[5] || 'Menunggu Verifikasi').trim(),
          answers: answers
        };
      });
  }

  let schema = [];
  let contactWa = null;
  const setSh = SpreadsheetApp.getActiveSpreadsheet().getSheetByName(SHEET_PENGATURAN);
  if (setSh && setSh.getLastRow() >= 2) {
    const sVals = setSh.getRange(2, 1, setSh.getLastRow() - 1, 2).getValues();
    sVals.forEach(function(r) {
      if (r[0] === 'schema') {
        try { schema = JSON.parse(r[1] || '[]'); } catch (e) {}
      } else if (r[0] === 'contact_wa') {
        try { contactWa = JSON.parse(r[1] || 'null'); } catch (e) {}
      }
    });
  }
  return { records: records, schema: schema, contact_wa: contactWa };
}

function doGet(e) {
  try {
    const action = (e && e.parameter && e.parameter.action) || 'ping';
    const ss = SpreadsheetApp.getActiveSpreadsheet();

    if (action === 'ping') {
      return jsonOut({
        ok: true,
        service: 'Pendaftaran Kegiatan MI Tsamrotul Huda',
        message: 'Apps Script Pendaftaran Kegiatan aktif.',
        sheet_name: ss.getName(),
        sheet_url: ss.getUrl(),
        server_time: new Date().toISOString()
      });
    }

    if (action === 'list_all') {
      const data = readAllKegiatan();
      return jsonOut({
        ok: true,
        count: data.records.length,
        records: data.records,
        schema: data.schema,
        contact_wa: data.contact_wa,
        sheet_name: ss.getName(),
        sheet_url: ss.getUrl()
      });
    }

    return jsonOut({ ok: false, error: 'Action GET tidak dikenal: ' + action });
  } catch (err) {
    return jsonOut({ ok: false, error: err.message });
  }
}

function doPost(e) {
  try {
    const body = JSON.parse((e && e.postData && e.postData.contents) || '{}');
    const action = body.action || '';
    const ss = SpreadsheetApp.getActiveSpreadsheet();

    if (action === 'log_kegiatan') {
      const item = body.record || {};
      const sh = getOrCreateSheet(SHEET_KEGIATAN, KEGIATAN_HEADERS, '#D97706');
      const ts = item.created_at || Utilities.formatDate(new Date(), 'Asia/Jakarta', 'yyyy-MM-dd HH:mm:ss');
      const ans = item.answers || {};
      sh.appendRow([
        String(item.id || ('keg-' + Date.now())),
        String(item.registration_no || ''),
        String(ts),
        String(item.nama_anak || ans.nama_anak || '-'),
        String(item.kelas_anak || ans.kelas_anak || '-'),
        String(item.status || 'Menunggu Verifikasi'),
        JSON.stringify(ans)
      ]);
      return jsonOut({
        ok: true,
        sheet_name: ss.getName(),
        sheet_url: ss.getUrl(),
        message: 'Pendaftaran kegiatan tercatat di Google Sheet.'
      });
    }

    if (action === 'sync_all_kegiatan') {
      const list = Array.isArray(body.records) ? body.records : [];
      const schema = Array.isArray(body.schema) ? body.schema : [];
      const contactWa = body.contact_wa || null;

      const sh = getOrCreateSheet(SHEET_KEGIATAN, KEGIATAN_HEADERS, '#D97706');
      sh.clearContents();
      sh.appendRow(KEGIATAN_HEADERS);
      sh.getRange(1, 1, 1, KEGIATAN_HEADERS.length).setBackground('#D97706').setFontColor('#FFFFFF').setFontWeight('bold');
      if (list.length > 0) {
        const rows = list.map(function(item) {
          const ans = item.answers || {};
          return [
            String(item.id || ''),
            String(item.registration_no || ''),
            String(item.created_at || ''),
            String(item.nama_anak || ans.nama_anak || '-'),
            String(item.kelas_anak || ans.kelas_anak || '-'),
            String(item.status || 'Menunggu Verifikasi'),
            JSON.stringify(ans)
          ];
        });
        sh.getRange(2, 1, rows.length, KEGIATAN_HEADERS.length).setValues(rows);
      }

      const setSh = getOrCreateSheet(SHEET_PENGATURAN, ['Key', 'Value_JSON'], '#174C3C');
      setSh.clearContents();
      setSh.appendRow(['Key', 'Value_JSON']);
      setSh.getRange(1, 1, 1, 2).setBackground('#174C3C').setFontColor('#FFFFFF').setFontWeight('bold');
      setSh.appendRow(['schema', JSON.stringify(schema)]);
      if (contactWa) setSh.appendRow(['contact_wa', JSON.stringify(contactWa)]);

      return jsonOut({
        ok: true,
        saved_count: list.length,
        sheet_name: ss.getName(),
        sheet_url: ss.getUrl(),
        message: 'Berhasil menyimpan ' + list.length + ' pendaftar kegiatan ke Google Sheet.'
      });
    }

    return jsonOut({ ok: false, error: 'Action POST tidak dikenal: ' + action });
  } catch (err) {
    return jsonOut({ ok: false, error: err.message });
  }
}
