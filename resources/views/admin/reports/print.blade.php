<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Bisnis Resmi - Retronics Store</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @page {
            size: A4 portrait;
            margin: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f1f5f9;
            color: #0f172a;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .font-mono {
            font-family: 'JetBrains Mono', monospace;
        }

        .avoid-break {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            body {
                background-color: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            .print-paper {
                box-shadow: none !important;
                border: none !important;
                border-radius: 0 !important;
                padding: 12mm !important;
                max-width: 100% !important;
            }
        }
    </style>
</head>
<body class="py-8 px-4">

    <!-- Floating Action Toolbar (Hidden when printing) -->
    <div class="no-print max-w-4xl mx-auto mb-5 flex flex-wrap items-center justify-between gap-3 bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
        <div>
            <p class="text-xs font-bold text-slate-800">Pratinjau Dokumen Laporan Bisnis (Siap Cetak / Simpan PDF)</p>
            <p class="text-[11px] text-slate-500">Gunakan tombol Cetak / Simpan PDF dan pilih tujuan "Save as PDF".</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button"
                    onclick="window.print()"
                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm transition cursor-pointer">
                Cetak / Simpan PDF
            </button>
            <a href="{{ route('admin.reports.index', request()->query()) }}"
               class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs transition">
                Kembali
            </a>
        </div>
    </div>

    <!-- A4 Print Paper -->
    <div class="print-paper max-w-4xl mx-auto bg-white rounded-3xl border border-slate-200 shadow-sm p-8 sm:p-10 space-y-6">

        <!-- Kop Laporan Resmi -->
        <header class="border-b-2 border-slate-900 pb-5 flex flex-col sm:flex-row sm:items-start justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <img src="{{ asset('images/logo.jpg') }}" alt="Logo Retronics" class="w-12 h-12 rounded-xl object-contain border border-slate-200">
                <div>
                    <h1 class="text-xl font-extrabold text-slate-900 tracking-tight uppercase">
                        Retronics Camera Rental Service
                    </h1>
                    <p class="text-xs text-slate-500">
                        Store Gunung Putri, Kabupaten Bogor, Jawa Barat · Backoffice Administrasi
                    </p>
                </div>
            </div>
            <div class="text-left sm:text-right text-xs space-y-0.5">
                <div class="font-extrabold text-sm text-blue-700 uppercase tracking-wider">
                    Laporan Bisnis & Keuangan
                </div>
                <div class="text-slate-600">
                    Periode:
                    <strong class="text-slate-900">
                        @if($startDate && $endDate)
                            {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d M Y') }} – {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d M Y') }}
                        @elseif($startDate)
                            Mulai {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d M Y') }}
                        @elseif($endDate)
                            Hingga {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d M Y') }}
                        @else
                            Semua Periode Transaksi
                        @endif
                    </strong>
                </div>
                <div class="text-slate-500 text-[11px]">
                    Dicetak: {{ $printedAt->translatedFormat('d M Y, H:i') }} WIB · Oleh: {{ $admin->name ?? 'Admin Store' }}
                </div>
            </div>
        </header>

        <!-- Ringkasan Keuangan Eksekutif -->
        <section class="avoid-break space-y-2.5">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500">
                1. Ringkasan Keuangan Eksekutif
            </h2>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Omset Sewa Terverifikasi</span>
                    <div class="text-lg font-extrabold text-slate-900 mt-0.5">Rp{{ number_format($totalRevenue, 0, ',', '.') }}</div>
                    <span class="text-[10px] text-slate-500">{{ $verifiedCount }} transaksi · rata-rata Rp{{ number_format($avgRevenue, 0, ',', '.') }}</span>
                </div>
                <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Denda Diterima (Lunas)</span>
                    <div class="text-lg font-extrabold text-emerald-700 mt-0.5">Rp{{ number_format($totalFinesPaid, 0, ',', '.') }}</div>
                    <span class="text-[10px] text-slate-500">{{ $countFinesPaid }} pembayaran denda</span>
                </div>
                <div class="p-3.5 rounded-xl border border-blue-200 bg-blue-50">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-blue-700 block">Total Kas Masuk Bersih</span>
                    <div class="text-lg font-extrabold text-blue-700 mt-0.5">Rp{{ number_format($totalCashReceived, 0, ',', '.') }}</div>
                    <span class="text-[10px] text-blue-600">Omset sewa + denda lunas</span>
                </div>
                <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Voucher & Piutang Denda</span>
                    <div class="text-sm font-extrabold text-slate-900 mt-0.5">Diskon: Rp{{ number_format($voucherTotalDiscount, 0, ',', '.') }}</div>
                    <span class="text-[10px] text-rose-600 font-semibold">Belum lunas: Rp{{ number_format($totalFinesUnpaid, 0, ',', '.') }}</span>
                </div>
            </div>
        </section>

        <!-- Diagram Tren Penerimaan (SVG agar 100% tercetak tajam di PDF) -->
        <section class="avoid-break space-y-2.5">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500">
                2. Grafik Tren Penerimaan Sewa Terverifikasi
            </h2>
            <div class="p-4 rounded-2xl border border-slate-200 bg-white">
                @if($trendData->isNotEmpty())
                    @php
                        $barCount = $trendData->count();
                        $svgWidth = max(620, $barCount * 76);
                        $svgHeight = 190;
                        $chartBottom = 152;
                        $maxBarHeight = 112;
                        $slotWidth = $svgWidth / max(1, $barCount);
                        $barWidth = min(46, max(24, $slotWidth * 0.52));
                    @endphp
                    <svg viewBox="0 0 {{ $svgWidth }} {{ $svgHeight }}" class="w-full h-44" role="img" aria-label="Grafik Tren Penerimaan Sewa">
                        <line x1="8" y1="{{ $chartBottom }}" x2="{{ $svgWidth - 8 }}" y2="{{ $chartBottom }}" stroke="#cbd5e1" stroke-width="1.5" />
                        @foreach($trendData as $idx => $trend)
                            @php
                                $barHeight = max(14, round(($trend->revenue / $maxTrendRevenue) * $maxBarHeight));
                                $centerX = ($idx + 0.5) * $slotWidth;
                                $barX = $centerX - ($barWidth / 2);
                                $barY = $chartBottom - $barHeight;
                                $labelValue = $trend->revenue >= 1000000
                                    ? number_format($trend->revenue / 1000000, 1, ',', '.') . ' jt'
                                    : number_format($trend->revenue / 1000, 0, ',', '.') . ' rb';
                                $dateLabel = \Carbon\Carbon::parse($trend->date)->translatedFormat('d M');
                            @endphp
                            <text x="{{ $centerX }}" y="{{ $barY - 6 }}" text-anchor="middle" fill="#334155" font-size="11" font-weight="700">
                                {{ $labelValue }}
                            </text>
                            <rect x="{{ $barX }}" y="{{ $barY }}" width="{{ $barWidth }}" height="{{ $barHeight }}" rx="6" fill="#1d4ed8" />
                            <text x="{{ $centerX }}" y="{{ $chartBottom + 18 }}" text-anchor="middle" fill="#475569" font-size="11" font-weight="600">
                                {{ $dateLabel }}
                            </text>
                        @endforeach
                    </svg>
                @else
                    <p class="text-xs text-slate-400 text-center py-8">Belum ada transaksi terverifikasi pada periode ini.</p>
                @endif
            </div>
        </section>

        <!-- Tabel Rincian Transaksi Terverifikasi -->
        <section class="space-y-2.5">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500">
                3. Rincian Transaksi Terverifikasi ({{ $verifiedRentals->count() }} Pesanan)
            </h2>
            <div class="rounded-2xl border border-slate-200">
                <table class="w-full text-left text-[10px] border-collapse">
                    <thead class="bg-slate-100 text-slate-600 uppercase font-bold">
                        <tr>
                            <th class="py-2 px-2">Kode Rental</th>
                            <th class="py-2 px-2">Penyewa</th>
                            <th class="py-2 px-2">Gear Disewa</th>
                            <th class="py-2 px-2">Periode</th>
                            <th class="py-2 px-2">Status</th>
                            <th class="py-2 px-2 text-right">Omset Sewa</th>
                            <th class="py-2 px-2 text-right">Denda Lunas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($verifiedRentals as $rental)
                            @php
                                $gearNames = $rental->items->map(fn ($i) => ($i->product->name ?? 'Gear') . ' (' . $i->quantity . 'x)')->join(', ');
                                $paidFine = (float) $rental->fines->where('is_paid', true)->sum('amount');
                            @endphp
                            <tr class="avoid-break">
                                <td class="py-2 px-2 font-mono font-bold text-slate-900 break-all">{{ $rental->rental_code }}</td>
                                <td class="py-2 px-2 font-semibold text-slate-800">{{ $rental->user->name ?? '-' }}</td>
                                <td class="py-2 px-2 text-slate-600">{{ $gearNames ?: '-' }}</td>
                                <td class="py-2 px-2 text-slate-600">
                                    {{ $rental->start_date->format('d/m/Y') }}<br>
                                    <span class="text-[9px] text-slate-400">({{ $rental->duration_days }} hari)</span>
                                </td>
                                <td class="py-2 px-2 text-slate-700">{{ $rental->status_label }}</td>
                                <td class="py-2 px-2 text-right font-bold text-slate-900 whitespace-nowrap">
                                    Rp{{ number_format($rental->total_price, 0, ',', '.') }}
                                </td>
                                <td class="py-2 px-2 text-right font-semibold {{ $paidFine > 0 ? 'text-emerald-700' : 'text-slate-400' }} whitespace-nowrap">
                                    Rp{{ number_format($paidFine, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-6 text-center text-slate-400">Tidak ada transaksi terverifikasi pada periode ini.</td>
                            </tr>
                        @endforelse
                        @if($verifiedRentals->isNotEmpty())
                            <tr class="avoid-break bg-slate-50 border-t-2 border-slate-200 font-extrabold text-slate-900">
                                <td colspan="5" class="py-2.5 px-2 text-right uppercase text-[10px] tracking-wider">Total Keseluruhan</td>
                                <td class="py-2.5 px-2 text-right whitespace-nowrap">Rp{{ number_format($totalRevenue, 0, ',', '.') }}</td>
                                <td class="py-2.5 px-2 text-right text-emerald-700 whitespace-nowrap">Rp{{ number_format($totalFinesPaid, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Rekap Gear Terlaris & Efektivitas Promo / Denda -->
        <section class="avoid-break grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="p-4 rounded-2xl border border-slate-200 space-y-2.5">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500">
                    4. Gear Paling Sering Disewa
                </h3>
                @if($topProducts->isNotEmpty())
                    <ul class="space-y-1.5 text-xs">
                        @foreach($topProducts as $idx => $top)
                            <li class="flex items-center justify-between border-b border-slate-100 pb-1 last:border-0 last:pb-0">
                                <span class="font-semibold text-slate-800">{{ $idx + 1 }}. {{ $top->name }}</span>
                                <span class="font-bold text-blue-700">{{ $top->total_units }} unit ({{ $top->tx_count }}x sewa)</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-xs text-slate-400">Belum ada data penyewaan terverifikasi.</p>
                @endif
            </div>

            <div class="p-4 rounded-2xl border border-slate-200 space-y-2.5">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500">
                    5. Catatan Operasional & Promo
                </h3>
                <div class="space-y-1.5 text-xs text-slate-700">
                    <div class="flex justify-between">
                        <span>Pesanan terlambat selesai:</span>
                        <strong>{{ $lateOrdersCount }} pesanan</strong>
                    </div>
                    <div class="flex justify-between">
                        <span>Penggunaan voucher terverifikasi:</span>
                        <strong>{{ $voucherUsedCount }}x (Rp{{ number_format($voucherTotalDiscount, 0, ',', '.') }})</strong>
                    </div>
                    <div class="flex justify-between">
                        <span>Total pesanan (semua status):</span>
                        <strong>{{ $totalOrders }} pesanan</strong>
                    </div>
                </div>
            </div>
        </section>

        <!-- Pengesahan Admin -->
        <footer class="avoid-break pt-4 border-t border-slate-200 flex items-end justify-between text-xs text-slate-500">
            <div>
                Dokumen ini dihasilkan oleh sistem Backoffice Retronics.<br>
                Hanya transaksi terverifikasi yang dihitung dalam omset bersih.
            </div>
            <div class="text-center min-w-[180px]">
                <p class="text-slate-600">Gunung Putri, {{ $printedAt->translatedFormat('d M Y') }}</p>
                <div class="h-14"></div>
                <p class="font-bold text-slate-900 border-t border-slate-400 pt-1">{{ $admin->name ?? 'Administrator Store' }}</p>
                <p class="text-[10px] text-slate-400">Admin Store Retronics</p>
            </div>
        </footer>

    </div>

</body>
</html>
