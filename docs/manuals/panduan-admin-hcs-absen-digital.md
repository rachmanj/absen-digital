# Panduan Admin HCS — Absen Digital

**Aplikasi absensi karyawan ARKA** · alamat: `https://absen.arka-acc.online`

Berlaku mulai: 30 Desember 2026

---

## 1. Masuk dan cakupan data

1. Buka **https://absen.arka-acc.online**, masuk dengan akun admin HCS.
2. Di sisi kiri, **Menu** berisi: Dashboard · Kantor · Shift · Karyawan · Absensi · Perangkat Sidik Jari · Rekap Absensi · Laporan · Pengaturan.

**Cakupan data admin:**

| Peran admin | Yang terlihat |
|---|---|
| Admin **Head Office** (kantor dengan Kode site `HO`) | Semua kantor dan semua karyawan |
| Admin kantor lain | Hanya karyawan & absensi **kantornya sendiri** |
| Admin tanpa kantor | Tidak ada data; muncul pesan *"Akun admin belum dihubungkan ke kantor."* |

Akun admin yang belum punya kantor harus diberi kantor oleh admin Head Office agar bisa melihat data.

### Dua akun untuk admin yang juga karyawan

Admin HCS tetap karyawan, jadi **jangan** memakai akun admin untuk absen. Aplikasi memisahkan dua hal itu: peran **admin** tidak bisa membuka menu Absen, Riwayat, dan Wajah, sedangkan karyawan tidak bisa membuka menu admin.

| Keperluan | Akun yang dipakai |
|---|---|
| Absen masuk/pulang, foto wajah, riwayat | Akun **karyawan**: `NIK@arka.local` (sudah ada) |
| Kelola Kantor, Shift, Karyawan, Absensi, Rekap, Laporan, Pengaturan | Akun **admin**: `hcs.<nama>@arka.local` |

Daftar akun admin (30 Des 2026) — semuanya terikat kantor **Head Office** (cakupan semua kantor):

| Email | Pemilik | Sandi awal |
|---|---|---|
| admin@arka.local | Akun admin umum | sandi bawaan (simpan baik-baik) |
| hcs.adhiputra@arka.local | Permana Adhi Putra (NIK 13224) | NIK |
| hcs.nurhayani@arka.local | Nurhayani Rusman (NIK 10750) | NIK |
| hcs.khaerunnisa@arka.local | Khaerunnisa Amrun (NIK 16161) | NIK |
| superadmin@arka.local | Super Admin (pemilik sistem) | sama dengan sandi admin@arka.local |

Catatan: semua akun admin di atas terikat kantor **Head Office**, sehingga cakupannya **semua kantor**. Sandi awal **wajib diganti** setelah masuk pertama (menu profil → **Kata sandi**). Akun admin tidak boleh diberi NIK/shift — kalau diberi, ia akan terhitung sebagai karyawan di laporan.

---

## 2. Dashboard

Menampilkan ringkasan **hari ini**: **Hadir hari ini**, **Terlambat**, dan **Belum pulang** (mengikuti cakupan kantor Anda).

---

## 3. Kantor

Menu **Kantor** mengatur lokasi yang bisa dipakai absen selfie.

| Kolom | Keterangan |
|---|---|
| Nama | Nama kantor yang tampil ke karyawan |
| Kode site | Kode project ARKA HERO (mis. `000H`, `001H`, `APS`); dipakai untuk penentuan kode absensi |
| Alamat | Boleh diisi catatan (mis. "koordinat sementara") |
| Latitude / Longitude | Koordinat kantor, 7 angka di belakang koma |
| Radius (meter) | Jarak maksimum karyawan dari titik kantor agar selfie diterima |
| Zona waktu | WITA / WIB / WIT |
| Kantor aktif | Kantor non-aktif ditolak saat QR dipindai |

Tombol per kantor: **Ubah**, **Hapus**, **Kiosk** (membuka layar QR kantor itu), dan **Ganti QR** (memutar ulang kunci QR / nonce kantor — semua QR lama tidak berlaku).

> Koordinat menentukan keabsahan selfie. Kantor dengan koordinat perkiraan membuat selfie karyawan gagal atau lolos tanpa benar-benar di kantor — perbaiki koordinat secepatnya.

---

## 4. Shift

Menu **Shift** mengatur jadwal kerja: **Nama**, **Jam masuk**, **Jam pulang**, **Hari kerja**, dan **Toleransi terlambat (menit)**. Karyawan melewati jam masuk + toleransi tercatat **Terlambat N menit**; pulang lebih awal tercatat **menit pulang cepat**.

---

## 5. Karyawan

Menu **Karyawan** — tombol **Tambah karyawan** berisi:

| Kolom | Catatan |
|---|---|
| Nama | Nama lengkap karyawan |
| Email | Dipakai untuk login |
| Kode karyawan | NIK karyawan = pencocok data HERO |
| Telepon | Opsional |
| Kantor | Wajib diisi agar karyawan bisa absen |
| Shift | Wajib diisi |
| Peran | **Karyawan** atau **Petugas QR** |
| Kata sandi | Saat ubah, kosongkan bila tidak diganti |
| Akun aktif | Menonaktifkan akun tanpa menghapus |

**Pola akun karyawan:** akun hasil impor ARKA HERO memakai email **NIK@arka.local** dan kata sandi awal **sama dengan NIK** (per 30 Des 2026: 136 dari 149 karyawan masih memakai pola ini, 13 sudah berganti sandi). Minta karyawan mengganti sandi setelah masuk pertama; bila lupa, reset lewat **Karyawan → Ubah → Kata sandi baru**. Akun admin bawaan: `admin@arka.local` (sandi disimpan di berkas server, tidak dibagikan lewat chat).

**Peran Petugas QR:** akun khusus pengoperasi layar kiosk di kantornya. Kode karyawan dan shift boleh kosong; akun ini hanya boleh membuka layar kiosk **kantornya sendiri**, dan tidak bisa membuka menu admin lain. Peran tidak bisa diubah saat mengedit akun.

**Persetujuan foto wajah:** pengajuan foto wajah karyawan menunggu keputusan Anda — gunakan tombol **Setujui** (mulai dipakai sebagai foto acuan untuk pencocokan selfie) atau **Tolak** (karyawan harus mengunggah ulang). Selama belum disetujui, selfie karyawan tersebut tidak dicocokkan.

---

## 6. Absensi

Menu **Absensi** adalah daftar absen harian (filter kantor, tanggal, dan pencarian karyawan).

Yang ditampilkan per baris: **Karyawan**, **Masuk** (jam + metode), **Pulang**, **Kode** absensi hari itu, **Bukti selfie** dan **Jejak**.

- **Kunjungan** — lencana pada baris bila karyawan absen di kantor yang berbeda dari kantor aslinya.
- **Bukti selfie** — tautan **Foto masuk** / **Foto pulang** membuka foto, disertai **Kecocokan N%** (angka kemiripan wajah terhadap foto acuan). Bila foto sudah lewat masa retensi, yang tampil hanya keterangan *"dihapus (retensi 7 hari)"* beserta angka kecocokannya.
- **Jejak** — membuka daftar aturan yang menghasilkan kode absensi pada tanggal itu (bahan penjelasan bila kode disangsikan).
- **Ubah kode** — admin bisa menetapkan kode manual untuk tanggal tertentu. Kode hasil ketetapan admin **tidak ditimpa** walau perhitungan ulang dijalankan.
- **Kode tanpa absen masuk** — daftar karyawan yang punya kode tetapi tidak ada absensi (mis. cuti/lembur dari HERO); kodenya bisa diubah dengan cara yang sama.

Baris absen tanpa bukti selfie (metode QR atau sidik jari) memang tidak memiliki foto dan jarak — keterangan itu hanya ada pada metode selfie.

---

## 7. Rekap Absensi

Menu **Rekap Absensi** menampilkan kode absensi seluruh karyawan dalam bentuk lembar bulanan.

- Pilih **kantor** (Semua kantor bila admin Head Office), **Dari–Sampai** (rentang ditampilkan paling lama **62 hari**), dan cari nama karyawan.
- **Refresh** — menghitung ulang kode memakai data yang sudah tersimpan di aplikasi (tidak menarik data baru dari HERO).
- **Simpan kode** — mengunci ketetapan manual pada sel yang diubah admin.
- **Jejak** — laporan alasan kode pada tanggal tertentu.
- **Excel** — mengunduh rekap untuk periode yang sedang ditampilkan.

Tips: kode yang tampil ⚠ (perlu diperiksa) berarti absen di kantor lain tanpa LOT/izin resmi yang disetujui. Periksa **Jejak**, lalu tetapkan kode yang benar dengan **Ubah kode** bila perlu.

---

## 8. Laporan

Menu **Laporan** menyajikan **rekap bulanan** per kantor: **Hadir**, **Terlambat**, **Tidak hadir**, total **menit terlambat**, dan **menit pulang cepat**, lengkap dengan jumlah **Selfie** yang memakai metode selfie.

Tersedia ekspor **Excel** dan **PDF** sesuai periode & kantor yang dipilih.

---

## 9. Perangkat Sidik Jari

Menu **Perangkat Sidik Jari** untuk absensi sidik jari di kiosk (pelengkap selfie/QR).

| Kolom | Keterangan |
|---|---|
| Nama | Nama perangkat (mis. "Kiosk HO 1") |
| Kantor | Kantor tempat perangkat dipasang |
| Serial | Nomor serial perangkat dari aplikasi kiosk |
| Status | Aktif/non-aktif |

Saat perangkat dibuat, aplikasi menampilkan **Token baru** — token hanya tampil **sekali**; salin ke aplikasi kiosk dengan segera. Kolom **Terakhir aktif** menunjukkan perangkat masih terhubung atau tidak.

---

## 10. Layar kiosk (Petugas QR)

- Tombol **Kiosk** di menu Kantor membuka layar QR untuk kantor tersebut.
- Karyawan memindai QR di layar dengan HP.
- QR **berganti otomatis setelah dipakai** — tidak perlu operator menekan apa pun.
- Tombol **Layar Penuh** (kanan atas) dipakai agar kiosk tampil penuh; bila perangkat tidak mendukung (mis. iPhone), gunakan petunjuk **F11**.
- Akun **Petugas QR** hanya bisa membuka layar kiosk kantornya sendiri; tautan **Kembali ke daftar kantor** hanya terlihat oleh admin.

---

## 11. Pengaturan

Menu **Pengaturan** berisi **Izinkan absen kembali**: bila aktif, karyawan yang sudah absen pulang boleh absen masuk lagi di hari yang sama dan setiap absen tercatat sebagai sesi baru. Pengaturan ini global — admin kantor hanya bisa melihat, yang mengubah adalah admin Head Office.

---

## 12. Privasi dan retensi foto

- Foto selfie karyawan (masuk & pulang) dihapus otomatis setelah **7 hari**, dijalankan setiap hari pukul **04.00 WITA**.
- Yang tetap tersimpan: tanggal, jam, jarak/lokasi, metode, **angka kecocokan wajah**, dan penanda *foto dihapus (retensi 7 hari)*.
- Foto acuan wajah karyawan **tidak** ikut terhapus.
- Karena foto lama tidak bisa ditampilkan, siapkan cara lain membuktikan kehadiran tanggal lama (rekap/kode/jejak), jangan menjanjikan bukti selfie lebih dari 7 hari.
- Gunakan akses admin hanya untuk keperluan kehadiran; hindari membagikan tautan foto ke pihak lain.

---

## 13. Rutinitas pengelolaan

**Harian**
1. Cek **Dashboard** (Hadir/Terlambat/Belum pulang).
2. Setujui/tolak pengajuan **foto wajah** yang masuk.
3. Periksa baris **Terlambat**, **Kunjungan**, dan ⚠ **perlu diperiksa** di **Absensi**/**Rekap Absensi**.

**Bulanan**
1. Buka **Rekap Absensi** untuk bulan lalu (rentang ≤ 62 hari).
2. Beresi kode yang perlu diperiksa lewat **Jejak** → **Ubah kode**.
3. Unduh **Excel** rekap dan **Laporan** (Excel/PDF) untuk arsip/penggajian.

**Bila ada perubahan organisasi** (kantor baru, shift baru, karyawan pindah kantor, karyawan baru): atur lewat menu **Kantor / Shift / Karyawan** — pastikan **Kantor**, **Shift**, dan **Kode karyawan (NIK)** setiap karyawan terisi benar.

---

## 14. Kendala yang sering ditanyakan

| Kendala | Tindakan |
|---|---|
| Karyawan bilang selfie selalu ditolak | Cek **Kantor** (koordinat & radius), cek **foto wajah** sudah disetujui, cek status `Kantor`/`Shift` karyawan |
| Karyawan tidak muncul di daftar | Cakupan admin (kantor lain) atau akun bukan peran Karyawan / non-aktif |
| Halaman admin kosong semua | Akun admin belum dihubungkan ke kantor — minta admin Head Office menautkan |
| QR kantor tidak bisa dipindai | Pastikan kantor **aktif**, layar kiosk terbuka, dan QR belum dipakai orang lain; bila perlu **Ganti QR** |
| Foto absensi tanggal lama tidak bisa dibuka | Normal — retensi 7 hari; gunakan rekap/kode sebagai bukti |
| Karyawan lupa kata sandi | Ubah lewat **Karyawan** → **Ubah** → isi **Kata sandi baru** |

*Bantuan teknis lanjutan: tim IT (Dea / Application Support).*
