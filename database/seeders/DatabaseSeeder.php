<?php

namespace Database\Seeders;

use App\Enums\KitchenStatus;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 0. Seed Default Restaurant Settings
        if (Setting::count() === 0) {
            Setting::create(Setting::defaults());
        }

        // 1. Seed 3 Role Users
        $superUser = User::updateOrCreate(
            ['email' => 'superuser@restopos.test'],
            [
                'name' => 'Budi Santoso (Super User)',
                'password' => Hash::make('password'),
                'role' => UserRole::SuperUser,
                'is_active' => true,
            ]
        );

        $admin = User::updateOrCreate(
            ['email' => 'admin@restopos.test'],
            [
                'name' => 'Siti Rahma (Admin Resto)',
                'password' => Hash::make('password'),
                'role' => UserRole::Admin,
                'is_active' => true,
            ]
        );

        $cashier = User::updateOrCreate(
            ['email' => 'kasir@restopos.test'],
            [
                'name' => 'Andi Pratama (Pegawai Kasir)',
                'password' => Hash::make('password'),
                'role' => UserRole::Staff,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'koki@restopos.test'],
            [
                'name' => 'Chef Joko (Koki Dapur)',
                'password' => Hash::make('password'),
                'role' => UserRole::Chef,
                'is_active' => true,
            ]
        );

        // 2. Seed Categories
        $categoriesData = [
            ['name' => 'Makanan Utama', 'icon' => '🍛', 'sort_order' => 1],
            ['name' => 'Aneka Mie & Bakso', 'icon' => '🍜', 'sort_order' => 2],
            ['name' => 'Camilan & Pembuka', 'icon' => '🥟', 'sort_order' => 3],
            ['name' => 'Minuman Segar & Kopi', 'icon' => '🥤', 'sort_order' => 4],
            ['name' => 'Hidangan Penutup', 'icon' => '🍮', 'sort_order' => 5],
        ];

        $categories = [];
        foreach ($categoriesData as $cat) {
            $categories[$cat['name']] = Category::updateOrCreate(
                ['slug' => Str::slug($cat['name'])],
                [
                    'name' => $cat['name'],
                    'icon' => $cat['icon'],
                    'sort_order' => $cat['sort_order'],
                    'is_active' => true,
                ]
            );
        }

        // 3. Seed Restaurant Menu Products
        $productsData = [
            ['category' => 'Makanan Utama', 'sku' => 'MKN-001', 'name' => 'Nasi Goreng Spesial Nusantara', 'price' => 38000, 'image_url' => '/images/menu/mkn-001.jpg', 'description' => 'Nasi goreng rempah dengan sate ayam, telur mata sapi, dan kerupuk udang.'],
            ['category' => 'Makanan Utama', 'sku' => 'MKN-002', 'name' => 'Sop Buntut Bakar Rempah', 'price' => 72000, 'image_url' => '/images/menu/mkn-002.jpg', 'description' => 'Buntut sapi pilihan dibakar bumbu kecap rempah disajikan dengan kuah kaldu hangat.'],
            ['category' => 'Makanan Utama', 'sku' => 'MKN-003', 'name' => 'Sate Ayam Madura (10 Tusuk)', 'price' => 35000, 'image_url' => '/images/menu/mkn-003.jpg', 'description' => 'Sate dada & paha ayam lembut dengan bumbu kacang kental khas Madura dan lontong.'],
            ['category' => 'Makanan Utama', 'sku' => 'MKN-004', 'name' => 'Iga Sapi Bakar Madu', 'price' => 78000, 'image_url' => '/images/menu/mkn-004.jpg', 'description' => 'Iga sapi empuk dengan olesan madu hutan, sambal bawang, dan nasi putih hangat.'],
            ['category' => 'Makanan Utama', 'sku' => 'MKN-005', 'name' => 'Ayam Bakar Taliwang', 'price' => 42000, 'image_url' => '/images/menu/mkn-005.jpg', 'description' => 'Ayam kampung muda bakar pedas gurih lengkap dengan plecing kangkung.'],
            ['category' => 'Makanan Utama', 'sku' => 'MKN-006', 'name' => 'Gurame Goreng Terbang', 'price' => 85000, 'image_url' => '/images/menu/mkn-006.jpg', 'description' => 'Ikan gurame segar digoreng renyah dengan sambal mangga muda & kecap pedas.'],

            ['category' => 'Aneka Mie & Bakso', 'sku' => 'MIE-001', 'name' => 'Mie Goreng Jawa Tek-Tek', 'price' => 32000, 'image_url' => '/images/menu/mie-001.jpg', 'description' => 'Mie kuning masak anglo dengan suwiran ayam kampung, kol, dan acar timun.'],
            ['category' => 'Aneka Mie & Bakso', 'sku' => 'MIE-002', 'name' => 'Bakso Rusuk Kuah Kaldu', 'price' => 39000, 'image_url' => '/images/menu/mie-002.jpg', 'description' => 'Bakso urat sapi asli disajikan bersama potongan iga empuk dan bihun.'],
            ['category' => 'Aneka Mie & Bakso', 'sku' => 'MIE-003', 'name' => 'Kwetiau Siram Seafood', 'price' => 41000, 'image_url' => '/images/menu/mie-003.jpg', 'description' => 'Kwetiau lembut disiram kuah kental udang, cumi segar, dan sawi hijau.'],

            ['category' => 'Camilan & Pembuka', 'sku' => 'CML-001', 'name' => 'Tahu Cabai Garam Crispy', 'price' => 22000, 'image_url' => '/images/menu/cml-001.jpg', 'description' => 'Tahu sutra goreng tepung renyah ditumis bawang putih dan irisan cabai rawit.'],
            ['category' => 'Camilan & Pembuka', 'sku' => 'CML-002', 'name' => 'Lumpia Semarang Udang Rebung', 'price' => 25000, 'image_url' => '/images/menu/cml-002.jpg', 'description' => '3 potong lumpia renyah isi rebung manis gurih dan udang cincang.'],
            ['category' => 'Camilan & Pembuka', 'sku' => 'CML-003', 'name' => 'Tempe Mendoan Banyumas', 'price' => 18000, 'image_url' => '/images/menu/cml-003.jpg', 'description' => '4 potong tempe mendoan hangat lengkap dengan sambal kecap rawit.'],

            ['category' => 'Minuman Segar & Kopi', 'sku' => 'MNM-001', 'name' => 'Es Teh Manis Melati', 'price' => 10000, 'image_url' => '/images/menu/mnm-001.jpg', 'description' => 'Seduhan teh melati pilihan dengan gula asli dan es batu kristal.'],
            ['category' => 'Minuman Segar & Kopi', 'sku' => 'MNM-002', 'name' => 'Es Kopi Susu Gula Aren', 'price' => 24000, 'image_url' => '/images/menu/mnm-002.jpg', 'description' => 'Espresso house blend Arabika dipadu susu segar dan gula aren organik.'],
            ['category' => 'Minuman Segar & Kopi', 'sku' => 'MNM-003', 'name' => 'Es Jeruk Peras Murni', 'price' => 18000, 'image_url' => '/images/menu/mnm-003.jpg', 'description' => 'Perasan jeruk pontianak segar tanpa pemanis buatan.'],

            ['category' => 'Hidangan Penutup', 'sku' => 'DST-001', 'name' => 'Pisang Goreng Keju Cokelat', 'price' => 23000, 'image_url' => '/images/menu/dst-001.jpg', 'description' => 'Pisang raja goreng krispi dengan parutan keju cheddar dan susu cokelat.'],
            ['category' => 'Hidangan Penutup', 'sku' => 'DST-002', 'name' => 'Es Cendol Durian Medan', 'price' => 29000, 'image_url' => '/images/menu/dst-002.jpg', 'description' => 'Cendol pandan wangi dengan santan segar, gula merah, dan daging durian asli.'],
        ];

        $products = collect();
        foreach ($productsData as $item) {
            $product = Product::updateOrCreate(
                ['sku' => $item['sku']],
                [
                    'category_id' => $categories[$item['category']]->id,
                    'name' => $item['name'],
                    'slug' => Str::slug($item['name']),
                    'description' => $item['description'],
                    'price' => $item['price'],
                    'image_url' => $item['image_url'],
                    'is_available' => true,
                ]
            );
            $products->push($product);
        }

        // 4. Seed Sample Historical Orders (Last 7 Days including Today)
        if (Order::count() === 0) {
            $cashiers = [$cashier, $admin, $superUser];
            $paymentMethods = [PaymentMethod::Cash, PaymentMethod::Qris, PaymentMethod::Debit];
            $orderTypes = [OrderType::DineIn, OrderType::Takeaway];
            $customerNames = ['Rina Wijaya', 'Dimas Anggara', 'Keluarga Pak Hendra', 'Meja VIP', 'Fajar Nugroho', 'Dewi Lestari', 'Pelanggan Umum'];

            $seqByDate = [];
            for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
                $ordersCount = $daysAgo === 0 ? 5 : rand(3, 6);
                for ($i = 0; $i < $ordersCount; $i++) {
                    $timestamp = now()->subDays($daysAgo)->setTime(rand(10, 20), rand(0, 59));
                    $dateKey = $timestamp->format('Ymd');
                    $seqByDate[$dateKey] = ($seqByDate[$dateKey] ?? 0) + 1;
                    $invoice = sprintf('INV-%s-%04d', $dateKey, $seqByDate[$dateKey]);

                    $pickedProducts = $products->random(rand(2, 4));
                    $subtotal = 0;
                    $lineItems = [];

                    foreach ($pickedProducts as $prod) {
                        $qty = rand(1, 3);
                        $lineSub = $prod->price * $qty;
                        $subtotal += $lineSub;
                        $lineItems[] = [
                            'product_id' => $prod->id,
                            'product_name' => $prod->name,
                            'unit_price' => $prod->price,
                            'quantity' => $qty,
                            'subtotal' => $lineSub,
                        ];
                    }

                    $taxAmount = (int) round($subtotal * 0.10);
                    $totalAmount = $subtotal + $taxAmount;
                    $method = $paymentMethods[array_rand($paymentMethods)];
                    $paidAmount = $method === PaymentMethod::Cash
                        ? (int) (ceil($totalAmount / 50000) * 50000)
                        : $totalAmount;
                    $orderType = $orderTypes[array_rand($orderTypes)];

                    $kitchenStatus = KitchenStatus::Ready;
                    $kitchenCompletedAt = $timestamp->copy()->addMinutes(15);

                    if ($daysAgo === 0) {
                        if ($i < 2) {
                            $kitchenStatus = KitchenStatus::Pending;
                            $kitchenCompletedAt = null;
                        } elseif ($i === 2) {
                            $kitchenStatus = KitchenStatus::Preparing;
                            $kitchenCompletedAt = null;
                        }
                    }

                    $order = new Order([
                        'invoice_number' => $invoice,
                        'user_id' => $cashiers[array_rand($cashiers)]->id,
                        'customer_name' => $customerNames[array_rand($customerNames)],
                        'table_number' => $orderType === OrderType::DineIn ? 'M-'.rand(1, 15) : null,
                        'order_type' => $orderType,
                        'payment_method' => $method,
                        'subtotal' => $subtotal,
                        'tax_amount' => $taxAmount,
                        'discount_amount' => 0,
                        'total_amount' => $totalAmount,
                        'paid_amount' => $paidAmount,
                        'change_amount' => $paidAmount - $totalAmount,
                        'status' => OrderStatus::Completed,
                        'kitchen_status' => $kitchenStatus,
                        'kitchen_completed_at' => $kitchenCompletedAt,
                    ]);
                    $order->created_at = $timestamp;
                    $order->updated_at = $timestamp;
                    $order->saveQuietly();

                    foreach ($lineItems as $li) {
                        $orderItem = new OrderItem(array_merge($li, ['order_id' => $order->id]));
                        $orderItem->created_at = $timestamp;
                        $orderItem->updated_at = $timestamp;
                        $orderItem->saveQuietly();
                    }
                }
            }
        }
    }
}
