<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Panduan Penggunaan Aplikasi — {{ $settings['app_name'] }}</title>
    <style>
        @page { margin: 22px 26px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #334155; line-height: 1.5; margin: 0; }
        .cover-box { background: #f1f6fc; border: 1px solid #dbeafe; border-radius: 8px; padding: 16px 18px; margin-bottom: 16px; }
        .cover-title { font-size: 17px; font-weight: bold; color: #0f172a; margin: 0; }
        .cover-sub { font-size: 10px; color: #475569; margin-top: 4px; }
        .meta-line { font-size: 9px; color: #64748b; margin-top: 6px; }
        h2 { font-size: 12px; color: #0f172a; background: #f8fafc; border-left: 3px solid #0284c7; padding: 6px 10px; margin: 14px 0 8px; }
        h2.emerald { border-left-color: #059669; }
        h2.amber { border-left-color: #d97706; }
        h3 { font-size: 10.5px; color: #1e293b; margin: 9px 0 3px; }
        p { margin: 0 0 6px; }
        ul, ol { margin: 2px 0 8px; padding-left: 16px; }
        li { margin-bottom: 3px; }
        table.guide { width: 100%; border-collapse: collapse; margin: 6px 0 10px; }
        table.guide th { background: #f1f5f9; color: #334155; font-size: 9px; text-transform: uppercase; padding: 6px 8px; border: 1px solid #e2e8f0; text-align: left; }
        table.guide td { padding: 6px 8px; border: 1px solid #e2e8f0; font-size: 9.5px; vertical-align: top; }
        .pill { display: inline-block; padding: 1px 6px; border-radius: 10px; font-size: 8.5px; font-weight: bold; }
        .pill-sky { background: #e0f2fe; color: #0369a1; }
        .pill-emerald { background: #d1fae5; color: #047857; }
        .pill-amber { background: #fef3c7; color: #92400e; }
        .note-box { background: #fffbeb; border: 1px solid #fde68a; border-radius: 6px; padding: 8px 10px; font-size: 9.5px; color: #92400e; margin: 8px 0; }
        .footer { margin-top: 18px; padding-top: 8px; border-top: 1px solid #e2e8f0; font-size: 8.5px; color: #94a3b8; text-align: center; }
        .page-break { page-break-before: always; }
    </style>
</head>
<body>
    <!-- Header / Cover -->
    <div class="cover-box">
        <table style="width: 100%;">
            <tr>
                @if($logoBase64)
                    <td style="width: 56px; vertical-align: middle;">
                        <img src="{{ $logoBase64 }}" style="width: 46px; height: 46px; object-fit: contain;">
                    </td>
                @endif
                <td style="vertical-align: middle;">
                    <p class="cover-title">PANDUAN PENGGUNAAN APLIKASI</p>
                    <p class="cover-sub"><strong>{{ $settings['app_name'] }}</strong> — {{ $settings['app_tagline'] ?: 'Sistem Operasional Rumah Potong Ayam' }}</p>
                    <p class="meta-line">
                        {{ $settings['company_address'] ?: '-' }} {{ !empty($settings['company_phone']) ? '· Telp: ' . $settings['company_phone'] : '' }} · Diunduh: {{ now()->format('d M Y, H:i') }}
                    </p>
                </td>
            </tr>
        </table>
    </div>

    <!-- BAB 1 -->
    <h2>1. Akses Sistem & Navigasi Utama</h2>
    <ul>
        <li><strong>Login Pengguna:</strong> Buka halaman login, masukkan <strong>Email</strong> dan <strong>Password</strong>. Klik ikon mata di sebelah kanan kolom password untuk melihat atau menyembunyikan teks password.</li>
        <li><strong>Navigasi Cepat (SPA):</strong> Perpindahan antar menu di sidebar berjalan secara <em>Single Page Application</em> tanpa memuat ulang seluruh halaman sehingga terasa cepat dan halus.</li>
        <li><strong>Form Modal Static & Notifikasi:</strong> Seluruh input tambah/edit data menggunakan modal yang aman (tidak tertutup saat klik area luar; tutup lewat tombol <strong>Batal</strong> atau <strong>✕</strong>). Setiap simpan, edit, atau hapus menampilkan notifikasi <strong>SweetAlert2</strong>.</li>
        <li><strong>Tabel Data & Pencarian:</strong> Seluruh tabel dilengkapi pencarian cepat, pengurutan kolom, jumlah tampil per halaman, serta tombol aksi ikon (Pensil = Edit, Sampah = Hapus, Printer = Cetak PDF).</li>
    </ul>

    <table class="guide">
        <thead>
            <tr>
                <th style="width: 110px;">Hak Akses (Role)</th>
                <th>Fokus Tugas di Aplikasi</th>
            </tr>
        </thead>
        <tbody>
            <tr><td><span class="pill pill-sky">ADMIN</span></td><td>Akses penuh seluruh modul, keuangan, laporan, pengaturan aplikasi, pengguna, dan backup/restore.</td></tr>
            <tr><td><span class="pill pill-sky">OPERATOR</span></td><td>Pencatatan pembelian ayam hidup, penerimaan/pemeriksaan, pemotongan, pembersihan, dan penimbangan hasil produksi.</td></tr>
            <tr><td><span class="pill pill-emerald">GUDANG</span></td><td>Pantauan stok Chiller/Cold Storage/Freezer, opname/penyesuaian stok, mutasi, dan persiapan pengiriman.</td></tr>
            <tr><td><span class="pill pill-amber">KASIR</span></td><td>Transaksi penjualan, penerimaan pembayaran tunai/transfer/QRIS, pelunasan DP/piutang, dan cetak Surat Jalan.</td></tr>
        </tbody>
    </table>

    <!-- BAB 2 -->
    <h2>2. Alur Operasional Hulu: Pembelian hingga Pengolahan (Tahap 1 – 4)</h2>
    <table class="guide">
        <thead>
            <tr>
                <th style="width: 135px;">Menu / Tahap</th>
                <th>Langkah Penggunaan</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>1. Pembelian Ayam</strong><br><span class="pill pill-sky">/pembelian</span></td>
                <td>Klik <strong>+ Catat Pembelian</strong>, pilih Supplier, masukkan jumlah ekor, berat total (kg), harga/kg, kondisi ayam, dan jumlah DOA (mati di jalan). Sistem otomatis membuat <strong>Kode Batch</strong> baru dan menghitung total biaya pembelian.</td>
            </tr>
            <tr>
                <td><strong>2. Penerimaan Ayam</strong><br><span class="pill pill-sky">/penimbangan-pemeriksaan</span></td>
                <td>Klik <strong>+ Input Pemeriksaan</strong>, pilih batch yang baru diterima, masukkan berat timbang ulang, jumlah ayam sehat/afkir, dan status kesehatan. Sistem otomatis menghitung <strong>penyusutan (kg & %)</strong>.<br><em>Gerbang Validasi:</em> Hanya batch berstatus <strong>Layak</strong> yang diteruskan ke Proses Pemotongan.</td>
            </tr>
            <tr>
                <td><strong>3. Produksi (Potong)</strong><br><span class="pill pill-sky">/pemotongan</span></td>
                <td>Klik <strong>+ Catat Pemotongan</strong>, pilih batch yang lulus pemeriksaan, isi jumlah dipotong, nama Juru Sembelih (Juleha), dan pastikan centang <strong>Verifikasi Halal</strong>.</td>
            </tr>
            <tr>
                <td><strong>4. Pembersihan & Olah</strong><br><span class="pill pill-sky">/pembersihan-pengolahan</span></td>
                <td>Klik <strong>+ Catat Pengolahan</strong>, centang checklist proses (pencabutan bulu, pengeluaran jeroan, pencucian, pemisahan bagian), isi suhu air scalder (°C), dan grade kebersihan (A/B/C).</td>
            </tr>
        </tbody>
    </table>

    <div class="page-break"></div>

    <!-- BAB 3 -->
    <h2 class="emerald">3. Produksi, Stok, Penjualan, Kasir & Pengiriman (Tahap 5 – 7)</h2>
    <table class="guide">
        <thead>
            <tr>
                <th style="width: 135px;">Menu / Tahap</th>
                <th>Langkah Penggunaan</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>5. Hasil Produksi</strong><br><span class="pill pill-emerald">/penimbangan-produksi</span></td>
                <td>Klik <strong>+ Input Hasil Produksi</strong>, pilih batch selesai olah, lalu masukkan berat masing-masing hasil (Karkas Utuh, Dada Fillet, Paha, Sayap, Jeroan, Kepala, Kaki, Produk Sampingan) dan lokasi penyimpanannya. Sistem otomatis menghitung <strong>Rendemen (%)</strong> dan <strong>menambah stok gudang secara otomatis</strong>.</td>
            </tr>
            <tr>
                <td><strong>6. Gudang / Stok</strong><br><span class="pill pill-emerald">/stok-penyimpanan</span></td>
                <td>Pantau kapasitas Chiller, Cold Storage, dan Freezer. Gunakan filter lokasi/kategori, klik <strong>+ Penyesuaian / Opname Stok</strong> untuk koreksi stok, atau ikon Edit pada baris produk untuk mengubah batas minimum stok.</td>
            </tr>
            <tr>
                <td><strong>7. Penjualan</strong><br><span class="pill pill-emerald">/penjualan-pengiriman</span></td>
                <td>Klik <strong>+ Buat Penjualan</strong>. Tersedia 3 mode pembeli: <strong>Pelanggan Terdaftar</strong> (ketik langsung di kotak pencarian), <strong>Eceran / Umum</strong> (1 klik tanpa daftar pelanggan), atau <strong>+ Pelanggan Baru</strong> (langsung simpan pelanggan baru di modal).<br><em>Validasi Stok:</em> Sistem otomatis menolak jika stok gudang tidak mencukupi. Saat berhasil, stok otomatis terpotong dan <strong>Surat Jalan</strong> langsung dibuat.</td>
            </tr>
            <tr>
                <td><strong>8. Kasir</strong><br><span class="pill pill-emerald">/kasir</span></td>
                <td>Pantau seluruh tagihan Belum Bayar / DP. Klik <strong>+ Terima Pembayaran</strong> untuk mencatat pembayaran Tunai, Transfer, atau QRIS. Status pesanan otomatis berubah menjadi <strong>LUNAS</strong> saat sisa piutang mencapai Rp 0.</td>
            </tr>
            <tr>
                <td><strong>9. Pengiriman</strong><br><span class="pill pill-emerald">/pengiriman</span></td>
                <td>Pantau seluruh Surat Jalan, ubah status (<strong>Disiapkan → Dikirim → Diterima</strong>) melalui ikon Edit, dan klik ikon <strong>Printer</strong> untuk membuka pratinjau serta mengunduh <strong>Surat Jalan PDF</strong>.</td>
            </tr>
        </tbody>
    </table>

    <!-- BAB 4 -->
    <h2 class="amber">4. Keuangan, Laporan & Pengaturan Sistem (Tahap 8)</h2>
    <ul>
        <li><strong>Keuangan (/keuangan):</strong> Filter rentang tanggal untuk melihat total pemasukan penjualan, pengeluaran pembelian ayam, biaya operasional, dan <strong>Laba / Rugi Bersih</strong>. Klik <strong>+ Catat Pengeluaran</strong> untuk mencatat upah, listrik/air, es, kemasan, atau BBM, serta klik <strong>Cetak PDF</strong> untuk mencetak laporan keuangan.</li>
        <li><strong>Laporan (Sub-Menu Harian, Bulanan & Tahunan):</strong> Pilih periode pada sub-menu <strong>Laporan</strong> di sidebar, pilih tanggal/bulan/tahun, lalu klik <strong>Cetak PDF</strong> untuk membuka dan mengunduh rekap PDF lengkap.</li>
        <li><strong>Pengaturan (5 Sub-Menu):</strong>
            <ol>
                <li><strong>Identitas Aplikasi:</strong> Ubah nama aplikasi, tagline, telepon, alamat perusahaan, dan <strong>Upload Logo</strong> (otomatis menjadi logo sidebar, login, surat jalan, dan favicon tab browser).</li>
                <li><strong>Pengguna & Hak Akses:</strong> Tambah, edit, ubah role, atau hapus akun pengguna.</li>
                <li><strong>Harga & Satuan Produk:</strong> Atur harga jual default dan satuan (`kg`, `ekor`, `pack`).</li>
                <li><strong>Lokasi Penyimpanan:</strong> Kelola ruang pendingin, suhu target (°C), dan kapasitas (kg).</li>
                <li><strong>Backup & Restore:</strong> Klik <strong>+ Buat Backup</strong> untuk mencadangkan database secara streaming, atau <strong>Upload & Restore</strong> (otomatis dipecah per 1 MB agar aman untuk data besar tanpa timeout).</li>
            </ol>
        </li>
    </ul>

    <div class="note-box">
        <strong>Tips Perawatan Rutin:</strong> Lakukan <strong>Backup Database</strong> minimal 1 kali setiap selesai operasional harian melalui menu <em>Pengaturan → Backup & Restore</em> dan simpan salinannya di komputer atau penyimpanan cloud Anda.
    </div>

    <div class="footer">
        Dokumen Panduan Resmi · {{ $settings['app_name'] }} · Dicetak langsung dari sistem aplikasi
    </div>
</body>
</html>
