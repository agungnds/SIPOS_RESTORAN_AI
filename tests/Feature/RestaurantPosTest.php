<?php

namespace Tests\Feature;

use App\Enums\KitchenStatus;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestaurantPosTest extends TestCase
{
    use RefreshDatabase;

    public function test_three_roles_can_login_and_inactive_user_is_blocked(): void
    {
        foreach ([UserRole::SuperUser, UserRole::Admin, UserRole::Staff] as $role) {
            $user = User::factory()->create([
                'email' => "{$role->value}@test.local",
                'password' => 'secret123',
                'role' => $role,
                'is_active' => true,
            ]);

            $response = $this->post('/login', [
                'email' => $user->email,
                'password' => 'secret123',
            ]);

            $response->assertRedirect(route('dashboard'));
            $this->assertAuthenticatedAs($user);
            $this->post('/logout');
        }

        $inactive = User::factory()->create([
            'email' => 'nonaktif@test.local',
            'password' => 'secret123',
            'is_active' => false,
        ]);

        $this->post('/login', [
            'email' => $inactive->email,
            'password' => 'secret123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_role_based_access_control_enforces_menu_permissions(): void
    {
        $staff = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();
        $superUser = User::factory()->superUser()->create();

        // Pegawai biasa boleh akses Dashboard & POS, tapi ditolak (403) di Edit Menu, Rekap, dan Kelola Pegawai
        $this->actingAs($staff)->get('/dashboard')->assertOk();
        $this->actingAs($staff)->get('/pos')->assertOk();
        $this->actingAs($staff)->get('/products')->assertForbidden();
        $this->actingAs($staff)->get('/reports')->assertForbidden();
        $this->actingAs($staff)->get('/users')->assertForbidden();

        // Admin boleh akses Dashboard, POS, Edit Menu, dan Rekap, tapi ditolak (403) di Kelola Pegawai
        $this->actingAs($admin)->get('/products')->assertOk();
        $this->actingAs($admin)->get('/categories')->assertOk();
        $this->actingAs($admin)->get('/reports')->assertOk();
        $this->actingAs($admin)->get('/users')->assertForbidden();

        // Super User memiliki akses penuh termasuk Kelola Pegawai
        $this->actingAs($superUser)->get('/users')->assertOk();
        $this->actingAs($superUser)->post('/users', [
            'name' => 'Kasir Baru',
            'email' => 'kasirbaru@restopos.test',
            'role' => UserRole::Staff->value,
            'password' => 'password123',
            'is_active' => true,
        ])->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'kasirbaru@restopos.test',
            'role' => UserRole::Staff->value,
        ]);
    }

    public function test_pos_checkout_calculates_totals_and_renders_receipt(): void
    {
        $cashier = User::factory()->staff()->create();
        $category = Category::create([
            'name' => 'Makanan Utama',
            'slug' => 'makanan-utama',
            'icon' => '🍛',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $nasiGoreng = Product::create([
            'category_id' => $category->id,
            'sku' => 'MKN-101',
            'name' => 'Nasi Goreng Spesial',
            'slug' => 'nasi-goreng-spesial',
            'price' => 40000,
            'image_url' => '/images/menu/mkn-001.jpg',
            'is_available' => true,
        ]);

        $esTeh = Product::create([
            'category_id' => $category->id,
            'sku' => 'MNM-101',
            'name' => 'Es Teh Manis',
            'slug' => 'es-teh-manis',
            'price' => 10000,
            'image_url' => '/images/menu/mnm-001.jpg',
            'is_available' => true,
        ]);

        // Subtotal: (2 * 40.000) + (1 * 10.000) = 90.000
        // Diskon: 10.000 -> DPP = 80.000 -> PB1 10% = 8.000 -> Total = 88.000
        // Tunai: 100.000 -> Kembalian = 12.000
        $response = $this->actingAs($cashier)->post('/pos/orders', [
            'customer_name' => 'Bapak Hendra',
            'table_number' => 'M-05',
            'order_type' => OrderType::DineIn->value,
            'payment_method' => PaymentMethod::Cash->value,
            'discount_amount' => 10000,
            'apply_tax' => true,
            'paid_amount' => 100000,
            'items' => [
                ['product_id' => $nasiGoreng->id, 'quantity' => 2, 'notes' => 'Pedas sedang'],
                ['product_id' => $esTeh->id, 'quantity' => 1, 'notes' => 'Es sedikit'],
            ],
        ]);

        $order = Order::firstOrFail();
        $response->assertRedirect(route('pos.receipt', $order));

        $this->assertSame(90000, $order->subtotal);
        $this->assertSame(10000, $order->discount_amount);
        $this->assertSame(8000, $order->tax_amount);
        $this->assertSame(88000, $order->total_amount);
        $this->assertSame(100000, $order->paid_amount);
        $this->assertSame(12000, $order->change_amount);

        $this->actingAs($cashier)
            ->get(route('pos.receipt', $order))
            ->assertOk()
            ->assertSee($order->invoice_number)
            ->assertSee('Nasi Goreng Spesial');
    }

    public function test_pos_rejects_order_when_product_is_unavailable(): void
    {
        $cashier = User::factory()->staff()->create();
        $category = Category::create([
            'name' => 'Minuman',
            'slug' => 'minuman',
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'sku' => 'MNM-999',
            'name' => 'Kopi Spesial',
            'slug' => 'kopi-spesial',
            'price' => 25000,
            'is_available' => false,
        ]);

        $this->actingAs($cashier)->post('/pos/orders', [
            'order_type' => OrderType::Takeaway->value,
            'payment_method' => PaymentMethod::Qris->value,
            'paid_amount' => 100000,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ])->assertSessionHasErrors('items');

        $this->assertSame(0, Order::count());
    }

    public function test_admin_can_manage_products_export_csv_and_void_order(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::create([
            'name' => 'Camilan',
            'slug' => 'camilan',
            'is_active' => true,
        ]);

        // Tambah produk baru lewat Menu Edit
        $this->actingAs($admin)->post('/products', [
            'category_id' => $category->id,
            'sku' => 'CML-777',
            'name' => 'Pisang Crispy',
            'description' => 'Pisang goreng keju lumer',
            'price' => 20000,
            'image_url' => '/images/menu/dst-001.jpg',
            'is_available' => true,
        ])->assertRedirect(route('products.index'));

        $product = Product::where('sku', 'CML-777')->firstOrFail();
        $this->assertSame('/images/menu/dst-001.jpg', $product->image_url);

        // Buat 1 transaksi lalu batalkan (Void) lewat Rekap Penjualan
        $this->actingAs($admin)->post('/pos/orders', [
            'order_type' => OrderType::Takeaway->value,
            'payment_method' => PaymentMethod::Qris->value,
            'apply_tax' => false,
            'paid_amount' => 60000,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 3],
            ],
        ]);

        $order = Order::firstOrFail();

        // Export CSV Rekap Penjualan
        $csvResponse = $this->actingAs($admin)->get('/reports/export');
        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('Content-Type'));

        // Void transaksi mengubah status menjadi Cancelled
        $this->actingAs($admin)
            ->patch(route('reports.orders.cancel', $order))
            ->assertRedirect();

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
    }

    public function test_chef_can_only_access_kitchen_queue_and_update_order_status(): void
    {
        $cashier = User::factory()->staff()->create();
        $chef = User::factory()->chef()->create([
            'email' => 'koki@test.local',
            'password' => 'secret123',
        ]);

        // Login sebagai Koki langsung diarahkan ke /kitchen
        $this->post('/login', [
            'email' => $chef->email,
            'password' => 'secret123',
        ])->assertRedirect(route('kitchen.index'));

        // Koki hanya bisa membuka Antrian Dapur, menu lain ditolak (403)
        $this->actingAs($chef)->get('/kitchen')->assertOk();
        $this->actingAs($chef)->get('/dashboard')->assertForbidden();
        $this->actingAs($chef)->get('/pos')->assertForbidden();
        $this->actingAs($chef)->get('/products')->assertForbidden();
        $this->actingAs($chef)->get('/reports')->assertForbidden();
        $this->actingAs($chef)->get('/users')->assertForbidden();

        // Kasir input pesanan baru -> otomatis masuk antrian dapur (Pending)
        $category = Category::create([
            'name' => 'Makanan',
            'slug' => 'makanan',
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'sku' => 'MKN-888',
            'name' => 'Sate Kambing Muda',
            'slug' => 'sate-kambing-muda',
            'price' => 55000,
            'is_available' => true,
        ]);

        $this->actingAs($cashier)->post('/pos/orders', [
            'customer_name' => 'Pak Budi',
            'table_number' => 'M-09',
            'order_type' => OrderType::DineIn->value,
            'payment_method' => PaymentMethod::Cash->value,
            'paid_amount' => 100000,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ]);

        $order = Order::firstOrFail();
        $this->assertSame(KitchenStatus::Pending, $order->kitchen_status);

        // Pesanan muncul di antrian dapur koki
        $this->actingAs($chef)
            ->get('/kitchen')
            ->assertOk()
            ->assertSee($order->invoice_number)
            ->assertSee('Sate Kambing Muda');

        // Koki mengupdate status menjadi Sedang Dimasak lalu Selesai Dibuat
        $this->actingAs($chef)
            ->patch(route('kitchen.update-status', $order), [
                'kitchen_status' => KitchenStatus::Preparing->value,
            ])
            ->assertRedirect(route('kitchen.index'));

        $this->assertSame(KitchenStatus::Preparing, $order->fresh()->kitchen_status);

        $this->actingAs($chef)
            ->patch(route('kitchen.update-status', $order), [
                'kitchen_status' => KitchenStatus::Ready->value,
            ])
            ->assertRedirect(route('kitchen.index'));

        $freshOrder = $order->fresh();
        $this->assertSame(KitchenStatus::Ready, $freshOrder->kitchen_status);
        $this->assertNotNull($freshOrder->kitchen_completed_at);
    }

    public function test_kitchen_poll_signature_changes_when_new_invoice_arrives(): void
    {
        $cashier = User::factory()->staff()->create();
        $chef = User::factory()->chef()->create();
        $category = Category::create([
            'name' => 'Minuman',
            'slug' => 'minuman',
            'is_active' => true,
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'sku' => 'MNM-500',
            'name' => 'Es Kopi',
            'slug' => 'es-kopi',
            'price' => 20000,
            'is_available' => true,
        ]);

        $initialSignature = $this->actingAs($chef)
            ->getJson(route('kitchen.poll'))
            ->assertOk()
            ->json('signature');

        $this->actingAs($cashier)->post('/pos/orders', [
            'order_type' => OrderType::Takeaway->value,
            'payment_method' => PaymentMethod::Cash->value,
            'paid_amount' => 50000,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ]);

        $updatedSignature = $this->actingAs($chef)
            ->getJson(route('kitchen.poll'))
            ->assertOk()
            ->json('signature');

        $this->assertNotSame($initialSignature, $updatedSignature);
    }

    public function test_super_user_can_update_settings_and_enable_auto_print_pos_flow(): void
    {
        $superUser = User::factory()->superUser()->create();
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();

        // Hanya Super User yang dapat membuka Pengaturan
        $this->actingAs($admin)->get('/settings')->assertForbidden();
        $this->actingAs($staff)->get('/settings')->assertForbidden();
        $this->actingAs($superUser)->get('/settings')->assertOk();

        // Super User mengubah nama resto, header, footer, dan mengaktifkan auto_print
        $this->actingAs($superUser)->put('/settings', [
            'restaurant_name' => 'Warung Sedap Malam',
            'auto_print' => true,
            'receipt_header' => "Jl. Sudirman No. 10\nJakarta Pusat",
            'receipt_footer' => 'Wifi: SedapGratis123',
        ])->assertRedirect(route('settings.index'));

        $setting = Setting::current();
        $this->assertSame('Warung Sedap Malam', $setting->restaurant_name);
        $this->assertTrue($setting->auto_print);

        // Nama restoran baru tampil di sidebar dashboard
        $this->actingAs($superUser)
            ->get('/dashboard')
            ->assertSee('Warung Sedap Malam');

        // Saat auto_print aktif, checkout POS langsung kembali ke /pos (bukan ke halaman struk)
        $category = Category::create(['name' => 'Makanan', 'slug' => 'makanan', 'is_active' => true]);
        $product = Product::create([
            'category_id' => $category->id,
            'sku' => 'MKN-321',
            'name' => 'Ayam Penyet',
            'slug' => 'ayam-penyet',
            'price' => 30000,
            'is_available' => true,
        ]);

        $checkoutResponse = $this->actingAs($staff)->post('/pos/orders', [
            'order_type' => OrderType::DineIn->value,
            'payment_method' => PaymentMethod::Cash->value,
            'paid_amount' => 50000,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ]);

        $order = Order::firstOrFail();
        $checkoutResponse
            ->assertRedirect(route('pos.index'))
            ->assertSessionHas('print_receipt_url', route('pos.receipt', ['order' => $order, 'embed' => 1]));

        // Struk menampilkan nama resto, header, dan footer baru
        $this->actingAs($staff)
            ->get(route('pos.receipt', $order))
            ->assertOk()
            ->assertSee('Warung Sedap Malam')
            ->assertSee('Jl. Sudirman No. 10')
            ->assertSee('Wifi: SedapGratis123');
    }
}
