<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        $products = [
            [
                'nama'                 => 'Manajemen Stok Barang',
                'slug'                 => 'manajemen-stok-barang',
                'harga'                => 89000,
                'harga_promo'          => 71000,
                'tingkat_kompleksitas' => 'Sederhana',
                'deskripsi'            => 'Template Google Sheets dengan web app Apps Script untuk mencatat stok masuk, stok keluar, dan sisa stok. Setelah menyalin template, Anda men-deploy web app di akun Google sendiri dengan panduan video dan teks.',
                'fitur'                => "Master barang dan kategori\nPencatatan barang masuk dan keluar\nSisa stok dihitung otomatis\nRingkasan stok untuk pengecekan cepat\nPanduan deploy video dan teks",
                'gambar'               => '',
                'link_demo'            => '',
                'link_template'        => 'https://example.com/ganti-link-template',
                'link_video'           => 'https://example.com/ganti-link-video',
                'link_panduan'         => 'https://example.com/ganti-link-panduan',
                'aktif'                => 1,
                'urutan'               => 1,
                'created_at'           => $now,
                'updated_at'           => $now,
            ],
            [
                'nama'                 => 'Manajemen Stok Barang Plus',
                'slug'                 => 'manajemen-stok-barang-plus',
                'harga'                => 149000,
                'harga_promo'          => 119000,
                'tingkat_kompleksitas' => 'Menengah',
                'deskripsi'            => 'Versi lanjutan untuk usaha yang mencatat stok dari beberapa jenis transaksi. Termasuk template Google Sheets, web app Apps Script, serta panduan deploy yang sama lengkapnya dengan versi dasar.',
                'fitur'                => "Semua fitur versi dasar\nPemisahan beberapa jenis transaksi\nRingkasan per kategori barang\nPanduan deploy video dan teks",
                'gambar'               => '',
                'link_demo'            => '',
                'link_template'        => 'https://example.com/ganti-link-template-plus',
                'link_video'           => 'https://example.com/ganti-link-video-plus',
                'link_panduan'         => 'https://example.com/ganti-link-panduan-plus',
                'aktif'                => 1,
                'urutan'               => 2,
                'created_at'           => $now,
                'updated_at'           => $now,
            ],
            [
                'nama'                 => 'Manajemen Stok Barang Multi-Gudang',
                'slug'                 => 'manajemen-stok-barang-multi-gudang',
                'harga'                => 199000,
                'harga_promo'          => 159000,
                'tingkat_kompleksitas' => 'Kompleks',
                'deskripsi'            => 'Template untuk usaha yang menyimpan barang di lebih dari satu lokasi. Stok dicatat per gudang, lalu diringkas menjadi total stok yang mudah dibaca.',
                'fitur'                => "Semua fitur versi Plus\nPencatatan stok per gudang\nTotal stok lintas gudang\nPanduan deploy video dan teks",
                'gambar'               => '',
                'link_demo'            => '',
                'link_template'        => 'https://example.com/ganti-link-template-multi',
                'link_video'           => 'https://example.com/ganti-link-video-multi',
                'link_panduan'         => 'https://example.com/ganti-link-panduan-multi',
                'aktif'                => 1,
                'urutan'               => 3,
                'created_at'           => $now,
                'updated_at'           => $now,
            ],
            [
                'nama'                 => 'Manajemen Inventaris Barang',
                'slug'                 => 'manajemen-inventaris-barang',
                'harga'                => 200000,
                'harga_promo'          => 160000,
                'tingkat_kompleksitas' => 'Kompleks',
                'deskripsi'            => 'Template Google Sheets 14 sheet dengan web app Apps Script (PWA) untuk mengelola inventaris barang secara menyeluruh. Mulai dari master barang dan katalog SKU, pencatatan batch FIFO/FEFO, transaksi masuk dan keluar, stock opname, hingga keuangan kas dan laporan PDF/CSV yang bisa dikirim lewat email. Setelah menyalin template, Anda men-deploy web app di akun Google sendiri dengan panduan langkah demi langkah.',
                'fitur'                => "Dashboard eksekutif dengan 4 KPI dan grafik analitik\nMaster barang, kategori, satuan, lokasi rak, dan katalog SKU\nPencatatan batch stok dengan metode FIFO/FEFO\nPeringatan stok minimum dan auto-eliminasi batch kedaluwarsa\nTransaksi stok masuk dan keluar dengan rekomendasi batch\nStock opname dan rekonsiliasi stok fisik vs sistem\nKeuangan dan kas tersinkron otomatis dengan mutasi stok\nLaporan PDF/CSV resmi dan distribusi lewat email\nRole admin dan staff dengan hak akses terpisah\nWeb app PWA bisa dipasang di HP dan desktop",
                'gambar'               => '',
                'link_demo'            => '',
                'link_template'        => 'https://docs.google.com/spreadsheets/d/1O_noCezYUL5GtDz8M3QqdyrF57YGhZu0TvbTWYfzP3U/edit?usp=sharing',
                'link_video'           => '',
                'link_panduan'         => '',
                'aktif'                => 1,
                'urutan'               => 4,
                'created_at'           => $now,
                'updated_at'           => $now,
            ],
            [
                'nama'                 => 'Manajemen Gathering Internal',
                'slug'                 => 'manajemen-gathering-internal',
                'harga'                => 250000,
                'harga_promo'          => 200000,
                'tingkat_kompleksitas' => 'Kompleks',
                'deskripsi'            => 'Template Google Sheets 17 sheet dengan web app Apps Script (PWA) untuk mengelola gathering kantor dari awal sampai selesai. Registrasi peserta dan keluarga, alokasi bus dan kamar, RAB dan kalkulator patungan, kas, rundown, pembagian kelompok, doorprize, evaluasi, sampai galeri dokumentasi tersimpan di satu tempat. Setelah menyalin template, Anda men-deploy web app di akun Google sendiri dengan panduan langkah demi langkah.',
                'fitur'                => "Dashboard KPI peserta, RAB, kas, dan kepuasan acara\nRegistrasi peserta, keluarga, divisi, dan atribut pakaian\nAlokasi bus dan kamar dengan kapasitas otomatis\nRAB dengan kalkulator patungan anti-nombok\nKas patungan, subsidi, dan sponsor tersinkron otomatis\nRundown progresif dengan pengaturan waktu otomatis\nPembagian kelompok dan checklist barang peserta\nDoorprize dan tukar kado anonim\nEvaluasi bintang dan galeri foto/video Google Drive\nBroadcast WhatsApp dan 6 laporan PDF siap cetak\nPortal peserta serta role admin/panitia\nWeb app PWA bisa dipasang di HP dan desktop",
                'gambar'               => '',
                'link_demo'            => '',
                'link_template'        => 'https://docs.google.com/spreadsheets/d/1vkg76FW2vd2AZu9VAhEui7RNr8vad4tFUHg1ciWCwrs/edit?usp=drive_link',
                'link_video'           => '',
                'link_panduan'         => '',
                'aktif'                => 1,
                'urutan'               => 5,
                'created_at'           => $now,
                'updated_at'           => $now,
            ],
        ];

        $table = $this->db->table('products');

        foreach ($products as $product) {
            $exists = $table->where('slug', $product['slug'])->countAllResults();

            if ($exists === 0) {
                $this->db->table('products')->insert($product);
            }
        }
    }
}
