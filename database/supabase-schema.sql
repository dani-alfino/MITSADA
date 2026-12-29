-- =====================================================================
-- SKEMA DATABASE SUPABASE POSTGRESQL — PPDB ISLAMIC MODERN SCHOOL
-- =====================================================================
-- Jalankan file ini di Supabase SQL Editor untuk mengaktifkan:
-- 1. Tabel pengaturan sekolah & tema dinamis (school_settings)
-- 2. Tabel pendaftar PPDB (registrations)
-- 3. Tabel dokumen pendaftaran (registration_documents)
-- 4. Tabel pengumuman & hasil seleksi (announcements)
-- 5. Tabel konten dinamis (school_contents: FAQ, guru, fasilitas, galeri)
-- 6. Row Level Security (RLS) khusus Admin (Supabase Auth) & submit publik
-- =====================================================================

create extension if not exists "pgcrypto";

-- 1. Tabel Pengaturan Sekolah & Tema Dinamis
create table if not exists public.school_settings (
  id integer primary key default 1 check (id = 1),
  school_name text not null default 'SD Islam Modern Al-Hikmah',
  tagline text not null default 'Membentuk Generasi Qurani, Cerdas, dan Berakhlak Mulia',
  logo_url text default '',
  academic_year text not null default '2027/2028',
  ppdb_status text not null default 'Dibuka' check (ppdb_status in ('Akan Dibuka', 'Dibuka', 'Ditutup')),
  quota integer not null default 120,
  registration_fee text not null default 'Rp 250.000',
  address text not null default 'Jl. Pendidikan Islam No. 10',
  phone text not null default '(0291) 000000',
  whatsapp text not null default '6281234567890',
  email text not null default 'ppdb@sdislammalhikmah.sch.id',
  principal_name text not null default 'Dr. H. Ahmad Fauzi, M.Pd.I',
  principal_greeting text not null default 'Assalamu''alaikum Warahmatullahi Wabarakatuh...',
  vision text not null default 'Menjadi Sekolah Dasar Islam Modern unggul dalam prestasi, kokoh dalam akidah, dan mulia dalam akhlak.',
  mission text not null default 'Menyelenggarakan pendidikan Islam terpadu berbasis teknologi dan pembiasaan akhlakul karimah.',
  theme_primary text not null default '#174C3C',
  theme_secondary text not null default '#F4EBD8',
  theme_accent text not null default '#C6A45A',
  theme_background text not null default '#FFFFFF',
  theme_text text not null default '#26352E',
  theme_muted text not null default '#F5F7F5',
  gas_webhook_url text default '',
  updated_at timestamptz not null default now()
);

insert into public.school_settings (id) values (1) on conflict (id) do nothing;

-- 2. Tabel Pendaftar PPDB (Tanpa Akun Orang Tua)
create table if not exists public.registrations (
  id uuid primary key default gen_random_uuid(),
  registration_no text unique not null,
  access_code text not null,
  status text not null default 'Menunggu Verifikasi'
    check (status in ('Menunggu Verifikasi', 'Terverifikasi', 'Perlu Perbaikan', 'Diterima', 'Cadangan', 'Tidak Diterima')),
  admin_note text default '',

  -- Tahap 1: Data Calon Siswa
  student_name text not null,
  student_nik char(16) not null,
  student_nisn text default '',
  birth_place text not null,
  birth_date date not null,
  gender text not null check (gender in ('Laki-laki', 'Perempuan')),
  religion text not null default 'Islam',
  address text not null,
  rt_rw text not null,
  village text not null,
  district text not null,
  city text not null,
  province text not null,
  postal_code text not null,

  -- Tahap 2: Data Orang Tua/Wali
  father_name text not null,
  father_nik char(16) not null,
  father_education text not null,
  father_job text not null,
  father_phone text not null,

  mother_name text not null,
  mother_nik char(16) not null,
  mother_education text not null,
  mother_job text not null,
  mother_phone text not null,

  guardian_name text default '',
  guardian_relation text default '',
  guardian_phone text default '',

  -- Tahap 3: Data Pendidikan Asal
  origin_school text not null,
  origin_npsn text default '',
  origin_address text not null,
  graduation_year text not null,
  education_notes text default '',

  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create index if not exists idx_registrations_no on public.registrations(registration_no);
create index if not exists idx_registrations_status on public.registrations(status);

-- 3. Tabel Dokumen Pendaftaran (Menyimpan URL Google Drive atau Storage)
create table if not exists public.registration_documents (
  id uuid primary key default gen_random_uuid(),
  registration_id uuid not null references public.registrations(id) on delete cascade,
  doc_type text not null check (doc_type in ('akta', 'kk', 'ktp_ayah', 'ktp_ibu', 'pas_foto', 'ijazah_tk')),
  file_name text not null,
  mime_type text not null,
  file_size integer not null default 0,
  storage_url text not null,
  drive_file_id text default '',
  uploaded_at timestamptz not null default now()
);

-- 4. Tabel Pengumuman & Informasi PPDB
create table if not exists public.announcements (
  id uuid primary key default gen_random_uuid(),
  title text not null,
  category text not null default 'Informasi PPDB',
  content text not null,
  is_published boolean not null default true,
  published_at date not null default current_date,
  created_at timestamptz not null default now()
);

-- 5. Tabel Admin Role
create table if not exists public.admin_users (
  user_id uuid primary key references auth.users(id) on delete cascade,
  full_name text not null default 'Administrator PPDB',
  role text not null default 'admin',
  created_at timestamptz not null default now()
);

-- =====================================================================
-- ROW LEVEL SECURITY (RLS)
-- =====================================================================
alter table public.school_settings enable row level security;
alter table public.registrations enable row level security;
alter table public.registration_documents enable row level security;
alter table public.announcements enable row level security;
alter table public.admin_users enable row level security;

create or replace function public.is_admin()
returns boolean language sql security definer stable as $$
  select exists (select 1 from public.admin_users where user_id = auth.uid());
$$;

-- Pengaturan sekolah dapat dibaca publik, diubah hanya oleh admin
create policy "Public read settings" on public.school_settings for select using (true);
create policy "Admin update settings" on public.school_settings for update using (public.is_admin());

-- Pengumuman yang dipublikasikan dapat dibaca publik
create policy "Public read published announcements" on public.announcements for select using (is_published = true or public.is_admin());
create policy "Admin manage announcements" on public.announcements for all using (public.is_admin());

-- Pendaftaran publik hanya diizinkan INSERT saat status PPDB = 'Dibuka'
create policy "Public insert when open" on public.registrations for insert
  with check ((select ppdb_status from public.school_settings where id = 1) = 'Dibuka');
create policy "Admin full registrations" on public.registrations for all using (public.is_admin());

-- Dokumen mengikuti hak akses admin & insert publik
create policy "Public insert docs" on public.registration_documents for insert
  with check ((select ppdb_status from public.school_settings where id = 1) = 'Dibuka');
create policy "Admin full docs" on public.registration_documents for all using (public.is_admin());

-- Admin users hanya bisa membaca dirinya sendiri
create policy "Read own admin" on public.admin_users for select using (auth.uid() = user_id);
