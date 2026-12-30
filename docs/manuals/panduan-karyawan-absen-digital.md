# Panduan Karyawan — Absen Digital

**Aplikasi absensi karyawan ARKA** · alamat: `https://absen.arka-acc.online`

Berlaku mulai: 30 Desember 2026

---

## 1. Masuk ke aplikasi

1. Buka **https://absen.arka-acc.online** di browser HP atau laptop.
2. Masukkan **email** dan **kata sandi** yang diberikan admin HCS.
3. Tekan **Masuk**. Setelah masuk, halaman utama menampilkan status absen hari ini dan tombol **Buka halaman absen**.

Lupa kata sandi? Tekan **Lupa kata sandi** di halaman masuk dan ikuti petunjuk di email. Bila email tidak masuk, minta admin HCS mengatur ulang kata sandi Anda.

> Akun karyawan hanya bisa dipakai oleh pemiliknya. Jangan membagikan kata sandi ke rekan kerja.

---

## 2. Hal pertama yang harus dilakukan: unggah foto wajah

Foto wajah adalah **pembanding** untuk selfie absensi. Tanpa foto wajah yang disetujui admin, selfie Anda tidak akan dicocokkan.

1. Di menu bawah, pilih **Wajah** (atau tautan *Unggah foto wajah* di halaman Absen).
2. Pilih **Ambil dari kamera** atau **Unggah foto**.
3. Pastikan wajah terlihat jelas, menghadap kamera, tidak terhalang topi/masker, dan pencahayaan cukup.
4. Tekan **Pakai foto ini** dan **Unggah foto**.
5. Status akan tertulis **"Foto wajah menunggu persetujuan admin"** sampai admin HCS menyetujuinya.

Unggah ulang hanya jika:
- muncul pesan **"Belum ada foto acuan"**, atau
- penampilan Anda berubah jauh (misalnya memakai kacamata baru yang tidak pernah dipakai sebelumnya), sehingga selfie ditolak.

---

## 3. Cara absen masuk

1. Buka menu **Absen**.
2. Pilih salah satu cara:

| Cara | Kapan dipakai | Yang perlu disiapkan |
|---|---|---|
| **Selfie + Lokasi** | Absen di area kantor dengan kamera & GPS aktif | Izin kamera dan lokasi pada browser |
| **Scan QR Kantor** | Ada layar kiosk QR di kantor | Kamera untuk memindai QR |

### a. Selfie + Lokasi
1. Tekan **Selfie + Lokasi**.
2. Izinkan aplikasi memakai **kamera** dan **lokasi** saat diminta browser.
3. Tunggu pesan lokasi terbaca (mis. *Lokasi ditemukan*). Bila lebih dari satu kantor terdeteksi, pilih **Kantor terdeteksi** yang benar.
4. Tekan **Buka kamera**, arahkan wajah, lalu tekan **Ambil foto**.
5. Periksa pratinjau, lalu tekan **Kirim absen**.

Aplikasi menolak selfie bila posisi Anda di luar radius kantor — lihat bagan pemecahan masalah di bagian 9.

### b. Scan QR Kantor
1. Tekan **Scan QR Kantor**.
2. Arahkan kamera ke QR yang tampil di layar kiosk kantor.
3. Kode QR langsung berganti setelah dipakai, jadi setiap karyawan memindai kode terbaru di layar.
4. Tunggu pesan berhasil — sistem mencatat metode **QR**.

---

## 4. Absen pulang

Buka menu **Absen** lagi pada saat pulang, lalu lakukan cara yang sama (selfie + lokasi atau scan QR). Bila Anda sudah tercatat masuk hari itu, absen berikutnya otomatis dicatat sebagai **pulang**.

Status di halaman Absen akan berubah dari *Masuk normal* (atau *Terlambat N menit*) menjadi **Sudah pulang**, lengkap dengan jam masuk dan jam pulang.

---

## 5. Absen kembali (sesi baru)

Bila Anda perlu absen lagi pada hari yang sama (misalnya dinas pagi lalu kembali lagi), tombol **Absen kembali** muncul setelah absen pulang — **hanya jika admin HCS mengaktifkan pengaturan "Izinkan absen kembali"**.

Setiap absen kembali tercatat sebagai **sesi baru** (Sesi 2, Sesi 3, dan seterusnya).

---

## 6. Cara membaca status absen hari ini

| Tulisan di layar | Artinya |
|---|---|
| **Belum absen masuk** | Belum ada absen hari ini |
| **Masuk normal** | Absen masuk diterima, belum absen pulang |
| **Terlambat N menit** | Absen masuk lewat dari toleransi shift Anda |
| **Sudah pulang** | Absen masuk dan pulang hari itu sudah lengkap |

Baris keterangan di bawah status menampilkan **kantor**, **shift**, **jam masuk**, **metode** (Selfie/QR/Sidik jari), dan **status** (Harap masuk normal / terlambat).

---

## 7. Riwayat absen

Menu **Riwayat** menampilkan daftar absensi Anda (tanggal, jam masuk, jam pulang, metode, status). Halaman **Absen** juga menampilkan bagian **Riwayat terakhir** di bawah tombol absen.

---

## 8. Privasi: foto selfie disimpan 7 hari

- Foto selfie absensi (masuk dan pulang) disimpan di server **paling lama 7 hari**, lalu dihapus otomatis setiap hari pukul **04.00 WITA**.
- Yang **tetap tersimpan** setelah foto dihapus: tanggal, jam, lokasi/jarak, metode absen, serta **angka kecocokan wajah** (mis. *Kecocokan 88%*).
- Foto **acuan wajah** Anda (menu Wajah) tidak ikut terhapus — itu tetap dipakai untuk pencocokan.
- Karena itu, tidak ada foto lama yang bisa ditampilkan setelah lewat 7 hari. Bila admin meminta bukti absen suatu tanggal yang sudah lewat, cukup tunjukkan catatan absensinya.

---

## 9. Bila ada kendala

| Gejala | Penyebab & jalan keluar |
|---|---|
| Tombol kamera tidak membuka | Izinkan kamera pada browser (ikon gembok di samping alamat web) lalu muat ulang halaman |
| **"Anda berada di luar radius kantor (… m)"** | Pastikan Anda berada di area kantor; nyalakan GPS (mode akurasi tinggi) lalu coba lagi |
| **QR tidak terbaca / kedaluwarsa** | Ambil QR terbaru di layar kiosk; pastikan kamera tidak buram dan layar tidak terpotong |
| **"Wajah tidak terdeteksi"** | Pencahayaan kurang, wajah tertutup, atau kamera buram — ulangi foto menghadap kamera |
| **"Foto wajah menunggu persetujuan admin"** | Hubungi admin HCS agar pengajuan foto wajah Anda disetujui |
| **"Belum ada foto acuan"** | Buka menu Wajah lalu unggah foto (bagian 2) |
| **"Akun Anda belum dihubungkan ke kantor dan shift"** | Hubungi admin HCS untuk menautkan akun ke kantor dan shift |
| Absen ditolak kendati sudah di kantor | Bisa jadi radius kantor belum diatur benar — laporkan ke admin HCS |
| Lupa kata sandi | Pakai **Lupa kata sandi** di halaman masuk, atau minta admin HCS mereset |

---

## 10. Yang perlu diingat

1. Selfie harus **wajah sendiri**, diambil saat absen — bukan foto orang lain, bukan foto dari layar.
2. Absen hanya sah bila lokasi Anda berada dalam **radius kantor** (untuk metode selfie) atau QR dipindai dari **kiosk kantor aktif**.
3. Absen masuk dan absen pulang **dua-duanya** diperlukan agar catatan hadir Anda lengkap.
4. Bila lokasi/kamera bermasalah, segera hubungi admin HCS **hari itu juga** — jangan menunggu akhir bulan.

*Alamat bantuan: admin HCS kantor Anda (Head Office / site masing-masing).*
