<?php

namespace Database\Seeders;

use App\Models\Supplier;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {   
        $suppliers = [
            [
                'name' => 'UD. Berkah Telur Kamal',
                'contact_person' => 'Hj. Mardiyah',
                'phone' => '081233445566',
                'email' => 'berkahtelur@gmail.com',
                'address' => 'Pasar Kamal Kav. B-14, Bangkalan',
            ],
            [
                'name' => 'PT. Gandum Mas Kencana',
                'contact_person' => 'Andri Wijaya',
                'phone' => '081199887722',
                'email' => 'info@gandummas.co.id',
                'address' => 'Jl. Industri Jababeka XVII, Bekasi (Distributor Surabaya)',
            ],
            [
                'name' => 'Toko Sumber Minyak',
                'contact_person' => 'Koh Ahong',
                'phone' => '085244556677',
                'email' => 'sumberminyak.tlg@yahoo.com',
                'address' => 'Jl. Raya Telang No. 45, Kamal',
            ],
            [
                'name' => 'CV. Jaya Gas Madura',
                'contact_person' => 'Bpk. Ridho',
                'phone' => '087755443322',
                'email' => 'jayagas@madura.net',
                'address' => 'Jl. Socah Raya KM 4, Bangkalan',
            ],
            [
                'name' => 'UD. Sayur Segar Bangkalan',
                'contact_person' => 'Ibu Laila',
                'phone' => '081922334455',
                'email' => 'laila.sayur@gmail.com',
                'address' => 'Jl. Trunojoyo No. 8, Bangkalan',
            ],
            [
                'name' => 'PT. Surya Packaging',
                'contact_person' => 'Kevin Sanjaya',
                'phone' => '082188776655',
                'email' => 'sales@suryapack.com',
                'address' => 'Kawasan SIER Rungkut, Surabaya',
            ],
            [
                'name' => 'Toko Bahan Kue Utama',
                'contact_person' => 'Bpk. Herman',
                'phone' => '085100998877',
                'email' => 'herman_utama@gmail.com',
                'address' => 'Jl. Kyai Lemah Duwur, Bangkalan',
            ],
            [
                'name' => 'Agen Beras Cianjur Kamal',
                'contact_person' => 'Bpk. Yusuf',
                'phone' => '081344559900',
                'email' => 'berascianjur@kamal.com',
                'address' => 'Jl. Raya Labang No. 21, Bangkalan',
            ],
            [
                'name' => 'UD. Garam Madura Sejahtera',
                'contact_person' => 'Ibu Fatimah',
                'phone' => '087811225566',
                'email' => 'garam.madura@outlook.com',
                'address' => 'Jl. Raya Burneh No. 102, Bangkalan',
            ],
            [
                'name' => 'PT. Tirta Investama (Aqua)',
                'contact_person' => 'Distributor Madura',
                'phone' => '081122336677',
                'email' => 'cs@aqua.co.id',
                'address' => 'Pusat Distribusi Bangkalan, Madura',
            ],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::create($supplier);
        }
    }
}
