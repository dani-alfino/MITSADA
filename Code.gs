/**
 * BACKEND PENYIMPANAN TERPADU MADRASAH (PPDB + PRESTASI + PENGUMUMAN + AKUN)
 * Deploy sebagai Web App: Execute as = Me | Who has access = Anyone
 */
const SHEETS = {
  SETTINGS: 'App_Settings',
  ANNOUNCEMENTS: 'Announcements',
  REGISTRATIONS: 'PPDB_Registrations',
  ADMIN_USERS: 'Admin_Users',
  PRESTASI: 'Prestasi_Records',
  CATEGORIES: 'Prestasi_Categories',
  SNAPSHOTS: 'Snapshots_Backup'
};

function getSheet(name) {
  const ss = SpreadsheetApp.getActiveSpreadsheet();
  let sh = ss.getSheetByName(name);
  if (!sh) {
    sh = ss.insertSheet(name);
    if (name === SHEETS.SNAPSHOTS) sh.appendRow(['id', 'label', 'created_at', 'payload_json']);
    else sh.appendRow(['id', 'updated_at', 'data_json']);
  }
  return sh;
}

function writeJsonSheet(name, rows, keyField) {
  const sh = getSheet(name);
  sh.clearContents();
  sh.appendRow(['id', 'updated_at', 'data_json']);
  const now = new Date().toISOString();
  const values = (rows || []).map(function(item, i) {
    const id = String((item && (item[keyField] || item.id)) || ('row-' + i));
    return [id, now, JSON.stringify(item)];
  });
  if (values.length) sh.getRange(2, 1, values.length, 3).setValues(values);
}

function readJsonSheet(name) {
  const sh = getSheet(name);
  const last = sh.getLastRow();
  if (last < 2) return [];
  return sh.getRange(2, 3, last - 1, 1).getValues()
    .map(function(r) { try { return JSON.parse(r[0]); } catch (e) { return null; } })
    .filter(function(x) { return x !== null; });
}

function readAllBundle() {
  const setArr = readJsonSheet(SHEETS.SETTINGS);
  const catArr = readJsonSheet(SHEETS.CATEGORIES);
  return {
    settings: setArr[0] || {},
    announcements: readJsonSheet(SHEETS.ANNOUNCEMENTS),
    registrations: readJsonSheet(SHEETS.REGISTRATIONS),
    admin_users: readJsonSheet(SHEETS.ADMIN_USERS),
    prestasi_records: readJsonSheet(SHEETS.PRESTASI),
    prestasi_categories: catArr.length ? catArr.map(function(c) { return c.name || c; }) : []
  };
}

function saveSnapshotInternal(label, bundleObj) {
  const sh = getSheet(SHEETS.SNAPSHOTS);
  const id = 'snap-' + Date.now();
  const created = Utilities.formatDate(new Date(), 'Asia/Jakarta', 'yyyy-MM-dd HH:mm:ss');
  sh.appendRow([id, label || 'Backup Otomatis', created, JSON.stringify(bundleObj)]);
  return { id: id, label: label || 'Backup Otomatis', created_at: created };
}

function jsonOut(obj) {
  return ContentService.createTextOutput(JSON.stringify(obj))
    .setMimeType(ContentService.MimeType.JSON);
}

function doGet(e) {
  const action = (e && e.parameter && e.parameter.action) || 'ping';
  if (action === 'ping') {
    return jsonOut({ ok: true, message: 'Apps Script Madrasah Aktif', server_time: new Date().toISOString() });
  }
  if (action === 'loadAll') {
    return jsonOut({ ok: true, bundle: readAllBundle() });
  }
  if (action === 'listSnapshots') {
    const sh = getSheet(SHEETS.SNAPSHOTS);
    const last = sh.getLastRow();
    const list = [];
    if (last >= 2) {
      const vals = sh.getRange(2, 1, last - 1, 3).getValues();
      for (let i = vals.length - 1; i >= 0; i--) {
        list.push({ id: vals[i][0], label: vals[i][1], created_at: vals[i][2] });
      }
    }
    return jsonOut({ ok: true, snapshots: list.slice(0, 20) });
  }
  return jsonOut({ ok: false, error: 'Action tidak dikenal: ' + action });
}

function doPost(e) {
  try {
    const body = JSON.parse((e && e.postData && e.postData.contents) || '{}');
    const action = body.action || '';
    if (action === 'saveAll') {
      const b = body.bundle || {};
      if (b.settings) writeJsonSheet(SHEETS.SETTINGS, [b.settings], 'school_name');
      if (Array.isArray(b.announcements)) writeJsonSheet(SHEETS.ANNOUNCEMENTS, b.announcements, 'id');
      if (Array.isArray(b.registrations)) writeJsonSheet(SHEETS.REGISTRATIONS, b.registrations, 'registration_no');
      if (Array.isArray(b.admin_users)) writeJsonSheet(SHEETS.ADMIN_USERS, b.admin_users, 'id');
      if (Array.isArray(b.prestasi_records)) writeJsonSheet(SHEETS.PRESTASI, b.prestasi_records, 'id');
      if (Array.isArray(b.prestasi_categories)) {
        writeJsonSheet(SHEETS.CATEGORIES, b.prestasi_categories.map(function(c) { return { id: c, name: c }; }), 'id');
      }
      const snap = saveSnapshotInternal(body.snapshot_label || 'Sinkronisasi Penuh', b);
      return jsonOut({ ok: true, snapshot: snap, message: 'Semua data tersimpan di Google Sheets.' });
    }
    if (action === 'createSnapshot') {
      const snap = saveSnapshotInternal(body.label || 'Snapshot Manual', readAllBundle());
      return jsonOut({ ok: true, snapshot: snap });
    }
    if (action === 'restoreSnapshot') {
      const sh = getSheet(SHEETS.SNAPSHOTS);
      const last = sh.getLastRow();
      if (last < 2) return jsonOut({ ok: false, error: 'Belum ada snapshot.' });
      const vals = sh.getRange(2, 1, last - 1, 4).getValues();
      for (let i = 0; i < vals.length; i++) {
        if (String(vals[i][0]) === String(body.snapshot_id)) {
          const b = JSON.parse(vals[i][3]);
          if (b.settings) writeJsonSheet(SHEETS.SETTINGS, [b.settings], 'school_name');
          if (Array.isArray(b.announcements)) writeJsonSheet(SHEETS.ANNOUNCEMENTS, b.announcements, 'id');
          if (Array.isArray(b.registrations)) writeJsonSheet(SHEETS.REGISTRATIONS, b.registrations, 'registration_no');
          if (Array.isArray(b.admin_users)) writeJsonSheet(SHEETS.ADMIN_USERS, b.admin_users, 'id');
          if (Array.isArray(b.prestasi_records)) writeJsonSheet(SHEETS.PRESTASI, b.prestasi_records, 'id');
          if (Array.isArray(b.prestasi_categories)) {
            writeJsonSheet(SHEETS.CATEGORIES, b.prestasi_categories.map(function(c) { return { id: c, name: c }; }), 'id');
          }
          return jsonOut({ ok: true, bundle: b });
        }
      }
      return jsonOut({ ok: false, error: 'Snapshot tidak ditemukan.' });
    }
    return jsonOut({ ok: false, error: 'Action POST tidak dikenal: ' + action });
  } catch (err) {
    return jsonOut({ ok: false, error: err.message });
  }
}
