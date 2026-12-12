<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentStatus;
use App\Enums\RestaurantStatus;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\Review;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Data demo: 1 super admin, 20 penjual + restoran (300 menu), 10 pembeli,
 * dan riwayat pesanan 30 hari terakhir untuk laporan dan rating.
 * Semua akun demo memakai password: password
 */
class DatabaseSeeder extends Seeder
{
    /** Nama menu per kategori, dipakai untuk mengisi 15 menu tiap restoran. */
    private const MENU_NAMES = [
        'Nasi' => ['Nasi Goreng Spesial', 'Nasi Ayam Geprek', 'Nasi Rendang', 'Nasi Uduk', 'Nasi Campur Bali', 'Nasi Pecel', 'Nasi Kuning', 'Nasi Liwet'],
        'Mie & Pasta' => ['Mie Goreng Jawa', 'Mie Ayam Bakso', 'Kwetiau Goreng', 'Bihun Goreng', 'Spaghetti Bolognese', 'Mie Aceh'],
        'Ayam & Daging' => ['Ayam Bakar Madu', 'Ayam Penyet', 'Sate Ayam', 'Sate Kambing', 'Iga Bakar', 'Empal Gentong'],
        'Seafood' => ['Ikan Bakar', 'Udang Saus Padang', 'Cumi Goreng Tepung', 'Pecel Lele'],
        'Sayur & Sup' => ['Soto Ayam', 'Sop Buntut', 'Gado-gado', 'Rawon', 'Capcay'],
        'Camilan' => ['Pisang Goreng', 'Tahu Crispy', 'Kentang Goreng', 'Cireng', 'Martabak Mini', 'Roti Bakar'],
        'Minuman' => ['Es Teh Manis', 'Es Jeruk', 'Kopi Susu', 'Jus Alpukat', 'Es Campur', 'Teh Tarik', 'Es Kelapa Muda'],
        'Dessert' => ['Es Krim Coklat', 'Pudding Mangga', 'Klepon', 'Dadar Gulung'],
    ];

    /** Nama restoran => [kategori andalan, foto sampul]. */
    private const RESTAURANTS = [
        'Warung Bu Sri' => ['Nasi', 'nasi-1'],
        'Dapur Nusantara' => ['Nasi', 'nasi-2'],
        'Kedai Kopi Senja' => ['Minuman', 'minuman-2'],
        'Ayam Geprek Mantap' => ['Ayam & Daging', 'ayam-3'],
        'Soto Pak Kumis' => ['Sayur & Sup', 'sayur-3'],
        'Sate Madura Cak Mat' => ['Ayam & Daging', 'ayam-1'],
        'Mie Aceh Bang Joel' => ['Mie & Pasta', 'mie-2'],
        'Nasi Padang Sederhana' => ['Nasi', 'nasi-3'],
        'Bakso Solo Pak Min' => ['Mie & Pasta', 'mie-3'],
        'Seafood 99' => ['Seafood', 'seafood-3'],
        'Es Teler Juara' => ['Dessert', 'dessert-1'],
        'Pecel Lele Lamongan' => ['Seafood', 'seafood-2'],
        'Gado-gado Bu Tini' => ['Sayur & Sup', 'sayur-2'],
        'Rawon Setan Jaya' => ['Sayur & Sup', 'sayur-1'],
        'Kwetiau Akiun' => ['Mie & Pasta', 'mie-1'],
        'Roti Bakar Eddy' => ['Camilan', 'camilan-1'],
        'Dapur Mama Ani' => ['Nasi', 'nasi-2'],
        'Iga Bakar Si Jangkung' => ['Ayam & Daging', 'ayam-2'],
        'Nasi Uduk Kebon Kacang' => ['Nasi', 'nasi-3'],
        'Teh Tarik Corner' => ['Minuman', 'minuman-1'],
    ];

    /** Kata kunci nama menu -> foto paling cocok (database/seeders/images). */
    private const PHOTO_BY_NAME = [
        'Nasi Goreng' => ['nasi-1', 'nasi-2'], 'Nasi Campur' => ['nasi-3'], 'Nasi Uduk' => ['nasi-3'],
        'Sate' => ['ayam-1', 'ayam-2'], 'Ayam' => ['ayam-3'], 'Iga' => ['ayam-2'], 'Empal' => ['ayam-3'],
        'Mie Goreng' => ['mie-1', 'mie-2'], 'Kwetiau' => ['mie-1'], 'Bihun' => ['mie-2'], 'Mie Ayam' => ['mie-3'], 'Mie Aceh' => ['mie-2'],
        'Ikan' => ['seafood-1', 'seafood-2'], 'Lele' => ['seafood-2'], 'Udang' => ['seafood-3'], 'Cumi' => ['camilan-3'],
        'Soto' => ['sayur-3'], 'Sop' => ['sayur-2'], 'Rawon' => ['sayur-1'], 'Gado' => ['sayur-1'],
        'Pisang' => ['camilan-1'], 'Tahu' => ['camilan-2'], 'Cireng' => ['camilan-2'],
        'Teh' => ['minuman-1'], 'Kopi' => ['minuman-2'], 'Jus' => ['minuman-3'], 'Es Kelapa' => ['minuman-3'],
        'Pudding' => ['dessert-1'], 'Es Krim' => ['dessert-2'],
    ];

    /** Foto cadangan per kategori bila nama menu tidak cocok kata kunci mana pun. */
    private const PHOTO_BY_CATEGORY = [
        'Nasi' => ['nasi-1', 'nasi-2', 'nasi-3'], 'Mie & Pasta' => ['mie-1', 'mie-2', 'mie-3'],
        'Ayam & Daging' => ['ayam-1', 'ayam-2', 'ayam-3'], 'Seafood' => ['seafood-1', 'seafood-2', 'seafood-3'],
        'Sayur & Sup' => ['sayur-1', 'sayur-2', 'sayur-3'], 'Camilan' => ['camilan-1', 'camilan-2', 'camilan-3'],
        'Minuman' => ['minuman-1', 'minuman-2', 'minuman-3'], 'Dessert' => ['dessert-1', 'dessert-2'],
    ];

    public function run(): void
    {
        $this->publishDemoPhotos();

        User::create([
            'name' => 'Super Admin',
            'email' => 'admin@pesanyuk.test',
            'password' => 'password',
            'role' => Role::Admin,
        ]);

        $categories = collect(array_keys(self::MENU_NAMES))
            ->mapWithKeys(fn ($name) => [$name => Category::create(['name' => $name])]);

        $buyers = collect([
            User::create(['name' => 'Rina Pembeli', 'email' => 'pembeli@pesanyuk.test', 'password' => 'password', 'role' => Role::Pembeli, 'phone' => '081234567890']),
        ])->merge(User::factory()->count(9)->create());

        $restaurants = collect();
        $i = 0;
        foreach (self::RESTAURANTS as $name => [$signature, $cover]) {
            $owner = User::create([
                'name' => $i === 0 ? 'Pak Budi' : fake()->name(),
                'email' => $i === 0 ? 'penjual@pesanyuk.test' : 'penjual'.($i + 1).'@pesanyuk.test',
                'password' => 'password',
                'role' => Role::Penjual,
                'phone' => fake()->numerify('08##########'),
            ]);

            // Dua restoran terakhir: satu menunggu approval, satu ditolak (untuk demo approval).
            $status = match ($i) {
                18 => RestaurantStatus::Pending,
                19 => RestaurantStatus::Rejected,
                default => RestaurantStatus::Approved,
            };

            $restaurant = Restaurant::create([
                'user_id' => $owner->id,
                'name' => $name,
                'address' => fake()->streetAddress().', Surabaya',
                'description' => 'Menyajikan masakan rumahan dengan bahan segar setiap hari.',
                'open_time' => '08:00',
                'close_time' => '21:00',
                'is_open' => $status === RestaurantStatus::Approved && $i !== 17,
                'status' => $status,
                'rejection_reason' => $status === RestaurantStatus::Rejected ? 'Alamat restoran kurang lengkap.' : null,
            ]);

            $this->seedMenus($restaurant, $categories->all(), $signature);
            $restaurant->update(['logo' => 'demo/'.$cover.'.jpg']);
            $restaurants->push($restaurant);
            $i++;
        }

        $this->seedOrderHistory($buyers, $restaurants->filter(fn ($r) => $r->status === RestaurantStatus::Approved));
    }

    /** Salin foto demo dari database/seeders/images ke disk public (storage/app/public/demo). */
    private function publishDemoPhotos(): void
    {
        Storage::disk('public')->deleteDirectory('demo');
        foreach (File::glob(database_path('seeders/images/*.jpg')) as $file) {
            Storage::disk('public')->put('demo/'.basename($file), File::get($file));
        }
    }

    private function photoFor(string $menuName, string $category): string
    {
        foreach (self::PHOTO_BY_NAME as $keyword => $photos) {
            if (str_contains($menuName, $keyword)) {
                return 'demo/'.$photos[array_rand($photos)].'.jpg';
            }
        }
        $photos = self::PHOTO_BY_CATEGORY[$category];

        return 'demo/'.$photos[array_rand($photos)].'.jpg';
    }

    /** 15 menu per restoran: kategori andalan lebih dulu, lalu kategori lain. */
    private function seedMenus(Restaurant $restaurant, array $categories, string $signature): void
    {
        // 6 menu dari kategori andalan + 9 menu dari kategori lain, agar label masakan sesuai nama restoran.
        $all = collect(self::MENU_NAMES)->flatMap(fn ($names, $cat) => collect($names)->map(fn ($n) => [$cat, $n]));
        $own = $all->filter(fn ($m) => $m[0] === $signature)->shuffle()->take(6);
        $pool = $own->concat($all->reject(fn ($m) => $m[0] === $signature)->shuffle()->take(15 - $own->count()));

        foreach ($pool as [$cat, $name]) {
            Menu::create([
                'photo' => $this->photoFor($name, $cat),
                'restaurant_id' => $restaurant->id,
                'category_id' => $categories[$cat]->id,
                'name' => $name,
                'description' => 'Porsi pas, dibuat saat dipesan.',
                'price' => in_array($cat, ['Minuman', 'Camilan', 'Dessert']) ? rand(3, 15) * 1000 : rand(12, 45) * 1000,
                'is_available' => rand(1, 12) !== 1,
            ]);
        }
    }

    /** Riwayat pesanan 30 hari agar laporan, grafik, dan rating terisi. */
    private function seedOrderHistory($buyers, $restaurants): void
    {
        $comments = ['Enak dan cepat!', 'Porsinya pas.', 'Rasanya mantap, bakal pesan lagi.', 'Lumayan, agak lama.', null];

        for ($n = 0; $n < 120; $n++) {
            $buyer = $buyers->random();
            $at = Carbon::now()->subDays(rand(0, 29))->setTime(rand(9, 20), rand(0, 59));
            $picked = $restaurants->random(rand(1, 2));

            $trx = Transaction::create([
                'user_id' => $buyer->id,
                'code' => 'TRX-'.$at->format('Ymd').'-'.Str::upper(Str::random(6)),
                'total_amount' => 0,
                'payment_status' => PaymentStatus::Paid,
                'payment_method' => collect(['qris', 'gopay', 'bank_transfer', 'credit_card'])->random(),
                'paid_at' => $at,
                'expired_at' => $at->copy()->addMinutes(15),
                'created_at' => $at,
                'updated_at' => $at,
            ]);

            $total = 0;
            foreach ($picked as $restaurant) {
                $menus = $restaurant->menus()->inRandomOrder()->take(rand(1, 3))->get();
                $dineIn = rand(0, 1) === 1;
                $order = Order::create([
                    'transaction_id' => $trx->id,
                    'restaurant_id' => $restaurant->id,
                    'order_type' => $dineIn ? OrderType::DineIn : OrderType::Takeaway,
                    'table_number' => $dineIn ? (string) rand(1, 20) : null,
                    'subtotal' => 0,
                    'status' => rand(1, 15) === 1 ? OrderStatus::Dibatalkan : OrderStatus::Selesai,
                    'created_at' => $at,
                    'updated_at' => $at,
                ]);
                if ($order->status === OrderStatus::Dibatalkan) {
                    $order->update(['cancel_reason' => 'Ditolak penjual (refund simulasi)']);
                }

                $subtotal = 0;
                foreach ($menus as $menu) {
                    $qty = rand(1, 3);
                    $order->items()->create([
                        'menu_id' => $menu->id,
                        'menu_name' => $menu->name,
                        'price' => $menu->price,
                        'quantity' => $qty,
                    ]);
                    $subtotal += $menu->price * $qty;
                }
                $order->update(['subtotal' => $subtotal]);
                $total += $subtotal;

                if ($order->status === OrderStatus::Selesai && rand(1, 3) !== 1) {
                    Review::create([
                        'order_id' => $order->id,
                        'user_id' => $buyer->id,
                        'restaurant_id' => $restaurant->id,
                        'rating' => rand(3, 5),
                        'comment' => $comments[array_rand($comments)],
                        'created_at' => $at->copy()->addHour(),
                    ]);
                }
            }
            $trx->update(['total_amount' => $total]);
        }
    }
}
