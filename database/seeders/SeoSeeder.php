<?php

namespace Database\Seeders;

use App\Models\Seo;
use Illuminate\Database\Seeder;

class SeoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $pages = [
            [
                'page' => 'home',
                'meta_title' => 'SHINDO | Dealer Resmi Dump Truck SHACMAN Indonesia',
                'meta_description' => 'PT Shindo Tractors Adiperkasa adalah Authorized Dealer resmi truk heavy-duty SHACMAN X3000, F3000, dan H3000 di Indonesia dengan dukungan suku cadang asli dan mekanik 24/7.',
                'meta_keywords' => 'SHACMAN Indonesia, Dealer Resmi SHACMAN, PT Shindo Tractors Adiperkasa, Dump Truck Tambang, Tractor Head SHACMAN',
            ],
            [
                'page' => 'produk',
                'meta_title' => 'Katalog Produk Truk SHACMAN | PT SHINDO',
                'meta_description' => 'Daftar lengkap unit dump truck, tractor head, mixer, dan water tank SHACMAN X3000, F3000, dan H3000 untuk pertambangan dan konstruksi berat.',
                'meta_keywords' => 'Katalog Truk SHACMAN, SHACMAN X3000, SHACMAN F3000, SHACMAN H3000, Dump Truck 6x4, Dump Truck 8x4',
            ],
            [
                'page' => 'layanan',
                'meta_title' => 'Layanan Aftersales & Mekanik On-Site 24/7 | PT SHINDO',
                'meta_description' => 'Dukungan purna jual SHASS (SHINDO After-Sales Service): teknisi tersertifikasi ATPM, overhaul mesin Weichai, dan servis darurat di site tambang seluruh Indonesia.',
                'meta_keywords' => 'Layanan Aftersales SHACMAN, SHASS, Mekanik Tambang 24 Jam, Servis Weichai Indonesia',
            ],
            [
                'page' => 'spareparts',
                'meta_title' => 'Suku Cadang Asli SHACMAN & Weichai | PT SHINDO',
                'meta_description' => 'Katalog sparepart orisinal SHACMAN bergaransi ATPM: Engine Parts Weichai, FAST Gearbox, Hande Axle, Cabin & Electrical Parts siap kirim ke lokasi proyek.',
                'meta_keywords' => 'Spareparts SHACMAN Asli, Suku Cadang Weichai, Hande Axle, FAST Gearbox, Sparepart Dump Truck',
            ],
            [
                'page' => 'tentang-kami',
                'meta_title' => 'Tentang Kami | PT Shindo Tractors Adiperkasa',
                'meta_description' => 'Profil PT Shindo Tractors Adiperkasa, Authorized Dealer resmi SHACMAN dengan 5 jaringan cabang di Jakarta, Balikpapan, Morowali, Semarang, dan Surabaya.',
                'meta_keywords' => 'PT Shindo Tractors Adiperkasa, Profil SHINDO, Cabang SHACMAN Indonesia, Dealer Alat Berat Jakarta',
            ],
            [
                'page' => 'blog',
                'meta_title' => 'Blog & Artikel Industri Armada Truk SHACMAN | PT SHINDO',
                'meta_description' => 'Berita terbaru, panduan operasional dump truck tambang, tips perawatan mesin Weichai, dan wawasan logistik heavy-duty dari PT SHINDO.',
                'meta_keywords' => 'Blog SHACMAN, Tips Perawatan Dump Truck, Artikel Pertambangan, Mesin Weichai',
            ],
            [
                'page' => 'kontak',
                'meta_title' => 'Kontak Kami & Permintaan Penawaran | PT SHINDO',
                'meta_description' => 'Hubungi kantor pusat dan tim sales resmi PT Shindo Tractors Adiperkasa untuk konsultasi unit SHACMAN, penawaran harga, dan dukungan mekanik.',
                'meta_keywords' => 'Kontak PT SHINDO, Penawaran Harga SHACMAN, Alamat Kantor SHINDO Jakarta',
            ],
        ];

        foreach ($pages as $data) {
            Seo::firstOrCreate(['page' => $data['page']], $data);
        }
    }
}
