<?php

namespace Database\Seeders;

use App\Models\Fine;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Rental;
use App\Models\RentalItem;
use App\Models\RentalVerification;
use App\Models\Review;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Database\Seeder;

class DemoPresentationSeeder extends Seeder
{
    /**
     * Seed realistic demo account (yusuf12@gmail.com) and sample rentals covering all review scenarios.
     */
    public function run(): void
    {
        if (app()->environment('production') && ! filter_var(env('ALLOW_DEMO_SEED', false), FILTER_VALIDATE_BOOLEAN)) {
            $this->command?->warn('DemoPresentationSeeder dinonaktifkan pada environment production.');

            return;
        }

        $admin = User::where('role', 'admin')->first();

        $yusuf = User::updateOrCreate(
            ['email' => 'yusuf12@gmail.com'],
            [
                'name' => 'Yusuf Pratama',
                'password' => bcrypt('password123'),
                'role' => 'customer',
                'phone' => '081298765432',
                'address' => 'Jl. Raya Gunung Putri No. 45, Kab. Bogor',
                'id_card_number' => '3201021505010002',
                'terms_agreed_at' => now()->subDays(14),
            ]
        );

        $products = Product::where('is_active', true)->orderBy('id')->get();
        if ($products->isEmpty()) {
            return;
        }

        $pickProduct = fn (int $index): Product => $products[$index % $products->count()];

        $signatureSample = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        $scenarios = [
            [
                'code' => 'RET-YSF-001',
                'product' => $pickProduct(0),
                'start_date' => now()->subDays(10)->toDateString(),
                'end_date' => now()->subDays(8)->toDateString(),
                'duration' => 3,
                'status' => 'completed',
                'verification' => RentalVerification::STATUS_DISETUJUI,
                'payment' => Payment::STATUS_SUCCESS,
                'returned_at' => now()->subDays(8)->setHour(18),
                'item_condition_after' => 'layak_tersedia',
                'notes' => 'Dipakai untuk dokumentasi acara sekolah.',
                'admin_notes' => 'Unit kembali lengkap dan bersih.',
                'with_review' => true,
            ],
            [
                'code' => 'RET-YSF-002',
                'product' => $pickProduct(1),
                'start_date' => now()->subDays(5)->toDateString(),
                'end_date' => now()->subDays(2)->toDateString(),
                'duration' => 3,
                'status' => 'in_use',
                'verification' => RentalVerification::STATUS_DISETUJUI,
                'payment' => Payment::STATUS_SUCCESS,
                'notes' => 'Simulasi pesanan melewati batas waktu (terlambat 2 hari).',
                'admin_notes' => null,
            ],
            [
                'code' => 'RET-YSF-003',
                'product' => $pickProduct(2),
                'start_date' => now()->subDay()->toDateString(),
                'end_date' => now()->addDays(2)->toDateString(),
                'duration' => 3,
                'status' => 'in_use',
                'verification' => RentalVerification::STATUS_DISETUJUI,
                'payment' => Payment::STATUS_SUCCESS,
                'notes' => 'Sedang disewa, siap diuji pengembalian sebelum tenggat.',
                'admin_notes' => null,
            ],
            [
                'code' => 'RET-YSF-004',
                'product' => $pickProduct(3),
                'start_date' => now()->toDateString(),
                'end_date' => now()->addDays(2)->toDateString(),
                'duration' => 3,
                'status' => 'ready_pickup',
                'verification' => RentalVerification::STATUS_DISETUJUI,
                'payment' => Payment::STATUS_SUCCESS,
                'notes' => 'Unit siap diambil di store.',
                'admin_notes' => null,
            ],
            [
                'code' => 'RET-YSF-005',
                'product' => $pickProduct(4),
                'start_date' => now()->addDay()->toDateString(),
                'end_date' => now()->addDays(3)->toDateString(),
                'duration' => 3,
                'status' => 'confirmed',
                'verification' => RentalVerification::STATUS_DISETUJUI,
                'payment' => Payment::STATUS_SUCCESS,
                'notes' => 'Pembayaran dan dokumen sudah disetujui, siap diproses operasional.',
                'admin_notes' => null,
            ],
            [
                'code' => 'RET-YSF-006',
                'product' => $pickProduct(5),
                'start_date' => now()->addDays(2)->toDateString(),
                'end_date' => now()->addDays(4)->toDateString(),
                'duration' => 3,
                'status' => 'waiting_verification',
                'verification' => RentalVerification::STATUS_MENUNGGU,
                'payment' => Payment::STATUS_WAITING_VERIFICATION,
                'notes' => 'Bukti transfer sudah dikirim, menunggu verifikasi admin.',
                'admin_notes' => null,
            ],
            [
                'code' => 'RET-YSF-007',
                'product' => $pickProduct(6),
                'start_date' => now()->addDays(3)->toDateString(),
                'end_date' => now()->addDays(5)->toDateString(),
                'duration' => 3,
                'status' => 'pending_payment',
                'verification' => RentalVerification::STATUS_MENUNGGU,
                'payment' => null,
                'notes' => 'Pesanan baru dibuat, belum mengunggah bukti pembayaran.',
                'admin_notes' => null,
            ],
            [
                'code' => 'RET-YSF-008',
                'product' => $pickProduct(7),
                'start_date' => now()->addDays(4)->toDateString(),
                'end_date' => now()->addDays(6)->toDateString(),
                'duration' => 3,
                'status' => 'waiting_verification',
                'verification' => RentalVerification::STATUS_PERLU_REVISI,
                'payment' => Payment::STATUS_WAITING_VERIFICATION,
                'notes' => 'Contoh pesanan yang membutuhkan revisi dokumen oleh penyewa.',
                'admin_notes' => null,
                'verification_notes' => 'Foto KTP agak buram, silakan unggah ulang foto KTP yang lebih jelas.',
            ],
            [
                'code' => 'RET-YSF-009',
                'product' => $pickProduct(8),
                'start_date' => now()->subDays(7)->toDateString(),
                'end_date' => now()->subDays(6)->toDateString(),
                'duration' => 2,
                'status' => 'cancelled',
                'verification' => RentalVerification::STATUS_MENUNGGU,
                'payment' => null,
                'notes' => 'Jadwal pemotretan dibatalkan.',
                'admin_notes' => 'Dibatalkan oleh penyewa.',
            ],
            [
                'code' => 'RET-YSF-010',
                'product' => $pickProduct(9),
                'start_date' => now()->subDays(14)->toDateString(),
                'end_date' => now()->subDays(12)->toDateString(),
                'duration' => 3,
                'status' => 'completed',
                'verification' => RentalVerification::STATUS_DISETUJUI,
                'payment' => Payment::STATUS_SUCCESS,
                'returned_at' => now()->subDays(11)->setHour(15),
                'item_condition_after' => 'layak_tersedia',
                'notes' => 'Contoh riwayat selesai dengan denda keterlambatan 1 hari (lunas).',
                'admin_notes' => 'Terlambat 1 hari, denda telah dilunasi di store.',
                'with_late_fine' => true,
            ],
            [
                'code' => 'RET-YSF-011',
                'product' => $pickProduct(10),
                'start_date' => '2026-12-17',
                'end_date' => '2026-12-20',
                'duration' => 3,
                'status' => 'in_use',
                'verification' => RentalVerification::STATUS_DISETUJUI,
                'payment' => Payment::STATUS_SUCCESS,
                'payment_method' => 'qris',
                'notes' => 'Sewa 3 hari (17–20 Des 2026) untuk uji fitur pengembalian barang sebelum tenggat.',
                'admin_notes' => null,
            ],
        ];

        foreach ($scenarios as $index => $item) {
            /** @var Product $product */
            $product = $item['product'];
            $subtotal = (float) $product->price_per_day * $item['duration'];
            $proofPath = $item['payment'] !== null ? ($product->image ?? 'canon-eos-r50.png') : null;

            $rental = Rental::updateOrCreate(
                ['rental_code' => $item['code']],
                [
                    'user_id' => $yusuf->id,
                    'start_date' => $item['start_date'],
                    'end_date' => $item['end_date'],
                    'duration_days' => $item['duration'],
                    'total_price' => $subtotal,
                    'discount_amount' => 0,
                    'status' => $item['status'],
                    'payment_method' => $item['payment'] !== null ? ($item['payment_method'] ?? 'transfer_bca') : null,
                    'payment_proof' => $proofPath,
                    'notes' => $item['notes'],
                    'admin_notes' => $item['admin_notes'],
                    'item_condition_after' => $item['item_condition_after'] ?? null,
                    'returned_at' => $item['returned_at'] ?? null,
                ]
            );

            $rentalItem = RentalItem::updateOrCreate(
                [
                    'rental_id' => $rental->id,
                    'product_id' => $product->id,
                ],
                [
                    'quantity' => 1,
                    'price_per_day' => $product->price_per_day,
                    'subtotal' => $subtotal,
                ]
            );

            RentalVerification::updateOrCreate(
                ['rental_id' => $rental->id],
                [
                    'user_id' => $yusuf->id,
                    'id_card_number' => $yusuf->id_card_number,
                    'birth_date' => '2001-05-15',
                    'rental_purpose' => 'Dokumentasi & Produksi Konten',
                    'emergency_contact_name' => 'Ahmad Pratama',
                    'emergency_contact_phone' => '081345678901',
                    'emergency_contact_relation' => 'Saudara Kandung',
                    'signature_data' => $signatureSample,
                    'agreement_signed_at' => now()->subDays(10),
                    'agreement_ip_address' => '127.0.0.1',
                    'requires_stamp_duty' => false,
                    'stamp_duty_amount' => 0,
                    'verification_status' => $item['verification'],
                    'verified_by' => $item['verification'] === RentalVerification::STATUS_DISETUJUI ? $admin?->id : null,
                    'verified_at' => $item['verification'] === RentalVerification::STATUS_DISETUJUI ? now()->subDays(5) : null,
                    'admin_notes' => $item['verification_notes'] ?? null,
                ]
            );

            if ($item['payment'] !== null) {
                Payment::updateOrCreate(
                    ['payment_code' => 'PAY-YSF-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT)],
                    [
                        'rental_id' => $rental->id,
                        'amount' => $subtotal,
                        'payment_method' => $item['payment_method'] ?? 'transfer_bca',
                        'payment_date' => now()->subDays(2),
                        'payment_proof' => $proofPath,
                        'status' => $item['payment'],
                        'verified_by' => $item['payment'] === Payment::STATUS_SUCCESS ? $admin?->id : null,
                        'verified_at' => $item['payment'] === Payment::STATUS_SUCCESS ? now()->subDay() : null,
                        'notes' => $item['payment'] === Payment::STATUS_SUCCESS ? 'Pembayaran terverifikasi.' : null,
                    ]
                );
            }

            if (! empty($item['with_review'])) {
                Review::updateOrCreate(
                    [
                        'user_id' => $yusuf->id,
                        'product_id' => $product->id,
                        'rental_id' => $rental->id,
                    ],
                    [
                        'rating' => 5,
                        'comment' => 'Unit sangat bersih, baterai penuh, dan pelayanan store cepat.',
                    ]
                );
            }

            if (! empty($item['with_late_fine'])) {
                Fine::updateOrCreate(
                    [
                        'rental_id' => $rental->id,
                        'type' => Fine::TYPE_LATE,
                    ],
                    [
                        'rental_item_id' => $rentalItem->id,
                        'amount' => 50000,
                        'days_late' => 1,
                        'rate_per_day' => 50000,
                        'reason' => 'Terlambat mengembalikan unit 1 hari dari batas waktu.',
                        'assessed_by' => $admin?->id,
                        'is_paid' => true,
                        'paid_at' => now()->subDays(11),
                        'payment_reference' => 'TUNAI-STORE-01',
                    ]
                );
            }
        }

        foreach ([$pickProduct(0), $pickProduct(1)] as $wishProduct) {
            Wishlist::firstOrCreate([
                'user_id' => $yusuf->id,
                'product_id' => $wishProduct->id,
            ]);
        }
    }
}
