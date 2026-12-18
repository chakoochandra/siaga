### Update logs:

#### Version 3.52 (18/12/2026)
- Modul monitoring tanggal BHT ditambahkan kolom tanggal pemberitahuan putusan & nomor resi

#### Version 3.50 (13/12/2026)
**Optimasi**
- UPDATE halaman, CSS, dan JavaScript dikirim dalam bentuk terkompresi (Apache mod_deflate)
- UPDATE gambar, CSS, JavaScript, dan font disimpan di browser sehingga tidak diunduh ulang setiap membuka halaman (Apache mod_headers)
- UPDATE file CSS tema diperkecil

**Tampilan & perbaikan lain**
- UPDATE banner pembaruan menampilkan status izin tulis folder aplikasi. Tombol pembaruan hanya muncul bila semua folder bisa ditulis
- FIX formulir gagal dikirim ("The action you have requested is not allowed") bila halaman terlalu lama dibuka atau dibuka di beberapa tab
- UPDATE halaman 404 baru berbahasa Indonesia
- FIX judul ganda pada jendela detail relaas dan detail web

#### Version 3.45 (28/09/2026)
- ADDED opsional kirim jadwal sidang ke pihak beserta QR / Barcode nomor perkara. Disable/Enable pada menu konfigurasi (ENABLE_SIDANG_QR, ENABLE_SIDANG_BARCODE)

#### Version 3.44 (27/09/2026)
- ADDED monitoring disposisi

#### Version 3.42 (12/09/2026)
- ADDED Toggle kirim excel on/off untuk tiap notifikasi

#### Version 3.40 (02/09/2026)
- UPDATE notifikasi mediasi
- UPDATE notifikasi rencana putus

#### Version 3.21 (19/08/2026)
- NEW! Menu monitoring tunggakan perkara
- UPDATE link pdf edoc
- FIX notifikasi monitoring edoc
- FIX menu jadwal sidang

#### Version 3.17 (17/08/2026)
- UPDATE menu rekapitulasi mediasi
- UPDATE notification templates

#### Version 3.0 (09/08/2026)
- NEW! Menu Keadaan Perkara
- NEW! Menu Rekapitulasi Ecourt
- NEW! Menu Rekapitulasi Mediasi
- NEW! Menu Rekapitulasi Perkara Cerai
	* Ringkasan Perkara CG, CT, Usia < 19 Tahun, Cerai Dengan DK
	* Demografi Agama, Pendidikan, Pekerjaan, Warga Negara
	* Daftar Perkara Cerai
- NEW! Menu Rekapitulasi Dispensasi Kawin
- NEW! Menu Rekapitulasi Perkara Banding
- NEW! Menu Rekapitulasi Perkara Kasasi
- NEW! Menu Rekapitulasi Perkara PK

#### Version 2.60 (03/08/2026)
- NEW! Module Blangko Manager
- ADDED Authorization for user admin
- ADDED version update checking
- UPDATE menu pegawai

#### Version 2.26 (22/07/2026)
- UPDATE overhaul notification logic to include excel attachment

#### Version 2.24 (19/07/2026)
- NEW! modul perkara per-kecamatan
- NEW! modul monitoring relaas
- NEW! notifikasi belum input/unggah relaas
- UPDATE caption notifikasi laporan excel

#### Version 2.22 (17/07/2026)
- ADDED send notif cooldown logic
- FIX query list belum ada gugatan

#### Version 2.19 (14/07/2026)
- ADDED Notifikasi BAS triwulan
- UPDATE order summary notif BAS
- CHANGE icon FAB notification to Whatsapp Icon

#### Version 2.15 (11/07/2026)
- NEW! Notifikasi File Excel Laporan Belum Unggah BAS
- NEW! Notifikasi File Excel Laporan Putus Belum Setor

#### Version 2.14 (07/07/2026)
- NEW! Modul Monitoring Dokumen (PMH, PPP, PJS, PHS)
- NEW! Modul Pengelolaan Daftar Aplikasi
- NEW! Notifikasi Statistik Mediasi
- NEW! Modul Pengelolaan Notifikasi
- ADDED logic kirim reminder BHT personal ke masing-masing PP
- UPDATE angka pada dashboard summary bisa diklik untuk melihat detail perkara
- UPDATE scrollable menu FAB
- FIX logic count "Belum Unggah Gugatan" pada dashboard perkara

#### Version 2.0 (17/06/2026)
- NEW! Notifikasi Rekap Jadwal Sidang Untuk Grup
- NEW! Notifikasi Jadwal Sidang Untuk PP & Hakim
- NEW! Notifikasi Jadwal Sidang Untuk Pihak
- NEW! Notifikasi Presensi SIKEP

- NEW! Modul Jadwal Sidang
- NEW! Modul Log Notifikasi
- NEW! Modul Antrian Notifikasi
- NEW! Modul Hari Libur

- Logic kirim notifikasi secara langsung atau menggunakan antrian
- Logic skip kirim notifikasi tertentu pada hari libur

#### Version 1.25 (14/06/2026)
- NEW! Modul Pegawai
- NEW! Logic send notif bas ke tiap PP

#### Version 1.24 (25/05/2026)
- NEW! Menu Rekapitulasi Mediasi
- Improve tampilan modul BHT
- Improve overall code
