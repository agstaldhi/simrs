<?php $hospitalName = $hospital['name'] ?? 'Rumah Sakit Umum'; ?>

<section class="pub-page-hero">
    <div class="pub-container">
        <div class="pub-eyebrow">Ketentuan Layanan</div>
        <h1 class="pub-section-title">Syarat &amp; Ketentuan Pendaftaran Daring</h1>
        <p class="pub-section-desc">
            Pedoman penggunaan portal pendaftaran kunjungan <?= e($hospitalName) ?>.
        </p>
    </div>
</section>

<section class="pub-section">
    <div class="pub-container" style="max-width: 840px;">
        <div class="card">
            <div class="card-body">
                <h2 class="h5">1. Kebenaran Identitas Pasien</h2>
                <p class="text-secondary">
                    Pengguna wajib mengisi data identitas pasien yang sebenar-benarnya sesuai KTP/KIA dan kartu kepesertaan penjamin (jika menggunakan BPJS Kesehatan atau asuransi swasta). Ketidaksesuaian identitas dapat menyebabkan penundaan verifikasi di loket pendaftaran.
                </p>

                <h2 class="h5 mt-4">2. Ketentuan Kedatangan &amp; Konfirmasi</h2>
                <p class="text-secondary">
                    Pasien yang memperoleh kode booking diharapkan hadir di area pendaftaran paling lambat 15 menit sebelum jadwal praktik dokter dimulai dengan membawa kartu identitas serta surat rujukan aktif apabila menggunakan penjamin BPJS Kesehatan.
                </p>

                <h2 class="h5 mt-4">3. Perubahan Jadwal Dokter &amp; Keadaan Darurat</h2>
                <p class="text-secondary mb-0">
                    Jadwal praktik dokter dapat berubah sewaktu-waktu apabila dokter yang bersangkutan menangani tindakan operasi darurat atau kondisi medis mendesak. Untuk kondisi gawat darurat yang mengancam nyawa, segera datang langsung ke Instalasi Gawat Darurat (IGD) 24 jam tanpa melakukan antrean daring.
                </p>
            </div>
        </div>
    </div>
</section>
