<?php $hospitalName = $hospital['name'] ?? 'Rumah Sakit Umum'; ?>

<section class="pub-page-hero">
    <div class="pub-container">
        <div class="pub-eyebrow">Tata Kelola Data Medis</div>
        <h1 class="pub-section-title">Kebijakan Privasi &amp; Pelindungan Data Pribadi</h1>
        <p class="pub-section-desc">
            Komitmen <?= e($hospitalName) ?> sesuai Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP).
        </p>
    </div>
</section>

<section class="pub-section">
    <div class="pub-container" style="max-width: 840px;">
        <div class="card">
            <div class="card-body">
                <h2 class="h5">1. Pengumpulan Data Pribadi &amp; Data Kesehatan</h2>
                <p class="text-secondary">
                    Dalam penyelenggaraan layanan kesehatan dan pendaftaran kunjungan secara daring, rumah sakit memproses data identitas (NIK, nama lengkap, tanggal lahir, jenis kelamin, alamat, nomor telepon), informasi penjamin (BPJS Kesehatan atau asuransi), serta keluhan awal yang diperlukan untuk pendaftaran poliklinik.
                </p>

                <h2 class="h5 mt-4">2. Dasar Pemrosesan &amp; Keamanan</h2>
                <p class="text-secondary">
                    Pemrosesan data dilakukan berdasarkan persetujuan pasien serta kewajiban penyelenggaraan rekam medis fasilitas pelayanan kesehatan. Data identitas sensitif seperti NIK dan nomor kepesertaan penjamin disimpan dalam bentuk terenkripsi pada database SIMRS, dan seluruh akses internal diawasi melalui kontrol akses berbasis peran (RBAC) serta catatan audit.
                </p>

                <h2 class="h5 mt-4">3. Penyajian Publik &amp; Kerahasiaan</h2>
                <p class="text-secondary">
                    Halaman publik seperti monitor antrean dan pengecekan kode booking hanya menampilkan nomor antrean poliklinik dan status pelayanan tanpa mengungkapkan nama lengkap atau rincian identitas pasien kepada pengunjung lain.
                </p>

                <h2 class="h5 mt-4">4. Hak Pemilik Data &amp; Kontak Petugas</h2>
                <p class="text-secondary mb-0">
                    Pasien berhak meminta perbaikan atau informasi mengenai riwayat pengelolaan data pribadinya melalui loket Rekam Medis <?= e($hospitalName) ?> di <?= e($hospital['address'] ?? '-') ?>, telepon <?= e($hospital['phone'] ?? '-') ?>, atau email <?= e($hospital['email'] ?? '-') ?>.
                </p>
            </div>
        </div>
    </div>
</section>
