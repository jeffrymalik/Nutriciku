<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Allergen;
use App\Models\Category;
use App\Models\DietType;
use App\Models\Menu;
use App\Models\MenuSchedule;
use App\Models\Plan;
use App\Models\TermsVersion;
use App\Models\User;
use App\Models\Zone;
use App\Services\OperationalCalendar;
use Illuminate\Database\Seeder;

/** Data contoh untuk demo. Harga, gizi, zona, dan teks S&K harus diganti data asli. */
class DatabaseSeeder extends Seeder
{
    public function run(OperationalCalendar $calendar): void
    {
        if (app()->isProduction()) {
            $this->command->error('Seeder demo tidak boleh dijalankan di produksi.');

            return;
        }

        TermsVersion::create([
            'version' => '1.0',
            'published_at' => now(),
            'terms_body' => "DRAF. Harus ditinjau sebelum dipakai untuk bisnis nyata.\n\n1. Pemesanan\nPesanan dibuat dan dibayar paling lambat H-1 pukul 20.00 sebelum tanggal kirim.\n\n2. Pembayaran\nPesanan yang tidak dibayar sampai batas waktu dibatalkan otomatis.\n\n3. Pengiriman\nNutriciku mengirim pada hari operasional di zona yang tersedia.\n\n4. Pembatalan\nPembatalan setelah pembayaran diproses oleh admin dan hanya bisa sebelum batas H-1 pukul 20.00.\n\n5. Alergi\nInformasi alergen disediakan untuk membantu pilihan Anda. Makanan diolah di satu dapur, sehingga kontak silang mungkin terjadi.",
            'privacy_body' => "DRAF. Harus ditinjau sebelum dipakai untuk bisnis nyata.\n\nNutriciku menyimpan nama, email, nomor HP, alamat, preferensi makanan, dan alergi untuk memproses pesanan.\n\nKurir hanya melihat data pengiriman yang ditugaskan kepadanya. Data Anda tidak dijual. Anda dapat meminta perbaikan atau penghapusan data melalui admin.",
        ]);

        $this->user('Admin Nutriciku', 'admin@nutriciku.test', Role::Admin);
        $this->user('Budi Kurir', 'kurir@nutriciku.test', Role::Courier);
        $customer = $this->user('Sari Pelanggan', 'pelanggan@nutriciku.test', Role::Customer);
        $customer->termsAcceptances()->create(['terms_version_id' => TermsVersion::current()->id, 'accepted_at' => now()]);

        $zones = collect([['Setiabudi', 10000], ['Kebayoran Baru', 12000], ['Tebet', 12000], ['Mampang Prapatan', 13000], ['Pancoran', 14000]])
            ->map(fn ($z) => Zone::create(['name' => $z[0], 'city' => 'Jakarta Selatan', 'fee' => $z[1]]));
        $customer->addresses()->create([
            'zone_id' => $zones[0]->id, 'label' => 'Kos', 'recipient' => 'Sari', 'phone' => '081200000003',
            'detail' => 'Jl. Contoh No. 10, Karet Kuningan', 'notes' => 'Pagar hijau', 'is_default' => true,
        ]);

        Plan::create(['name' => 'Paket 5 Hari', 'days' => 5, 'price' => 175000, 'description' => 'Satu minggu kerja makan sehat. Cocok untuk mencoba.']);
        Plan::create(['name' => 'Paket 20 Hari', 'days' => 20, 'price' => 640000, 'description' => 'Satu bulan kerja tanpa memikirkan menu.']);

        $categories = collect(['Nasi & Bowl', 'Salad', 'Sup', 'Lauk'])->mapWithKeys(fn ($n) => [$n => Category::create(['name' => $n])->id]);
        $diets = collect(['Low Carb', 'High Protein', 'Vegetarian', 'Keto'])->mapWithKeys(fn ($n) => [$n => DietType::create(['name' => $n])->id]);
        $allergens = collect(['Telur', 'Susu', 'Kacang', 'Kedelai', 'Gluten', 'Ikan', 'Udang'])->mapWithKeys(fn ($n) => [$n => Allergen::create(['name' => $n])->id]);

        // nama, kategori, harga, [kal, protein, karbo, lemak], diet, alergen, bahan, deskripsi
        $menus = [
            ['Ayam Bakar Nasi Merah', 'Nasi & Bowl', 35000, [520, 38, 55, 14], ['High Protein'], ['Kedelai'], ['dada ayam', 'nasi merah', 'timun', 'kecap'], 'Dada ayam bakar bumbu kecap dengan nasi merah dan lalapan.'],
            ['Salmon Teriyaki Bowl', 'Nasi & Bowl', 58000, [560, 36, 52, 21], ['High Protein'], ['Ikan', 'Kedelai', 'Gluten'], ['salmon', 'nasi merah', 'edamame', 'wortel'], 'Salmon panggang saus teriyaki, edamame, dan wortel.'],
            ['Tahu Tempe Bowl', 'Nasi & Bowl', 28000, [480, 24, 60, 15], ['Vegetarian'], ['Kedelai'], ['tahu', 'tempe', 'nasi merah', 'kangkung'], 'Tahu dan tempe panggang dengan tumis kangkung.'],
            ['Nasi Uduk Ayam Suwir', 'Nasi & Bowl', 32000, [550, 30, 62, 18], [], [], ['ayam', 'beras', 'santan', 'timun'], 'Nasi uduk ringan dengan ayam suwir bumbu kuning.'],
            ['Daging Sapi Lada Hitam', 'Lauk', 48000, [430, 37, 18, 23], ['High Protein', 'Low Carb'], ['Kedelai'], ['daging sapi', 'paprika', 'bawang bombai', 'lada hitam'], 'Irisan sapi tanpa lemak dengan paprika dan lada hitam.'],
            ['Ayam Panggang Brokoli', 'Lauk', 38000, [380, 42, 12, 17], ['Low Carb', 'Keto', 'High Protein'], [], ['dada ayam', 'brokoli', 'minyak zaitun', 'bawang putih'], 'Ayam panggang rempah dengan brokoli kukus.'],
            ['Salad Ayam Wijen', 'Salad', 34000, [340, 31, 16, 16], ['Low Carb', 'High Protein'], ['Kedelai'], ['ayam', 'selada', 'kol ungu', 'wijen'], 'Sayuran segar dan ayam dengan saus wijen.'],
            ['Salad Alpukat Telur', 'Salad', 33000, [390, 16, 14, 30], ['Low Carb', 'Keto', 'Vegetarian'], ['Telur'], ['alpukat', 'telur', 'selada', 'tomat'], 'Alpukat, telur rebus, dan tomat ceri.'],
            ['Gado-Gado Sehat', 'Salad', 27000, [420, 18, 42, 21], ['Vegetarian'], ['Kacang', 'Telur', 'Kedelai'], ['tauge', 'bayam', 'tahu', 'kacang tanah', 'telur'], 'Sayur kukus dengan saus kacang rendah gula.'],
            ['Sup Ikan Kemangi', 'Sup', 36000, [290, 33, 14, 10], ['Low Carb', 'High Protein'], ['Ikan'], ['ikan dori', 'kemangi', 'tomat', 'belimbing wuluh'], 'Sup ikan asam segar dengan kemangi.'],
            ['Sup Labu Krim', 'Sup', 26000, [260, 8, 34, 10], ['Vegetarian'], ['Susu'], ['labu kuning', 'susu', 'bawang bombai', 'pala'], 'Labu kuning lembut dengan sedikit krim.'],
            ['Udang Saus Padang Light', 'Lauk', 49000, [350, 34, 20, 14], ['High Protein'], ['Udang'], ['udang', 'cabai', 'tomat', 'jahe'], 'Udang tumis saus padang dengan minyak lebih sedikit.'],
        ];

        $models = collect($menus)->map(function ($m) use ($categories, $diets, $allergens) {
            [$name, $cat, $price, $n, $diet, $allergen, $ingredients, $desc] = $m;
            $menu = Menu::create([
                'name' => $name, 'category_id' => $categories[$cat], 'price' => $price, 'description' => $desc,
                'ingredients' => $ingredients, 'calories' => $n[0], 'protein' => $n[1], 'carbs' => $n[2], 'fat' => $n[3],
            ]);
            $menu->dietTypes()->sync($diets->only($diet)->values());
            $menu->allergens()->sync($allergens->only($allergen)->values());

            return $menu;
        });

        // Delapan menu per hari, bergilir, untuk 30 hari operasional ke depan.
        foreach ($calendar->operationalDates(today(), 30) as $i => $date) {
            for ($k = 0; $k < 8; $k++) {
                MenuSchedule::create(['menu_id' => $models[($i * 5 + $k) % 12]->id, 'date' => $date->toDateString(), 'quota' => 30]);
            }
        }
    }

    private function user(string $name, string $email, Role $role): User
    {
        $user = new User(['name' => $name, 'email' => $email, 'phone' => '081200000000', 'password' => 'password123']);
        $user->forceFill(['role' => $role, 'email_verified_at' => now()])->save();

        return $user;
    }
}
