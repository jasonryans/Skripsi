# 🎯 Prompt Engineering — Sistem Manajemen dan Absensi Komunitas Sel
## Berbasis Face Recognition (YOLOv12 + DINOv2 + Cosine Similarity)

> Dokumen ini berisi kumpulan **prompt engineering** yang detail dan terstruktur untuk setiap fitur yang terdapat pada draft buku skripsi **"Sistem Manajemen dan Absensi Pertemuan Komunitas Sel Berbasis Face Recognition"** oleh Jason Ryan Susilo (C14220299).

---

## 📋 Daftar Isi

1. [Arsitektur & Setup Awal](#1-arsitektur--setup-awal)
2. [Modul Autentikasi & Otorisasi](#2-modul-autentikasi--otorisasi)
3. [Modul Manajemen Pengguna (CRUD User)](#3-modul-manajemen-pengguna-crud-user)
4. [Modul Manajemen Komunitas Sel](#4-modul-manajemen-komunitas-sel)
5. [Modul Manajemen Pertemuan](#5-modul-manajemen-pertemuan)
6. [Modul Registrasi Wajah](#6-modul-registrasi-wajah)
7. [Modul Deteksi & Pengenalan Wajah (Flask API)](#7-modul-deteksi--pengenalan-wajah-flask-api)
8. [Modul Absensi Otomatis Berbasis Wajah](#8-modul-absensi-otomatis-berbasis-wajah)
9. [Modul Laporan Kehadiran & Persentase](#9-modul-laporan-kehadiran--persentase)
10. [Modul Dashboard](#10-modul-dashboard)
11. [Modul Riwayat Kehadiran Jemaat](#11-modul-riwayat-kehadiran-jemaat)
12. [Modul Manajemen Tamu (Unknown Face)](#12-modul-manajemen-tamu-unknown-face)
13. [Pengujian & Evaluasi Sistem](#13-pengujian--evaluasi-sistem)

---

## 1. Arsitektur & Setup Awal

### 🔵 Prompt 1.1 — Setup Project Laravel (Frontend Web)

```
Buatkan project Laravel 12 sebagai frontend web untuk Sistem Manajemen dan Absensi 
Komunitas Sel berbasis pengenalan wajah. Project ini berfungsi sebagai user interface 
yang berkomunikasi dengan Flask REST API untuk fitur face recognition.

Spesifikasi teknis:
- Laravel 12 dengan PHP 8.2+
- Database: PostgreSQL (DB: skripsi_db, User: laravel_user, Pass: password123)
- Session driver: database
- Menggunakan Vite sebagai bundler frontend
- Tabel yang dibutuhkan:
  1. users (id, nama, email, password, phone_number, role[admin/pemimpin/sekretaris/jemaat], 
     status[aktif/nonaktif], profile_photo, timestamps)
  2. komsels (id, nama_komsel, wilayah, status[aktif/nonaktif], timestamps)
  3. detail_komsels (jemaat_id FK→users, komsel_id FK→komsels, timestamps)
  4. pertemuans (id, komsel_id FK→komsels, topik_firman, bahan, tanggal, waktu_mulai, 
     waktu_selesai, persentase_kehadiran, total_hadir, total_peserta, catatan, timestamps)
  5. faces (id, jemaat_id FK→users, image_path, embedding_vector[longText], 
     is_primary[boolean], timestamps)
  6. kehadirans (id, pertemuan_id FK→pertemuans, jemaat_id FK→users, 
     status_kehadiran[hadir/izin/sakit/alpha], waktu_kehadiran, evaluasi, 
     confidence_score[float], timestamps)

Semua foreign key harus cascade on delete.
Buatkan migration, model dengan relasi Eloquent, dan seeder dasar.
```

#### 📝 Step-by-Step Implementasi:

1. **Inisialisasi project Laravel**
   ```bash
   composer create-project laravel/laravel skripsi-komsel
   cd skripsi-komsel
   ```

2. **Konfigurasi `.env`** — set DB_CONNECTION=pgsql dengan kredensial PostgreSQL

3. **Buat migration files** (sesuai urutan dependency):
   - `create_users_table` → field: id, nama, email, password, phone_number, role (enum), status (enum), profile_photo, timestamps
   - `create_komsels_table` → field: id, nama_komsel, wilayah, status (enum), timestamps
   - `create_detail_komsels_table` → field: jemaat_id (FK→users), komsel_id (FK→komsels), timestamps
   - `create_pertemuans_table` → field: id, komsel_id (FK→komsels), topik_firman, bahan, tanggal (date), waktu_mulai (time), waktu_selesai (time), persentase_kehadiran (float), total_hadir (integer), total_peserta (integer), catatan, timestamps
   - `create_faces_table` → field: id, jemaat_id (FK→users), image_path, embedding_vector (longText), is_primary (boolean), timestamps
   - `create_kehadirans_table` → field: id, pertemuan_id (FK→pertemuans), jemaat_id (FK→users), status_kehadiran (enum: hadir/izin/sakit/alpha), waktu_kehadiran (timestamp nullable), evaluasi (text), confidence_score (float), timestamps

4. **Buat Eloquent Models** dengan relasi:
   - `User` → hasMany(DetailKomsel), belongsToMany(Komsel via detail_komsels), hasMany(Face), hasMany(Kehadiran)
   - `Komsel` → hasMany(DetailKomsel), belongsToMany(User via detail_komsels), hasMany(Pertemuan)
   - `DetailKomsel` → belongsTo(User), belongsTo(Komsel)
   - `Pertemuan` → belongsTo(Komsel), hasMany(Kehadiran)
   - `Face` → belongsTo(User)
   - `Kehadiran` → belongsTo(Pertemuan), belongsTo(User)

5. **Buat DatabaseSeeder** — seed admin default, komsel contoh, beberapa jemaat

6. **Jalankan migration**
   ```bash
   php artisan migrate --seed
   ```

---

### 🔵 Prompt 1.2 — Setup Flask REST API (Backend Face Recognition)

```
Buatkan Flask REST API sebagai backend service untuk face recognition pada sistem 
absensi Komunitas Sel. API ini menerima request dari Laravel frontend.

Spesifikasi teknis:
- Python 3.10+ dengan Flask
- Model deteksi wajah: YOLOv12 (ultralytics) untuk bounding box detection
- Model feature extractor: DINOv2 (facebook/dinov2-base via transformers/torch)
- Similarity metric: Cosine Similarity dengan threshold configurable
- Preprocessing: BGR→RGB conversion, resize, L2 Normalization pada embedding
- Storage: MinIO S3 untuk gambar wajah sementara dan wajah tamu
- Database: PostgreSQL (shared dengan Laravel untuk baca embedding)

Endpoint yang dibutuhkan:
1. POST /api/detect-faces → Upload gambar, return bounding boxes + confidence
2. POST /api/recognize-faces → Upload gambar, return identitas wajah terdeteksi
3. POST /api/register-face → Register wajah baru, simpan embedding ke DB
4. POST /api/batch-recognize → Upload gambar grup, return semua identitas
5. GET /api/health → Health check endpoint

Response format: JSON dengan struktur konsisten {success, data, message}
```

#### 📝 Step-by-Step Implementasi:

1. **Setup Python environment**
   ```bash
   python -m venv venv
   source venv/bin/activate
   pip install flask ultralytics torch torchvision transformers pillow psycopg2-binary minio numpy scipy flask-cors
   ```

2. **Struktur folder Flask API**
   ```
   flask-api/
   ├── app.py                  # Entry point Flask
   ├── config.py               # Konfigurasi DB, MinIO, threshold
   ├── models/
   │   ├── yolo_detector.py    # YOLOv12 face detection wrapper
   │   └── dino_extractor.py   # DINOv2 feature extraction wrapper
   ├── services/
   │   ├── face_service.py     # Business logic face recognition
   │   ├── similarity.py       # Cosine similarity computation
   │   └── storage_service.py  # MinIO S3 upload/download
   ├── routes/
   │   ├── detect.py           # /api/detect-faces
   │   ├── recognize.py        # /api/recognize-faces
   │   └── register.py         # /api/register-face
   └── utils/
       ├── preprocessing.py    # BGR→RGB, resize, normalisasi
       └── response.py         # Standar JSON response builder
   ```

3. **Implementasi YOLOv12 Detector** (`models/yolo_detector.py`)
   - Load model YOLO dengan `ultralytics`
   - Method `detect(image)` → return list of `{bbox: [x1,y1,x2,y2], confidence: float}`
   - Crop wajah berdasarkan bounding box

4. **Implementasi DINOv2 Extractor** (`models/dino_extractor.py`)
   - Load DINOv2 model (facebook/dinov2-base) via `transformers`
   - Method `extract(face_image)` → return normalized embedding vector (768-dim)
   - Preprocessing pipeline: resize 224x224, BGR→RGB, normalize, tensor conversion

5. **Implementasi Cosine Similarity** (`services/similarity.py`)
   - Fungsi `compare(embedding_input, embedding_db_list)` → return match result
   - Apply L2 normalization sebelum similarity computation
   - Threshold default: 0.6 (configurable via config.py)
   - Return: `{matched: bool, identity: str|null, score: float}`

6. **Implementasi endpoint-endpoint Flask** sesuai spesifikasi

7. **Konfigurasi MinIO S3**
   - Bucket: `face-images` untuk wajah terdaftar
   - Bucket: `unknown-faces` untuk wajah tamu/tidak dikenali
   - Bucket: `temp-captures` untuk capture sementara

8. **Testing endpoint** menggunakan Postman/curl

---

## 2. Modul Autentikasi & Otorisasi

### 🔵 Prompt 2.1 — Sistem Login Multi-Role

```
Buatkan sistem autentikasi (login/logout) di Laravel untuk aplikasi Sistem Manajemen 
Komunitas Sel dengan 4 role: admin, pemimpin, sekretaris, dan jemaat.

Kebutuhan:
- Login menggunakan email dan password
- Setelah login, redirect ke dashboard sesuai role masing-masing:
  • Admin → /admin/dashboard
  • Pemimpin → /pemimpin/dashboard  
  • Sekretaris → /sekretaris/dashboard
  • Jemaat → /jemaat/dashboard
- Middleware untuk proteksi route berdasarkan role
- Logout dengan invalidate session
- Halaman login dengan desain modern dan responsive

Tabel users memiliki kolom:
- role: enum('admin', 'pemimpin', 'sekretaris', 'jemaat')
- status: enum('aktif', 'nonaktif') — hanya user aktif yang bisa login

Guard: web (default Laravel session-based auth)
```

#### 📝 Step-by-Step Implementasi:

1. **Buat LoginController**
   ```php
   // app/Http/Controllers/Auth/LoginController.php
   // - Method showLoginForm() → return view login
   // - Method login(Request $request) → validasi email+password, cek status aktif, 
   //   Auth::attempt(), redirect sesuai role
   // - Method logout() → Auth::logout(), invalidate session, redirect ke login
   ```

2. **Buat Middleware RoleMiddleware**
   ```php
   // app/Http/Middleware/RoleMiddleware.php
   // - Cek auth()->user()->role apakah termasuk di allowed roles
   // - Jika tidak, redirect ke halaman unauthorized / abort(403)
   ```

3. **Registrasi Middleware di `bootstrap/app.php`**
   ```php
   ->withMiddleware(function (Middleware $middleware) {
       $middleware->alias([
           'role' => \App\Http\Middleware\RoleMiddleware::class,
       ]);
   })
   ```

4. **Definisikan Routes** (`routes/web.php`)
   ```php
   // Route::get('/login', [...LoginController, 'showLoginForm']);
   // Route::post('/login', [...LoginController, 'login']);
   // Route::post('/logout', [...LoginController, 'logout']);
   //
   // Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(...)
   // Route::middleware(['auth', 'role:pemimpin'])->prefix('pemimpin')->group(...)
   // Route::middleware(['auth', 'role:sekretaris'])->prefix('sekretaris')->group(...)
   // Route::middleware(['auth', 'role:jemaat'])->prefix('jemaat')->group(...)
   ```

5. **Buat View Login** (`resources/views/auth/login.blade.php`)
   - Form dengan field email dan password
   - Desain modern, responsive, dengan logo/branding Komunitas Sel
   - Error handling dan flash message

6. **Buat seeder admin default**
   ```php
   // User::create([
   //     'nama' => 'Administrator',
   //     'email' => 'admin@komsel.com',
   //     'password' => Hash::make(env('SEED_ADMIN_PASSWORD')),
   //     'role' => 'admin',
   //     'status' => 'aktif',
   // ]);
   ```

7. **Testing** — login dengan setiap role, verifikasi redirect dan proteksi middleware

---

### 🔵 Prompt 2.2 — Hak Akses Per Role (Access Control Matrix)

```
Buatkan sistem otorisasi yang mengatur hak akses masing-masing role dalam aplikasi 
Komunitas Sel sesuai Use Case Diagram berikut:

ADMIN (hak akses tertinggi):
- Mengelola seluruh data pengguna (CRUD user semua role)
- Mengelola data Komunitas Sel (CRUD komsel)
- Memberikan akses role kepada pemimpin dan sekretaris
- Memantau laporan kehadiran seluruh komunitas sel
- Melihat dashboard statistik keseluruhan

PEMIMPIN:
- Membuat, mengubah, melihat data pertemuan komunitas sel miliknya
- Memasukan dan mengubah data absensi jemaat
- Melakukan registrasi wajah baru jemaat
- Menjalankan proses absensi via kamera/upload foto
- Melihat laporan kehadiran jemaat di komselnya

SEKRETARIS (hak akses sama dengan Pemimpin):
- Sama persis dengan Pemimpin (sebagai wakil)
- Membuat, mengubah, melihat data pertemuan
- Memasukan dan mengubah data absensi jemaat  
- Registrasi wajah dan absensi via kamera/upload
- Melihat laporan kehadiran

JEMAAT:
- Melihat riwayat kehadiran sendiri
- Melihat persentase kehadiran sendiri
- Melihat jadwal pertemuan yang akan datang

Implementasikan menggunakan middleware dan policy Laravel.
```

#### 📝 Step-by-Step Implementasi:

1. **Buat Policy untuk setiap model**:
   - `UserPolicy` → viewAny, create, update, delete (hanya admin)
   - `KomselPolicy` → viewAny, create, update, delete (hanya admin)
   - `PertemuanPolicy` → viewAny (admin, pemimpin, sekretaris), create/update (pemimpin, sekretaris), delete (admin)
   - `KehadiranPolicy` → viewAny (admin, pemimpin, sekretaris), create/update (pemimpin, sekretaris), viewOwn (jemaat)
   - `FacePolicy` → create (pemimpin, sekretaris), delete (admin, pemimpin, sekretaris)

2. **Register policies di `AuthServiceProvider`**

3. **Implementasi Gate definitions** untuk akses granular:
   ```php
   Gate::define('manage-users', fn(User $u) => $u->role === 'admin');
   Gate::define('manage-komsel', fn(User $u) => $u->role === 'admin');
   Gate::define('manage-pertemuan', fn(User $u) => in_array($u->role, ['admin','pemimpin','sekretaris']));
   Gate::define('take-attendance', fn(User $u) => in_array($u->role, ['pemimpin','sekretaris']));
   Gate::define('register-face', fn(User $u) => in_array($u->role, ['pemimpin','sekretaris']));
   Gate::define('view-own-attendance', fn(User $u) => $u->role === 'jemaat');
   ```

4. **Buat middleware tambahan** jika diperlukan untuk filtering data berdasarkan komsel milik user

5. **Implementasikan pada Blade views** menggunakan `@can` dan `@cannot` directive

6. **Testing** — akses setiap fitur dengan setiap role, verifikasi unauthorized access ditolak

---

## 3. Modul Manajemen Pengguna (CRUD User)

### 🔵 Prompt 3.1 — CRUD User oleh Admin

```
Buatkan fitur CRUD (Create, Read, Update, Delete) untuk manajemen data pengguna 
yang hanya bisa diakses oleh Admin pada aplikasi Sistem Manajemen Komunitas Sel.

Fitur yang dibutuhkan:

READ (Daftar Pengguna):
- Halaman index menampilkan tabel semua pengguna
- Kolom: No, Nama, Email, Phone, Role, Status, Aksi
- Fitur pencarian berdasarkan nama atau email
- Filter berdasarkan role (admin/pemimpin/sekretaris/jemaat)
- Filter berdasarkan status (aktif/nonaktif)
- Pagination (10 data per halaman)

CREATE (Tambah Pengguna):
- Form input: nama, email, password, phone_number, role (dropdown), 
  status (dropdown), profile_photo (upload gambar opsional)
- Validasi: email unique, password min 8 karakter, nama required
- Upload foto profil (simpan ke storage/app/public/profile-photos)

UPDATE (Ubah Pengguna):
- Form edit pre-filled dengan data existing
- Bisa mengubah role (ini yang dimaksud "memberikan akses")
- Password opsional (kosong = tidak diubah)
- Bisa mengubah status aktif/nonaktif

DELETE (Hapus Pengguna):
- Konfirmasi sebelum hapus (modal dialog)
- Cascade delete: hapus juga data face, kehadiran, detail_komsel terkait
- Soft feedback: notifikasi sukses setelah hapus

Tabel: users
Route prefix: /admin/users
Controller: Admin/UserController (resource controller)
Views: admin/users/index, create, edit, show
```

#### 📝 Step-by-Step Implementasi:

1. **Buat Controller**
   ```bash
   php artisan make:controller Admin/UserController --resource
   ```

2. **Implementasi method di `UserController`**:
   - `index(Request $request)`:
     - Query User dengan search (nama/email), filter role, filter status
     - Paginate 10 per halaman
     - Return view `admin.users.index`
   - `create()`: Return view `admin.users.create` dengan dropdown role dan status
   - `store(Request $request)`:
     - Validasi input (nama required, email unique, password min:8, role in:admin,pemimpin,sekretaris,jemaat)
     - Handle upload profile_photo jika ada
     - Hash password
     - User::create(...)
     - Redirect ke index dengan flash message sukses
   - `show(User $user)`: Return view `admin.users.show` dengan detail user + data komsel & kehadiran terkait
   - `edit(User $user)`: Return view `admin.users.edit` dengan data user
   - `update(Request $request, User $user)`:
     - Validasi (email unique except current user, password nullable)
     - Update password hanya jika diisi
     - Handle upload foto baru (hapus foto lama jika ada)
     - $user->update(...)
     - Redirect ke index dengan flash message
   - `destroy(User $user)`:
     - Hapus foto profil dari storage
     - $user->delete() (cascade otomatis via migration)
     - Redirect dengan flash message

3. **Buat Routes** (`routes/web.php`)
   ```php
   Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
       Route::resource('users', Admin\UserController::class);
   });
   ```

4. **Buat Views Blade**:
   - `resources/views/admin/users/index.blade.php` — Tabel data + search + filter + pagination
   - `resources/views/admin/users/create.blade.php` — Form tambah user
   - `resources/views/admin/users/edit.blade.php` — Form edit user
   - `resources/views/admin/users/show.blade.php` — Detail user

5. **Buat Form Request Validation** (opsional tapi recommended)
   ```bash
   php artisan make:request Admin/StoreUserRequest
   php artisan make:request Admin/UpdateUserRequest
   ```

6. **Testing**: Tambah user baru tiap role, edit role, nonaktifkan, hapus → pastikan cascade berjalan

---

## 4. Modul Manajemen Komunitas Sel

### 🔵 Prompt 4.1 — CRUD Komunitas Sel

```
Buatkan fitur CRUD Komunitas Sel yang hanya bisa diakses oleh Admin. Setiap komunitas 
sel memiliki anggota jemaat yang ditautkan melalui tabel detail_komsels.

Fitur:

READ (Daftar Komsel):
- Tabel daftar komunitas sel: No, Nama Komsel, Wilayah, Status, Jumlah Anggota, Aksi
- Filter status (aktif/nonaktif)
- Search berdasarkan nama komsel atau wilayah
- Klik nama komsel → halaman detail dengan daftar anggota

CREATE (Tambah Komsel):
- Form: nama_komsel, wilayah, status
- Validasi: nama_komsel required & unique

UPDATE (Ubah Komsel):
- Edit nama_komsel, wilayah, status

DELETE (Hapus Komsel):
- Cascade: hapus detail_komsels dan pertemuans terkait
- Konfirmasi modal

KELOLA ANGGOTA:
- Di halaman detail komsel, tampilkan daftar anggota (jemaat)
- Tombol "Tambah Anggota" → modal dengan dropdown user role jemaat yang belum terdaftar di komsel ini
- Tombol "Hapus" di setiap anggota → hapus dari detail_komsels

Tabel: komsels, detail_komsels
Route prefix: /admin/komsels
Controller: Admin/KomselController
```

#### 📝 Step-by-Step Implementasi:

1. **Buat Controller**
   ```bash
   php artisan make:controller Admin/KomselController --resource
   ```

2. **Implementasi method**:
   - `index(Request $request)`:
     - Query Komsel::withCount('jemaats') untuk tampilkan jumlah anggota
     - Search nama_komsel/wilayah, filter status
     - Paginate
   - `create()` → form tambah
   - `store(Request $request)` → validasi, Komsel::create()
   - `show(Komsel $komsel)`:
     - Load $komsel->jemaats (via belongsToMany)
     - Load daftar user jemaat yang BELUM terdaftar di komsel ini untuk dropdown tambah anggota
   - `edit(Komsel $komsel)` → form edit
   - `update(Request $request, Komsel $komsel)` → validasi, update
   - `destroy(Komsel $komsel)` → cascade delete

3. **Buat method tambahan untuk kelola anggota**:
   ```php
   // Method: addMember(Request $request, Komsel $komsel)
   // - Attach jemaat_id ke komsel via $komsel->jemaats()->attach($request->jemaat_id)
   
   // Method: removeMember(Komsel $komsel, User $user)
   // - Detach: $komsel->jemaats()->detach($user->id)
   ```

4. **Tambah routes untuk kelola anggota**:
   ```php
   Route::post('komsels/{komsel}/members', [KomselController::class, 'addMember'])->name('admin.komsels.add-member');
   Route::delete('komsels/{komsel}/members/{user}', [KomselController::class, 'removeMember'])->name('admin.komsels.remove-member');
   ```

5. **Buat Views**:
   - `admin/komsels/index.blade.php`
   - `admin/komsels/create.blade.php`
   - `admin/komsels/edit.blade.php`
   - `admin/komsels/show.blade.php` — detail + daftar anggota + modal tambah anggota

6. **Testing**: Buat komsel, tambah anggota, hapus anggota, hapus komsel → cek cascade

---

## 5. Modul Manajemen Pertemuan

### 🔵 Prompt 5.1 — CRUD Pertemuan Komunitas Sel

```
Buatkan fitur CRUD data pertemuan Komunitas Sel yang bisa diakses oleh Pemimpin dan 
Sekretaris (untuk komsel mereka masing-masing) serta Admin (untuk semua komsel).

Fitur:

READ (Daftar Pertemuan):
- Tabel: No, Topik Firman, Tanggal, Waktu Mulai-Selesai, Total Hadir/Total Peserta, 
  Persentase Kehadiran, Aksi
- Filter berdasarkan komsel_id (untuk admin yang mengelola banyak komsel)
- Filter berdasarkan rentang tanggal
- Sorting berdasarkan tanggal (terbaru dulu)
- Pagination

CREATE (Buat Pertemuan Baru):
- Form: komsel_id (auto-set untuk pemimpin/sekretaris), topik_firman, bahan (textarea WYSIWYG),
  tanggal (datepicker), waktu_mulai, waktu_selesai, catatan
- Setelah pertemuan dibuat, total_peserta = jumlah anggota komsel saat itu
- persentase_kehadiran dan total_hadir dihitung setelah proses absensi

UPDATE (Ubah Pertemuan):
- Edit semua field kecuali persentase_kehadiran dan total_hadir (computed)
- Bisa menambah/edit catatan (notulensi) setelah pertemuan selesai

DELETE (Hapus Pertemuan):
- Cascade hapus semua data kehadiran terkait
- Konfirmasi modal

DETAIL PERTEMUAN:
- Info lengkap pertemuan
- Daftar kehadiran jemaat pada pertemuan tersebut
- Tombol "Mulai Absensi Wajah" (link ke modul absensi)
- Tombol "Input Absensi Manual" (fallback jika face recognition tidak tersedia)

Tabel: pertemuans, kehadirans
Route prefix: /pemimpin/pertemuans atau /sekretaris/pertemuans atau /admin/pertemuans
Controller: PertemuanController
```

#### 📝 Step-by-Step Implementasi:

1. **Buat Controller**
   ```bash
   php artisan make:controller PertemuanController --resource
   ```

2. **Implementasi method**:
   - `index(Request $request)`:
     - Jika role admin → tampilkan semua pertemuan, bisa filter per komsel
     - Jika role pemimpin/sekretaris → filter hanya pertemuan dari komsel miliknya
     - Query: `Pertemuan::with('komsel')->where(...)->orderBy('tanggal','desc')->paginate(10)`
   - `create()`:
     - Jika admin → tampilkan dropdown semua komsel
     - Jika pemimpin/sekretaris → auto-set komsel_id dari komsel miliknya
   - `store(Request $request)`:
     - Validasi: topik_firman required, tanggal required|date, waktu_mulai required, waktu_selesai required|after:waktu_mulai
     - Hitung total_peserta = jumlah anggota komsel saat ini
     - Pertemuan::create([..., total_peserta => $count, total_hadir => 0, persentase_kehadiran => 0])
     - Auto-generate record kehadiran untuk semua anggota komsel dengan status 'alpha' (default)
   - `show(Pertemuan $pertemuan)`:
     - Load kehadirans with jemaat
     - Tampilkan detail + daftar kehadiran + tombol aksi absensi
   - `edit(Pertemuan $pertemuan)` → form edit (cek otorisasi komsel)
   - `update(Request $request, Pertemuan $pertemuan)` → update field, recalculate jika perlu
   - `destroy(Pertemuan $pertemuan)` → cascade delete kehadiran

3. **Auto-generate kehadiran** (di method `store`):
   ```php
   // Setelah pertemuan dibuat:
   $anggota = $pertemuan->komsel->jemaats;
   foreach ($anggota as $jemaat) {
       Kehadiran::create([
           'pertemuan_id' => $pertemuan->id,
           'jemaat_id' => $jemaat->id,
           'status_kehadiran' => 'alpha', // default tidak hadir
       ]);
   }
   ```

4. **Buat method input absensi manual** (fallback):
   ```php
   // Method: updateKehadiran(Request $request, Pertemuan $pertemuan)
   // - Menerima array: [{jemaat_id, status_kehadiran, evaluasi}]
   // - Update setiap record kehadiran
   // - Recalculate total_hadir dan persentase_kehadiran
   ```

5. **Buat Views**:
   - `pertemuans/index.blade.php` — daftar pertemuan + filter
   - `pertemuans/create.blade.php` — form buat pertemuan baru
   - `pertemuans/edit.blade.php` — form edit
   - `pertemuans/show.blade.php` — detail + daftar kehadiran + tombol absensi

6. **Testing**: Buat pertemuan, pastikan kehadiran auto-generated, edit, hapus

---

## 6. Modul Registrasi Wajah

### 🔵 Prompt 6.1 — Registrasi Wajah Jemaat

```
Buatkan fitur registrasi wajah jemaat yang bisa dilakukan oleh Pemimpin atau Sekretaris. 
Fitur ini menangkap/mengupload foto wajah jemaat, mengirimkannya ke Flask API untuk 
diproses (deteksi wajah + ekstraksi embedding), lalu menyimpan embedding ke database.

Alur Registrasi Wajah:
1. Pemimpin/Sekretaris memilih jemaat yang ingin diregistrasi wajahnya
2. Pemimpin/Sekretaris bisa:
   a. Mengambil foto langsung via webcam (open cam)
   b. Mengupload file foto yang sudah ada
3. Foto dikirim ke Flask API endpoint POST /api/register-face
4. Flask API melakukan:
   - Deteksi wajah menggunakan YOLOv12 (harus tepat 1 wajah terdeteksi)
   - Crop wajah berdasarkan bounding box
   - Preprocessing: BGR→RGB conversion
   - Ekstraksi embedding menggunakan DINOv2
   - L2 Normalization pada embedding vector
5. Flask API mengembalikan: embedding_vector (array float 768 dimensi) + cropped face image
6. Laravel menyimpan:
   - embedding_vector ke tabel faces.embedding_vector (sebagai JSON string)
   - image_path → simpan gambar wajah crop ke MinIO S3 atau local storage
   - is_primary → true jika ini face pertama user, false jika tambahan
7. Satu jemaat bisa memiliki beberapa foto wajah (variasi sudut/pencahayaan) 
   untuk meningkatkan akurasi recognition

UI Requirements:
- Halaman dengan daftar jemaat + status registrasi wajah (sudah/belum)
- Klik "Registrasi Wajah" → modal dengan opsi webcam atau upload
- Preview foto sebelum submit
- Tampilkan bounding box dan confidence setelah deteksi
- Feedback: sukses/gagal (misal: "Wajah tidak terdeteksi", "Lebih dari 1 wajah terdeteksi")

Endpoint Flask: POST /api/register-face
Request: multipart/form-data {image: file, jemaat_id: int}
Response: {success: bool, embedding: float[], image_path: string, confidence: float}
```

#### 📝 Step-by-Step Implementasi:

1. **Buat Controller Laravel** — `FaceRegistrationController`
   ```php
   // Method: index() → daftar jemaat + status face registration
   // Method: showRegisterForm(User $jemaat) → halaman registrasi untuk jemaat tertentu
   // Method: store(Request $request) → kirim foto ke Flask API, simpan hasil ke DB
   // Method: destroy(Face $face) → hapus face data
   ```

2. **Implementasi `store` method** (komunikasi Laravel → Flask):
   ```php
   public function store(Request $request) {
       $request->validate(['image' => 'required|image|max:5120', 'jemaat_id' => 'required|exists:users,id']);
       
       // Kirim ke Flask API
       $response = Http::attach('image', file_get_contents($request->file('image')), 'face.jpg')
           ->post(config('services.flask_api.url') . '/api/register-face', [
               'jemaat_id' => $request->jemaat_id,
           ]);
       
       if ($response->successful() && $response->json('success')) {
           $data = $response->json('data');
           
           $isPrimary = !Face::where('jemaat_id', $request->jemaat_id)->exists();
           
           Face::create([
               'jemaat_id' => $request->jemaat_id,
               'image_path' => $data['image_path'],
               'embedding_vector' => json_encode($data['embedding']),
               'is_primary' => $isPrimary,
           ]);
           
           return redirect()->back()->with('success', 'Wajah berhasil diregistrasi!');
       }
       
       return redirect()->back()->with('error', $response->json('message') ?? 'Gagal registrasi wajah');
   }
   ```

3. **Implementasi Flask API endpoint** (`/api/register-face`):
   ```python
   @app.route('/api/register-face', methods=['POST'])
   def register_face():
       image = request.files['image']
       jemaat_id = request.form['jemaat_id']
       
       # 1. Read image
       img_array = np.frombuffer(image.read(), np.uint8)
       img = cv2.imdecode(img_array, cv2.IMREAD_COLOR)
       
       # 2. Detect face with YOLOv12
       detections = yolo_detector.detect(img)
       if len(detections) == 0:
           return jsonify(success=False, message="Tidak ada wajah terdeteksi")
       if len(detections) > 1:
           return jsonify(success=False, message="Lebih dari 1 wajah terdeteksi. Pastikan hanya 1 wajah.")
       
       # 3. Crop face
       bbox = detections[0]['bbox']
       face_crop = img[bbox[1]:bbox[3], bbox[0]:bbox[2]]
       
       # 4. Preprocess: BGR → RGB
       face_rgb = cv2.cvtColor(face_crop, cv2.COLOR_BGR2RGB)
       
       # 5. Extract embedding with DINOv2
       embedding = dino_extractor.extract(face_rgb)  # Returns normalized 768-dim vector
       
       # 6. L2 Normalize
       embedding = embedding / np.linalg.norm(embedding)
       
       # 7. Save cropped face to MinIO S3
       image_path = storage_service.upload(face_crop, f"faces/{jemaat_id}/{uuid4()}.jpg")
       
       return jsonify(
           success=True,
           data={
               'embedding': embedding.tolist(),
               'image_path': image_path,
               'confidence': detections[0]['confidence']
           }
       )
   ```

4. **Buat View dengan Webcam support** (JavaScript):
   ```javascript
   // - Tombol "Buka Kamera" → navigator.mediaDevices.getUserMedia({video: true})
   // - Render video stream di <video> element
   // - Tombol "Capture" → canvas.drawImage(video) → canvas.toBlob() → set ke file input
   // - Tombol "Upload Foto" → standard file input
   // - Preview gambar sebelum submit
   // - Submit via form atau AJAX
   ```

5. **Buat halaman daftar wajah terdaftar per jemaat**:
   - Grid/list foto wajah yang sudah terdaftar
   - Tombol "Tambah Wajah Baru" dan "Hapus" per foto
   - Badge "Primary" untuk wajah utama

6. **Testing**: Register wajah via webcam, upload, cek embedding tersimpan, register multiple faces

---

## 7. Modul Deteksi & Pengenalan Wajah (Flask API)

### 🔵 Prompt 7.1 — Pipeline Deteksi Wajah YOLOv12

```
Buatkan modul deteksi wajah menggunakan YOLOv12 pada Flask API. Modul ini bertanggung 
jawab mendeteksi semua wajah dalam sebuah gambar/frame dan mengembalikan bounding box 
beserta confidence score.

Spesifikasi YOLOv12 Face Detection:
- Model: YOLOv12 dari ultralytics (gunakan model yang sudah pre-trained untuk face detection)
- Input: gambar (numpy array BGR dari OpenCV) 
- Output per deteksi:
  • Bounding box: [x1, y1, x2, y2] (pixel coordinates)
  • Confidence score: float 0-1 (tingkat keyakinan deteksi)
  • Class: "face"
- Bisa mendeteksi multiple faces dalam satu gambar (group photo)
- Minimum confidence threshold: 0.5 (configurable)

Implementasi sebagai class wrapper:

class YOLOFaceDetector:
    def __init__(self, model_path, confidence_threshold=0.5):
        # Load YOLOv12 model
    
    def detect(self, image: np.ndarray) -> List[Dict]:
        # Return list of {bbox, confidence, class}
    
    def detect_and_crop(self, image: np.ndarray) -> List[Dict]:
        # Return list of {bbox, confidence, cropped_face}

Tambahkan juga:
- NMS (Non-Maximum Suppression) untuk menghilangkan duplikat deteksi
- Padding pada crop (10% dari bbox) untuk menghindari wajah terpotong
- Logging untuk setiap deteksi (jumlah wajah, waktu proses)
```

#### 📝 Step-by-Step Implementasi:

1. **Install dependencies**:
   ```bash
   pip install ultralytics opencv-python-headless numpy
   ```

2. **Download/prepare YOLOv12 face detection model**:
   - Gunakan model YOLOv12 yang di-train untuk face detection
   - Atau fine-tune YOLOv12 dengan dataset face detection (WiderFace)

3. **Implementasi `YOLOFaceDetector` class**:
   ```python
   # models/yolo_detector.py
   from ultralytics import YOLO
   import numpy as np
   import logging
   import time

   class YOLOFaceDetector:
       def __init__(self, model_path='yolov12n-face.pt', confidence_threshold=0.5):
           self.model = YOLO(model_path)
           self.confidence_threshold = confidence_threshold
           self.logger = logging.getLogger(__name__)
       
       def detect(self, image: np.ndarray) -> list:
           start_time = time.time()
           results = self.model(image, conf=self.confidence_threshold)
           detections = []
           for result in results:
               for box in result.boxes:
                   detections.append({
                       'bbox': box.xyxy[0].cpu().numpy().astype(int).tolist(),
                       'confidence': float(box.conf[0]),
                       'class': 'face'
                   })
           elapsed = time.time() - start_time
           self.logger.info(f"Detected {len(detections)} faces in {elapsed:.3f}s")
           return detections
       
       def detect_and_crop(self, image: np.ndarray, padding_ratio=0.1) -> list:
           detections = self.detect(image)
           h, w = image.shape[:2]
           results = []
           for det in detections:
               x1, y1, x2, y2 = det['bbox']
               # Add padding
               pad_w = int((x2 - x1) * padding_ratio)
               pad_h = int((y2 - y1) * padding_ratio)
               x1 = max(0, x1 - pad_w)
               y1 = max(0, y1 - pad_h)
               x2 = min(w, x2 + pad_w)
               y2 = min(h, y2 + pad_h)
               cropped = image[y1:y2, x1:x2]
               results.append({**det, 'bbox': [x1,y1,x2,y2], 'cropped_face': cropped})
           return results
   ```

4. **Buat unit test** untuk verifikasi:
   - Test dengan gambar 1 wajah → harus detect 1
   - Test dengan gambar grup → harus detect multiple
   - Test dengan gambar tanpa wajah → harus return empty list
   - Test confidence threshold filtering

---

### 🔵 Prompt 7.2 — Pipeline Ekstraksi Fitur DINOv2

```
Buatkan modul feature extraction wajah menggunakan DINOv2 pada Flask API. Modul ini 
bertanggung jawab mengubah gambar wajah (cropped) menjadi embedding vector yang 
merepresentasikan identitas wajah.

Spesifikasi DINOv2 Feature Extractor:
- Model: facebook/dinov2-base (via Hugging Face transformers)
- Input: cropped face image (numpy array RGB, sudah di-crop oleh YOLOv12)
- Preprocessing pipeline:
  1. Konversi BGR → RGB (jika input masih BGR)
  2. Resize ke 224x224 piksel
  3. Normalize dengan mean=[0.485, 0.456, 0.406], std=[0.229, 0.224, 0.225]
  4. Convert ke PyTorch tensor
- Output: embedding vector 768 dimensi (float32)
- Post-processing: L2 Normalization pada embedding vector
  • Tujuan: agar threshold cosine similarity konsisten dan embedding tidak noisy

Implementasi sebagai class wrapper:

class DINOv2FaceExtractor:
    def __init__(self, model_name='facebook/dinov2-base', device='cpu'):
        # Load DINOv2 model dan processor
    
    def preprocess(self, face_image: np.ndarray) -> torch.Tensor:
        # BGR→RGB, resize, normalize, to tensor
    
    def extract(self, face_image: np.ndarray) -> np.ndarray:
        # Return L2-normalized embedding vector (768-dim)
    
    def extract_batch(self, face_images: List[np.ndarray]) -> List[np.ndarray]:
        # Batch extraction untuk multiple faces (efisiensi)
```

#### 📝 Step-by-Step Implementasi:

1. **Install dependencies**:
   ```bash
   pip install transformers torch torchvision pillow
   ```

2. **Implementasi `DINOv2FaceExtractor` class**:
   ```python
   # models/dino_extractor.py
   import torch
   import numpy as np
   from transformers import AutoImageProcessor, AutoModel
   from PIL import Image
   import cv2
   
   class DINOv2FaceExtractor:
       def __init__(self, model_name='facebook/dinov2-base', device=None):
           self.device = device or ('cuda' if torch.cuda.is_available() else 'cpu')
           self.processor = AutoImageProcessor.from_pretrained(model_name)
           self.model = AutoModel.from_pretrained(model_name).to(self.device)
           self.model.eval()
       
       def preprocess(self, face_image: np.ndarray) -> dict:
           # Step 1: BGR → RGB (jika BGR)
           if len(face_image.shape) == 3 and face_image.shape[2] == 3:
               face_rgb = cv2.cvtColor(face_image, cv2.COLOR_BGR2RGB)
           else:
               face_rgb = face_image
           
           # Step 2: Convert to PIL Image
           pil_image = Image.fromarray(face_rgb)
           
           # Step 3: Process with DINOv2 processor (auto resize 224x224 + normalize)
           inputs = self.processor(images=pil_image, return_tensors="pt")
           return {k: v.to(self.device) for k, v in inputs.items()}
       
       def extract(self, face_image: np.ndarray) -> np.ndarray:
           inputs = self.preprocess(face_image)
           with torch.no_grad():
               outputs = self.model(**inputs)
               # Use CLS token embedding
               embedding = outputs.last_hidden_state[:, 0, :].cpu().numpy().flatten()
           
           # Step 4: L2 Normalization
           norm = np.linalg.norm(embedding)
           if norm > 0:
               embedding = embedding / norm
           
           return embedding  # 768-dimensional normalized vector
       
       def extract_batch(self, face_images: list) -> list:
           embeddings = []
           for face in face_images:
               embeddings.append(self.extract(face))
           return embeddings
   ```

3. **Verifikasi output dimensi**: assert `embedding.shape == (768,)`

4. **Verifikasi L2 normalisasi**: assert `np.linalg.norm(embedding) ≈ 1.0`

5. **Performance benchmark**: Catat waktu per-extraction untuk evaluasi

---

### 🔵 Prompt 7.3 — Cosine Similarity Matching

```
Buatkan modul pencocokan wajah menggunakan Cosine Similarity pada Flask API. Modul ini 
membandingkan embedding wajah input dengan semua embedding yang tersimpan di database 
untuk menentukan identitas wajah.

Spesifikasi Cosine Similarity Matching:
- Input: embedding vector wajah yang baru terdeteksi (768-dim, L2-normalized)
- Database: semua embedding wajah terdaftar dari tabel faces
- Algoritma:
  1. Ambil semua embedding dari database
  2. Hitung cosine similarity antara input dan setiap embedding DB
  3. Temukan similarity tertinggi
  4. Bandingkan dengan threshold

Aturan pencocokan:
- Jika similarity_score >= threshold → wajah DIKENALI → return identitas (nama + jemaat_id)
- Jika similarity_score < threshold → wajah TIDAK DIKENALI → return "Tamu"
- Threshold default: 0.6 (configurable)
- Jika satu jemaat memiliki multiple face embeddings, cari yang similarity-nya tertinggi

Formula Cosine Similarity:
cos_sim(A, B) = (A · B) / (||A|| × ||B||)
Karena embedding sudah L2-normalized, maka:
cos_sim(A, B) = A · B (dot product saja)

Output:
{
  matched: bool,
  identity: {jemaat_id: int, nama: string} | null,
  score: float,
  all_scores: [{jemaat_id, nama, score}]  // top-5 untuk debugging
}
```

#### 📝 Step-by-Step Implementasi:

1. **Implementasi `SimilarityMatcher` class**:
   ```python
   # services/similarity.py
   import numpy as np
   from scipy.spatial.distance import cosine
   
   class SimilarityMatcher:
       def __init__(self, threshold=0.6):
           self.threshold = threshold
       
       def cosine_similarity(self, embedding_a, embedding_b):
           """Hitung cosine similarity antara 2 embedding."""
           return float(np.dot(embedding_a, embedding_b))  # Karena sudah L2-normalized
       
       def match(self, input_embedding, db_embeddings):
           """
           Match input embedding terhadap semua embedding di database.
           
           Args:
               input_embedding: np.ndarray (768,) — L2-normalized
               db_embeddings: list of dict {jemaat_id, nama, embedding}
           
           Returns:
               dict {matched, identity, score, all_scores}
           """
           scores = []
           for entry in db_embeddings:
               score = self.cosine_similarity(input_embedding, entry['embedding'])
               scores.append({
                   'jemaat_id': entry['jemaat_id'],
                   'nama': entry['nama'],
                   'score': score
               })
           
           # Sort by score descending
           scores.sort(key=lambda x: x['score'], reverse=True)
           
           best_match = scores[0] if scores else None
           
           if best_match and best_match['score'] >= self.threshold:
               return {
                   'matched': True,
                   'identity': {
                       'jemaat_id': best_match['jemaat_id'],
                       'nama': best_match['nama']
                   },
                   'score': best_match['score'],
                   'all_scores': scores[:5]
               }
           else:
               return {
                   'matched': False,
                   'identity': None,
                   'score': best_match['score'] if best_match else 0.0,
                   'all_scores': scores[:5]
               }
   ```

2. **Service untuk load embeddings dari database**:
   ```python
   # services/face_service.py
   import psycopg2, json, numpy as np
   
   class FaceService:
       def __init__(self, db_config):
           self.db_config = db_config
       
       def get_all_embeddings(self, komsel_id=None):
           """Load semua embedding dari DB, optional filter by komsel_id."""
           conn = psycopg2.connect(**self.db_config)
           cur = conn.cursor()
           
           query = """
               SELECT f.jemaat_id, u.nama, f.embedding_vector 
               FROM faces f 
               JOIN users u ON f.jemaat_id = u.id
               WHERE u.status = 'aktif'
           """
           if komsel_id:
               query += " AND f.jemaat_id IN (SELECT jemaat_id FROM detail_komsels WHERE komsel_id = %s)"
               cur.execute(query, (komsel_id,))
           else:
               cur.execute(query)
           
           results = []
           for row in cur.fetchall():
               results.append({
                   'jemaat_id': row[0],
                   'nama': row[1],
                   'embedding': np.array(json.loads(row[2]))
               })
           
           conn.close()
           return results
   ```

3. **Integrasi ke endpoint `/api/recognize-faces`**:
   ```python
   @app.route('/api/recognize-faces', methods=['POST'])
   def recognize_faces():
       image = request.files['image']
       komsel_id = request.form.get('komsel_id')
       
       img = decode_image(image)
       
       # 1. Detect faces
       face_detections = yolo_detector.detect_and_crop(img)
       
       # 2. Load DB embeddings
       db_embeddings = face_service.get_all_embeddings(komsel_id)
       
       # 3. For each detected face, extract embedding & match
       results = []
       for det in face_detections:
           embedding = dino_extractor.extract(det['cropped_face'])
           match_result = similarity_matcher.match(embedding, db_embeddings)
           results.append({
               'bbox': det['bbox'],
               'detection_confidence': det['confidence'],
               **match_result
           })
       
       return jsonify(success=True, data={'faces': results, 'total_detected': len(results)})
   ```

4. **Testing dengan berbagai skenario threshold**

---

## 8. Modul Absensi Otomatis Berbasis Wajah

### 🔵 Prompt 8.1 — Absensi Via Kamera (Real-time) dan Upload Foto

```
Buatkan fitur absensi otomatis berbasis pengenalan wajah yang terintegrasi antara 
Laravel frontend dan Flask API backend. Fitur ini digunakan oleh Pemimpin/Sekretaris 
saat pertemuan Komunitas Sel berlangsung.

Alur Kerja Absensi:

A. ABSENSI VIA KAMERA (Open Cam):
1. Pemimpin/Sekretaris masuk ke halaman detail pertemuan → klik "Mulai Absensi Kamera"
2. Browser membuka webcam (navigator.mediaDevices.getUserMedia)
3. Tampilkan video stream di halaman web
4. User klik tombol "Capture & Recognize" untuk mengambil snapshot frame
5. Frame dikirim ke Flask API POST /api/recognize-faces
6. Flask API melakukan:
   a. Deteksi semua wajah di frame menggunakan YOLOv12
   b. Crop setiap wajah berdasarkan bounding box
   c. Preprocessing: BGR→RGB conversion
   d. Ekstraksi embedding setiap wajah menggunakan DINOv2
   e. L2 Normalization pada setiap embedding
   f. Pencocokan setiap embedding dengan database menggunakan Cosine Similarity
7. Flask API return: list hasil recognition per wajah
8. Laravel menampilkan hasil:
   - Gambar frame dengan bounding box (warna hijau=dikenali, merah=tamu)
   - Nama di atas setiap bounding box (atau "Tamu" jika tidak dikenali)
   - Confidence score di bawah nama
9. User mengkonfirmasi hasil → klik "Simpan Absensi"
10. Laravel update tabel kehadirans:
    - Wajah dikenali → status_kehadiran = 'hadir', waktu_kehadiran = now(), confidence_score = skor
    - Wajah tidak dikenali → simpan gambar wajah ke bucket "unknown-faces" MinIO S3
11. Update pertemuan: recalculate total_hadir dan persentase_kehadiran

B. ABSENSI VIA UPLOAD FOTO:
1. Sama seperti di atas, tapi user upload gambar (misal: foto grup pertemuan)
2. Gambar dikirim ke Flask API POST /api/batch-recognize
3. Proses sama: detect → crop → preprocess → extract → match
4. Tampilkan hasil dan konfirmasi

C. INPUT ABSENSI MANUAL (Fallback):
1. Halaman form dengan daftar semua anggota komsel
2. Checkbox/dropdown status kehadiran per anggota: hadir/izin/sakit/alpha
3. Kolom evaluasi (opsional per anggota)
4. Submit → update kehadirans → recalculate persentase

UI Requirements:
- Tampilan real-time webcam stream (besar, jelas)
- Tombol capture yang prominent
- Overlay bounding box dan nama pada gambar hasil
- Tabel hasil recognition: Foto Wajah (crop), Nama, Status, Confidence, Aksi
- Progress indicator saat menunggu response API
- Responsif (bisa diakses dari laptop maupun tablet)

Tabel yang diupdate: kehadirans, pertemuans
Route: /pemimpin/pertemuans/{id}/absensi
```

#### 📝 Step-by-Step Implementasi:

1. **Buat `AbsensiController`**:
   ```php
   // Method: showAbsensiPage(Pertemuan $pertemuan)
   //   → return view halaman absensi (webcam + upload + manual)
   
   // Method: recognizeFromCamera(Request $request, Pertemuan $pertemuan)
   //   → terima captured frame, kirim ke Flask API, return JSON hasil recognition
   
   // Method: recognizeFromUpload(Request $request, Pertemuan $pertemuan)
   //   → terima uploaded photo, kirim ke Flask API, return JSON hasil
   
   // Method: saveAbsensi(Request $request, Pertemuan $pertemuan)
   //   → terima confirmed recognition results, update kehadirans
   
   // Method: manualAbsensi(Request $request, Pertemuan $pertemuan)
   //   → terima form manual input, update kehadirans
   ```

2. **Implementasi komunikasi Laravel → Flask**:
   ```php
   public function recognizeFromCamera(Request $request, Pertemuan $pertemuan) {
       $request->validate(['image' => 'required|string']); // base64 dari canvas
       
       $imageData = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $request->image));
       
       $response = Http::attach('image', $imageData, 'capture.jpg')
           ->post(config('services.flask_api.url') . '/api/recognize-faces', [
               'komsel_id' => $pertemuan->komsel_id,
           ]);
       
       return response()->json($response->json());
   }
   ```

3. **Implementasi `saveAbsensi`** (setelah user konfirmasi):
   ```php
   public function saveAbsensi(Request $request, Pertemuan $pertemuan) {
       $results = $request->input('results'); // [{jemaat_id, score, status}]
       
       foreach ($results as $result) {
           if ($result['jemaat_id']) {
               Kehadiran::where('pertemuan_id', $pertemuan->id)
                   ->where('jemaat_id', $result['jemaat_id'])
                   ->update([
                       'status_kehadiran' => 'hadir',
                       'waktu_kehadiran' => now(),
                       'confidence_score' => $result['score'],
                   ]);
           }
       }
       
       // Recalculate
       $totalHadir = $pertemuan->kehadirans()->where('status_kehadiran', 'hadir')->count();
       $totalPeserta = $pertemuan->total_peserta;
       $pertemuan->update([
           'total_hadir' => $totalHadir,
           'persentase_kehadiran' => $totalPeserta > 0 ? ($totalHadir / $totalPeserta) * 100 : 0,
       ]);
       
       return redirect()->route('pertemuans.show', $pertemuan)
           ->with('success', "Absensi berhasil! $totalHadir/$totalPeserta hadir.");
   }
   ```

4. **Buat View Absensi** (`pertemuans/absensi.blade.php`):
   ```html
   <!-- Tab 1: Kamera -->
   <!-- - <video> element untuk webcam stream -->
   <!-- - <canvas> hidden untuk capture frame -->
   <!-- - Tombol "Capture & Recognize" -->
   <!-- - Area hasil: gambar + overlay bounding box + tabel identitas -->
   
   <!-- Tab 2: Upload Foto -->
   <!-- - File input untuk upload gambar -->
   <!-- - Preview + hasil recognition -->
   
   <!-- Tab 3: Input Manual -->
   <!-- - Tabel anggota komsel dengan dropdown status -->
   ```

5. **JavaScript untuk webcam** (`resources/js/absensi.js`):
   ```javascript
   // Inisialisasi webcam
   async function startCamera() {
       const stream = await navigator.mediaDevices.getUserMedia({ 
           video: { width: 1280, height: 720, facingMode: 'user' } 
       });
       videoElement.srcObject = stream;
   }
   
   // Capture frame
   function captureFrame() {
       canvas.width = video.videoWidth;
       canvas.height = video.videoHeight;
       canvas.getContext('2d').drawImage(video, 0, 0);
       return canvas.toDataURL('image/jpeg', 0.9);
   }
   
   // Kirim ke server + tampilkan hasil
   async function recognizeFaces() {
       showLoading();
       const imageBase64 = captureFrame();
       const response = await fetch(`/pemimpin/pertemuans/${pertemuanId}/recognize-camera`, {
           method: 'POST',
           headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken},
           body: JSON.stringify({ image: imageBase64 })
       });
       const data = await response.json();
       displayResults(data);
       hideLoading();
   }
   
   // Tampilkan bounding box + nama pada canvas
   function displayResults(data) {
       const ctx = resultCanvas.getContext('2d');
       ctx.drawImage(capturedImage, 0, 0);
       data.data.faces.forEach(face => {
           const [x1, y1, x2, y2] = face.bbox;
           ctx.strokeStyle = face.matched ? '#00FF00' : '#FF0000';
           ctx.lineWidth = 3;
           ctx.strokeRect(x1, y1, x2-x1, y2-y1);
           ctx.fillStyle = face.matched ? '#00FF00' : '#FF0000';
           ctx.font = '16px Arial';
           ctx.fillText(face.matched ? face.identity.nama : 'Tamu', x1, y1-5);
       });
       populateResultTable(data.data.faces);
   }
   ```

6. **Testing menyeluruh**:
   - Absensi 1 orang → 1 wajah dikenali
   - Absensi grup → multiple wajah terdeteksi dan dikenali
   - Wajah tidak terdaftar → ditandai "Tamu"
   - Konfirmasi → data kehadiran tersimpan
   - Persentase ter-update

---

## 9. Modul Laporan Kehadiran & Persentase

### 🔵 Prompt 9.1 — Laporan Kehadiran per Pertemuan dan per Jemaat

```
Buatkan fitur laporan kehadiran yang komprehensif untuk Pemimpin, Sekretaris, dan Admin. 
Laporan ini menyediakan data kehadiran dan persentase kehadiran jemaat yang diperlukan 
sebagai bahan evaluasi dan syarat pendaftaran pelayanan gereja.

Catatan penting dari skripsi:
"Persentase kehadiran jemaat di Komunitas Sel tidak boleh di bawah 50% terhitung 
selama empat bulan terakhir, karena merupakan syarat agar jemaat bisa mendaftar 
untuk pelayanan gereja."

Fitur Laporan:

1. LAPORAN PER PERTEMUAN:
- Pilih pertemuan → tampilkan daftar kehadiran seluruh anggota
- Kolom: No, Nama Jemaat, Status Kehadiran, Waktu Hadir, Confidence Score, Evaluasi
- Summary: Total Hadir / Total Peserta = X% Kehadiran
- Export ke PDF/Excel (opsional)

2. LAPORAN PER JEMAAT (Riwayat Kehadiran):
- Pilih jemaat → tampilkan semua riwayat kehadiran
- Kolom: No, Tanggal Pertemuan, Topik Firman, Status Kehadiran, Waktu Hadir
- Ringkasan: Total pertemuan diikuti, total hadir, total izin, total sakit, total alpha
- Persentase kehadiran overall dan per periode (4 bulan terakhir)

3. LAPORAN PERSENTASE KEHADIRAN (Highlight Skripsi):
- Tabel semua jemaat dengan persentase kehadiran 4 bulan terakhir
- Kolom: No, Nama, Komsel, Total Pertemuan (4 bln), Total Hadir, Persentase, Status Eligibilitas
- Status Eligibilitas:
  • ✅ Eligible (≥ 50%) — boleh mendaftar pelayanan
  • ❌ Tidak Eligible (< 50%) — belum memenuhi syarat
- Highlight visual: hijau untuk eligible, merah untuk tidak eligible
- Filter per komunitas sel
- Sorting berdasarkan persentase (ascending/descending)

4. DASHBOARD STATISTIK (untuk Admin):
- Total jemaat aktif
- Total komunitas sel aktif
- Total pertemuan bulan ini
- Rata-rata persentase kehadiran per komsel
- Grafik trend kehadiran per bulan (line chart)
- Pie chart distribusi status kehadiran

Tabel: kehadirans, pertemuans, users, komsels
Route: /admin/reports/*, /pemimpin/reports/*
```

#### 📝 Step-by-Step Implementasi:

1. **Buat `ReportController`**:
   ```php
   // Method: pertemuanReport(Pertemuan $pertemuan)
   //   → detail kehadiran per pertemuan
   
   // Method: jemaatReport(User $jemaat)
   //   → riwayat kehadiran per jemaat
   
   // Method: eligibilityReport(Request $request)
   //   → tabel persentase kehadiran 4 bulan terakhir + status eligibilitas
   
   // Method: dashboardStats()
   //   → statistik keseluruhan untuk dashboard admin
   ```

2. **Query persentase 4 bulan terakhir** (core logic):
   ```php
   public function eligibilityReport(Request $request) {
       $fourMonthsAgo = now()->subMonths(4);
       
       $jemaats = User::where('role', 'jemaat')
           ->where('status', 'aktif')
           ->with(['kehadirans' => function ($q) use ($fourMonthsAgo) {
               $q->whereHas('pertemuan', function ($pq) use ($fourMonthsAgo) {
                   $pq->where('tanggal', '>=', $fourMonthsAgo);
               });
           }])
           ->get()
           ->map(function ($jemaat) {
               $kehadirans = $jemaat->kehadirans;
               $totalPertemuan = $kehadirans->count();
               $totalHadir = $kehadirans->where('status_kehadiran', 'hadir')->count();
               $persentase = $totalPertemuan > 0 ? ($totalHadir / $totalPertemuan) * 100 : 0;
               
               return [
                   'id' => $jemaat->id,
                   'nama' => $jemaat->nama,
                   'komsel' => $jemaat->komsels->pluck('nama_komsel')->implode(', '),
                   'total_pertemuan' => $totalPertemuan,
                   'total_hadir' => $totalHadir,
                   'persentase' => round($persentase, 1),
                   'eligible' => $persentase >= 50,
               ];
           });
       
       return view('reports.eligibility', compact('jemaats'));
   }
   ```

3. **Buat Views**:
   - `reports/pertemuan.blade.php` — daftar kehadiran per pertemuan
   - `reports/jemaat.blade.php` — riwayat kehadiran per jemaat
   - `reports/eligibility.blade.php` — tabel eligibilitas pelayanan
   - `reports/dashboard.blade.php` — dashboard statistik

4. **Implementasi grafik** (menggunakan Chart.js atau ApexCharts):
   ```javascript
   // Trend kehadiran per bulan (line chart)
   // Distribusi status kehadiran (pie chart)
   // Rata-rata kehadiran per komsel (bar chart)
   ```

5. **Export PDF** (opsional, menggunakan DomPDF atau Snappy):
   ```bash
   composer require barryvdh/laravel-dompdf
   ```

6. **Testing**: Generate data kehadiran, cek perhitungan persentase, cek eligibilitas

---

## 10. Modul Dashboard

### 🔵 Prompt 10.1 — Dashboard Per Role

```
Buatkan halaman dashboard yang berbeda untuk setiap role pengguna:

DASHBOARD ADMIN (/admin/dashboard):
- Kartu statistik: Total Jemaat Aktif, Total Komsel, Total Pertemuan Bulan Ini, 
  Rata-rata Kehadiran
- Grafik trend kehadiran 6 bulan terakhir (line chart)
- Tabel komsel dengan persentase kehadiran rata-rata (sortable)
- Daftar pertemuan terbaru (5 terakhir)
- Quick links: Kelola User, Kelola Komsel, Lihat Laporan

DASHBOARD PEMIMPIN (/pemimpin/dashboard):
- Kartu: Jumlah Anggota Komsel, Total Pertemuan, Pertemuan Bulan Ini, 
  Rata-rata Kehadiran Komsel
- Daftar pertemuan terbaru di komselnya
- Grafik kehadiran per pertemuan (bar chart)
- Tombol cepat: Buat Pertemuan, Mulai Absensi, Registrasi Wajah
- Daftar anggota yang persentase kehadirannya rendah (< 50%)

DASHBOARD SEKRETARIS (/sekretaris/dashboard):
- Sama dengan dashboard pemimpin

DASHBOARD JEMAAT (/jemaat/dashboard):
- Kartu: Persentase Kehadiran 4 Bulan Terakhir, Total Pertemuan Diikuti, 
  Status Eligibilitas Pelayanan
- Riwayat kehadiran terbaru (10 terakhir)
- Kalender pertemuan yang akan datang
- Info komsel yang diikuti

Gunakan chart library (Chart.js atau ApexCharts) untuk grafik.
Desain modern, responsive, dengan warna-warna yang informatif.
```

#### 📝 Step-by-Step Implementasi:

1. **Buat `DashboardController`** per role atau satu controller dengan logika role-based:
   ```php
   // Method: adminDashboard() → stats + charts data + recent pertemuans
   // Method: pemimpinDashboard() → stats komsel milik + charts + alerts
   // Method: sekretarisDashboard() → sama dengan pemimpin
   // Method: jemaatDashboard() → personal stats + riwayat + eligibilitas
   ```

2. **Query statistik per dashboard**:
   ```php
   // Admin:
   $totalJemaat = User::where('role','jemaat')->where('status','aktif')->count();
   $totalKomsel = Komsel::where('status','aktif')->count();
   $pertemuanBulanIni = Pertemuan::whereMonth('tanggal', now()->month)->count();
   $rataKehadiran = Pertemuan::whereMonth('tanggal', now()->month)->avg('persentase_kehadiran');
   
   // Pemimpin/Sekretaris:
   $komselId = auth()->user()->komsels->first()->id; // komsel miliknya
   $jumlahAnggota = Komsel::find($komselId)->jemaats()->count();
   // ... dst
   
   // Jemaat:
   $persentase4Bulan = $this->hitungPersentase4Bulan(auth()->user());
   $eligible = $persentase4Bulan >= 50;
   ```

3. **Buat Views** + include JavaScript untuk charts

4. **Testing**: Verifikasi data statistik sesuai dengan data di database

---

## 11. Modul Riwayat Kehadiran Jemaat

### 🔵 Prompt 11.1 — Halaman Riwayat Kehadiran untuk Role Jemaat

```
Buatkan halaman riwayat kehadiran yang hanya bisa diakses oleh jemaat yang sedang 
login. Halaman ini menampilkan seluruh riwayat kehadiran jemaat tersebut di setiap 
pertemuan Komunitas Sel.

Fitur:
- Tabel riwayat kehadiran:
  • Kolom: No, Tanggal, Topik Firman, Nama Komsel, Status Kehadiran, Waktu Hadir
  • Status ditampilkan dengan badge berwarna:
    - Hadir → hijau
    - Izin → kuning  
    - Sakit → biru
    - Alpha → merah
- Filter berdasarkan periode (bulan/tahun)
- Filter berdasarkan status kehadiran
- Pagination

Ringkasan Statistik (di atas tabel):
- Persentase Kehadiran Overall: X%
- Persentase Kehadiran 4 Bulan Terakhir: X% (dengan indikator ≥50% atau <50%)
- Status Eligibilitas Pelayanan: ✅ Eligible / ❌ Belum Eligible
- Breakdown: Hadir (X), Izin (X), Sakit (X), Alpha (X)

Jemaat HANYA bisa melihat data miliknya sendiri (tidak bisa akses data jemaat lain).

Route: /jemaat/kehadiran
Controller: Jemaat/KehadiranController
View: jemaat/kehadiran/index.blade.php
```

#### 📝 Step-by-Step Implementasi:

1. **Buat `Jemaat/KehadiranController`**:
   ```php
   public function index(Request $request) {
       $jemaat = auth()->user();
       
       // Query riwayat kehadiran
       $query = Kehadiran::where('jemaat_id', $jemaat->id)
           ->with('pertemuan.komsel')
           ->orderBy('created_at', 'desc');
       
       // Filter periode
       if ($request->bulan && $request->tahun) {
           $query->whereHas('pertemuan', function ($q) use ($request) {
               $q->whereMonth('tanggal', $request->bulan)
                  ->whereYear('tanggal', $request->tahun);
           });
       }
       
       // Filter status
       if ($request->status) {
           $query->where('status_kehadiran', $request->status);
       }
       
       $kehadirans = $query->paginate(10);
       
       // Statistik overall
       $allKehadirans = Kehadiran::where('jemaat_id', $jemaat->id)->get();
       $stats = [
           'total' => $allKehadirans->count(),
           'hadir' => $allKehadirans->where('status_kehadiran', 'hadir')->count(),
           'izin' => $allKehadirans->where('status_kehadiran', 'izin')->count(),
           'sakit' => $allKehadirans->where('status_kehadiran', 'sakit')->count(),
           'alpha' => $allKehadirans->where('status_kehadiran', 'alpha')->count(),
       ];
       $stats['persentase_overall'] = $stats['total'] > 0 
           ? round(($stats['hadir'] / $stats['total']) * 100, 1) : 0;
       
       // Persentase 4 bulan terakhir
       $fourMonthsKehadirans = Kehadiran::where('jemaat_id', $jemaat->id)
           ->whereHas('pertemuan', fn($q) => $q->where('tanggal', '>=', now()->subMonths(4)))
           ->get();
       $total4 = $fourMonthsKehadirans->count();
       $hadir4 = $fourMonthsKehadirans->where('status_kehadiran', 'hadir')->count();
       $stats['persentase_4bulan'] = $total4 > 0 ? round(($hadir4 / $total4) * 100, 1) : 0;
       $stats['eligible'] = $stats['persentase_4bulan'] >= 50;
       
       return view('jemaat.kehadiran.index', compact('kehadirans', 'stats'));
   }
   ```

2. **Buat View** dengan badge, filter, statistik cards, dan pagination

3. **Pastikan keamanan**: Middleware `role:jemaat` + hanya data milik sendiri

---

## 12. Modul Manajemen Tamu (Unknown Face)

### 🔵 Prompt 12.1 — Penanganan Wajah Tidak Dikenali (Tamu)

```
Buatkan fitur penanganan wajah yang tidak dikenali oleh sistem (terdeteksi sebagai "Tamu") 
saat proses absensi berlangsung.

Alur:
1. Saat absensi wajah, jika ada wajah yang similarity score-nya < threshold, 
   wajah tersebut ditandai sebagai "Tamu"
2. Gambar wajah tamu yang sudah di-crop disimpan ke MinIO S3 bucket "unknown-faces"
3. Di halaman detail pertemuan, tampilkan section "Wajah Tidak Dikenali" 
   dengan gambar-gambar tamu
4. Pemimpin/Sekretaris bisa:
   a. Mengabaikan (bukan anggota, memang tamu)
   b. Mendaftarkan sebagai jemaat baru → alur registrasi wajah baru
   c. Mencocokkan manual ke jemaat existing yang belum registrasi wajah

Data yang disimpan untuk wajah tamu:
- Gambar cropped face (di MinIO S3)
- Pertemuan_id (kapan terdeteksi)
- Timestamp deteksi
- Similarity scores terhadap database (untuk debugging)

Tabel baru (opsional): unknown_faces
- id, pertemuan_id, image_path, top_similarity_score, created_at

Route: /pemimpin/pertemuans/{id}/unknown-faces
```

#### 📝 Step-by-Step Implementasi:

1. **Buat migration `unknown_faces`** (opsional):
   ```php
   Schema::create('unknown_faces', function (Blueprint $table) {
       $table->id();
       $table->foreignId('pertemuan_id')->constrained('pertemuans')->onDelete('cascade');
       $table->string('image_path');
       $table->float('top_similarity_score')->nullable();
       $table->timestamps();
   });
   ```

2. **Modifikasi proses absensi** untuk menyimpan wajah tamu ke MinIO S3 dan database

3. **Buat view section** di detail pertemuan untuk menampilkan wajah tamu

4. **Buat aksi** untuk mendaftarkan tamu sebagai jemaat baru

---

## 13. Pengujian & Evaluasi Sistem

### 🔵 Prompt 13.1 — Pengujian Performa Face Recognition

```
Buatkan skrip pengujian komprehensif untuk mengevaluasi performa sistem face recognition 
sesuai dengan skenario pengujian yang ada di bab skripsi.

Skenario Pengujian:

1. PENGUJIAN WAJAH TERDAFTAR vs TIDAK TERDAFTAR:
   - Test dengan wajah jemaat yang sudah registrasi → harus dikenali
   - Test dengan wajah orang yang belum registrasi → harus "Tamu"
   - Ukur: True Positive, True Negative, False Positive, False Negative

2. PENGUJIAN KONDISI PENCAHAYAAN:
   - Kondisi terang (cahaya cukup)
   - Kondisi redup (cahaya minim)
   - Kondisi backlight ringan
   - Ukur akurasi pada setiap kondisi

3. PENGUJIAN SUDUT WAJAH:
   - Frontal (menghadap lurus ke kamera)
   - Sedikit miring kiri (± 15-30 derajat)
   - Sedikit miring kanan (± 15-30 derajat)
   - Ukur akurasi pada setiap sudut

4. PENGUJIAN KONDISI WAJAH:
   - Wajah terbuka (tanpa aksesoris)
   - Wajah sebagian tertutup masker
   - Ukur akurasi pada setiap kondisi

5. PENGUJIAN DETEKSI MULTIPLE FACES:
   - Simulasi pertemuan dalam satu ruangan
   - Upload foto grup dengan beberapa orang
   - Ukur: semua wajah terdeteksi? semua dikenali dengan benar?

6. PENGUJIAN WAJAH KEMBAR IDENTIK:
   - Test dengan wajah kembar identik
   - Apakah sistem bisa membedakan atau salah identifikasi?

7. METRIK EVALUASI:
   - mAP (mean Average Precision) untuk deteksi YOLOv12
   - Precision = TP / (TP + FP)
   - Recall = TP / (TP + FN)
   - F1-Score = 2 × (Precision × Recall) / (Precision + Recall)
   - Confusion Matrix
   - ROC Curve dan AUC (opsional)

8. SURVEY KEPUASAN USER:
   - Buat kuesioner online (Google Form) untuk jemaat dan pemimpin
   - Pertanyaan mencakup:
     a. Kemudahan penggunaan sistem
     b. Kecepatan proses absensi
     c. Akurasi pengenalan wajah
     d. Desain tampilan yang mudah dipahami
     e. Kepuasan keseluruhan
   - Skala Likert 1-5

Buat skrip Python untuk automated testing dan kalkulasi metrik.
```

#### 📝 Step-by-Step Implementasi:

1. **Buat test dataset** dengan variasi:
   ```
   test_dataset/
   ├── registered/         # Wajah jemaat terdaftar
   │   ├── bright/         # Pencahayaan terang
   │   ├── dim/            # Pencahayaan redup
   │   ├── backlight/      # Backlight ringan
   │   ├── frontal/        # Sudut frontal
   │   ├── left_tilt/      # Miring kiri
   │   ├── right_tilt/     # Miring kanan
   │   ├── open_face/      # Wajah terbuka
   │   └── masked/         # Memakai masker
   ├── unregistered/       # Wajah orang yang belum terdaftar
   ├── group_photos/       # Foto grup
   └── twins/              # Wajah kembar identik
   ```

2. **Buat skrip evaluasi** (`tests/evaluate_face_recognition.py`):
   ```python
   import os, json, requests
   import numpy as np
   from sklearn.metrics import precision_score, recall_score, f1_score, confusion_matrix
   
   API_URL = "http://localhost:5000"
   
   def test_scenario(test_dir, expected_results):
       predictions = []
       ground_truths = []
       
       for image_file in os.listdir(test_dir):
           # Kirim ke API
           with open(os.path.join(test_dir, image_file), 'rb') as f:
               response = requests.post(f"{API_URL}/api/recognize-faces", files={'image': f})
           result = response.json()
           
           # Compare with ground truth
           predicted_id = result['data']['faces'][0]['identity']['jemaat_id'] if result['data']['faces'][0]['matched'] else None
           expected_id = expected_results[image_file]
           
           predictions.append(predicted_id)
           ground_truths.append(expected_id)
       
       return predictions, ground_truths
   
   def calculate_metrics(predictions, ground_truths):
       tp = sum(1 for p, g in zip(predictions, ground_truths) if p == g and p is not None)
       fp = sum(1 for p, g in zip(predictions, ground_truths) if p is not None and p != g)
       fn = sum(1 for p, g in zip(predictions, ground_truths) if p is None and g is not None)
       tn = sum(1 for p, g in zip(predictions, ground_truths) if p is None and g is None)
       
       precision = tp / (tp + fp) if (tp + fp) > 0 else 0
       recall = tp / (tp + fn) if (tp + fn) > 0 else 0
       f1 = 2 * precision * recall / (precision + recall) if (precision + recall) > 0 else 0
       
       return {'TP': tp, 'FP': fp, 'FN': fn, 'TN': tn,
               'Precision': precision, 'Recall': recall, 'F1-Score': f1}
   ```

3. **Buat skrip mAP untuk YOLOv12**:
   ```python
   # Evaluasi deteksi wajah YOLOv12 terpisah
   # Gunakan COCO-style mAP evaluation
   # Compare detected bbox vs ground truth bbox
   ```

4. **Buat template kuesioner survey**:
   - Google Form dengan 10-15 pertanyaan skala Likert
   - Pertanyaan SUS (System Usability Scale) atau custom

5. **Generate laporan evaluasi** dalam format tabel dan grafik

---

## 📊 Ringkasan Arsitektur Keseluruhan

```
┌─────────────────────────────────────────────────────────┐
│                    USER BROWSER                         │
│  (Admin / Pemimpin / Sekretaris / Jemaat)               │
│  ┌─────────────┐  ┌──────────┐  ┌───────────────────┐  │
│  │  Dashboard   │  │   CRUD   │  │  Absensi Wajah    │  │
│  │  Per Role    │  │  Pages   │  │  (Webcam/Upload)  │  │
│  └──────┬──────┘  └────┬─────┘  └────────┬──────────┘  │
└─────────┼───────────────┼────────────────┼──────────────┘
          │               │                │
          ▼               ▼                ▼
┌─────────────────────────────────────────────────────────┐
│              LARAVEL 12 (Frontend + Web API)             │
│  ┌──────────┐ ┌────────────┐ ┌────────────────────────┐ │
│  │  Auth &   │ │ Controllers│ │ Http Client            │ │
│  │ Middleware│ │ (Resource) │ │ (→ Flask API)           │ │
│  └──────────┘ └────────────┘ └───────────┬────────────┘ │
│                                          │              │
│  ┌──────────────────────────────────┐    │              │
│  │        Eloquent Models           │    │              │
│  │  User, Komsel, DetailKomsel,     │    │              │
│  │  Pertemuan, Kehadiran, Face      │    │              │
│  └────────────┬─────────────────────┘    │              │
└───────────────┼──────────────────────────┼──────────────┘
                │                          │
                ▼                          ▼
┌───────────────────────┐  ┌──────────────────────────────┐
│      PostgreSQL       │  │     FLASK REST API            │
│  ┌─────────────────┐  │  │  ┌────────────────────────┐  │
│  │ users            │  │  │  │ YOLOv12 Detector       │  │
│  │ komsels          │  │  │  │ (Face Bounding Box)    │  │
│  │ detail_komsels   │◄─┼──┤  ├────────────────────────┤  │
│  │ pertemuans       │  │  │  │ DINOv2 Extractor       │  │
│  │ faces            │  │  │  │ (768-dim Embedding)    │  │
│  │ kehadirans       │  │  │  ├────────────────────────┤  │
│  │ unknown_faces    │  │  │  │ Cosine Similarity      │  │
│  └─────────────────┘  │  │  │ (Identity Matching)    │  │
└───────────────────────┘  │  └────────────────────────┘  │
                           │               │              │
                           └───────────────┼──────────────┘
                                           │
                                           ▼
                           ┌───────────────────────────────┐
                           │         MinIO S3              │
                           │  ┌─────────────────────────┐  │
                           │  │ face-images/            │  │
                           │  │ unknown-faces/          │  │
                           │  │ temp-captures/          │  │
                           │  └─────────────────────────┘  │
                           └───────────────────────────────┘
```

---

## 📌 Konfigurasi Penting

### Laravel `.env` — Tambahan untuk Flask API:

```env
# Flask API Configuration
FLASK_API_URL=http://127.0.0.1:5000
FLASK_API_TIMEOUT=30

# MinIO S3 Configuration  
MINIO_ENDPOINT=http://127.0.0.1:9000
MINIO_ACCESS_KEY=
MINIO_SECRET_KEY=
MINIO_BUCKET_FACES=face-images
MINIO_BUCKET_UNKNOWN=unknown-faces
MINIO_BUCKET_TEMP=temp-captures

# Face Recognition Settings
FACE_SIMILARITY_THRESHOLD=0.6
FACE_DETECTION_CONFIDENCE=0.5
ELIGIBILITY_PERCENTAGE=50
ELIGIBILITY_MONTHS=4
```

### Flask `config.py`:

```python
import os

DATABASE = {
    'host': '127.0.0.1',
    'port': 5432,
    'dbname': 'skripsi_db',
    'user': 'laravel_user',
    'password': os.environ['DB_PASSWORD']
}

MINIO = {
    'endpoint': '127.0.0.1:9000',
    'access_key': os.environ['MINIO_ACCESS_KEY'],
    'secret_key': os.environ['MINIO_SECRET_KEY'],
    'secure': False
}

FACE_RECOGNITION = {
    'yolo_model_path': 'models/yolov12n-face.pt',
    'dino_model_name': 'facebook/dinov2-base',
    'similarity_threshold': 0.6,
    'detection_confidence': 0.5,
    'device': 'cpu'  # atau 'cuda' jika ada GPU
}
```

---

> [!TIP]
> **Tips Penggunaan Prompt**: Setiap prompt di atas bisa digunakan langsung sebagai input ke AI coding assistant. Anda bisa menyesuaikan detail sesuai kebutuhan dan perkembangan project. Gunakan prompt secara bertahap sesuai urutan modul.

> [!IMPORTANT]
> **Urutan Implementasi yang Disarankan**: 
> 1. Setup Project (Prompt 1.1, 1.2) → 2. Auth & Role (Prompt 2.1, 2.2) → 3. CRUD User (Prompt 3.1) → 4. CRUD Komsel (Prompt 4.1) → 5. CRUD Pertemuan (Prompt 5.1) → 6. Flask API Pipeline (Prompt 7.1, 7.2, 7.3) → 7. Registrasi Wajah (Prompt 6.1) → 8. Absensi Wajah (Prompt 8.1) → 9. Laporan & Dashboard (Prompt 9.1, 10.1, 11.1) → 10. Tamu (Prompt 12.1) → 11. Pengujian (Prompt 13.1)
