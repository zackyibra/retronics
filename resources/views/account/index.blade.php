@extends('layouts.app')

@section('title', 'Profil & Password | Retronics – Rental Fotografi')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 md:py-12">

    <!-- Breadcrumb -->
    <nav class="flex items-center gap-2 text-xs text-slate-500 mb-6">
        <a href="{{ route('home') }}" class="hover:text-brand-600 transition">Beranda</a>
        <span class="text-slate-300">›</span>
        <a href="{{ route('account.index') }}" class="hover:text-brand-600 transition">Akun Saya</a>
        <span class="text-slate-300">›</span>
        <span class="text-slate-800 font-semibold">Profil & Password</span>
    </nav>

    <!-- Header -->
    <div class="mb-8">
        <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 font-display tracking-tight">
            Profil & Password
        </h1>
        <p class="text-slate-500 text-sm mt-1">
            Jaga informasi tetap terbaru agar koordinasi sewa lebih mudah.
        </p>
    </div>

    @if (session('success'))
        <div class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm flex items-center justify-between">
            <span class="font-medium">✓ {{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 font-bold">✕</button>
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs sm:text-sm">
            <div class="font-bold mb-1">Periksa isian berikut:</div>
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

        <!-- LEFT SIDEBAR: Akun Saya Navigation (Matching Figma) -->
        <div class="lg:col-span-3">
            <div class="bg-white p-5 rounded-3xl border border-slate-200 shadow-sm space-y-2 sticky top-24">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400 px-3 py-1">
                    Akun Saya
                </h2>

                <nav class="space-y-1 text-sm font-semibold">
                    <a href="{{ route('account.index') }}"
                       class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl bg-brand-50 text-brand-600 font-bold transition">
                        <span>Profil & Password</span>
                    </a>

                    <a href="{{ route('account.rentals') }}"
                       class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-slate-600 hover:text-brand-600 hover:bg-slate-50 transition">
                        <span>Riwayat Sewa</span>
                        @if($recentRentals->isNotEmpty())
                            <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">
                                {{ $recentRentals->count() }}
                            </span>
                        @endif
                    </a>

                    <a href="{{ route('account.wishlist') }}"
                       class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-slate-600 hover:text-brand-600 hover:bg-slate-50 transition">
                        <span>Wishlist</span>
                        @if($wishlistsCount > 0)
                            <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">
                                {{ $wishlistsCount }}
                            </span>
                        @endif
                    </a>

                    <form method="POST" action="{{ route('logout') }}" class="pt-2 border-t border-slate-100">
                        @csrf
                        <button type="submit"
                                class="w-full text-left px-3.5 py-2.5 rounded-xl text-slate-600 hover:text-rose-600 hover:bg-rose-50 font-semibold transition">
                            Logout
                        </button>
                    </form>
                </nav>
            </div>
        </div>

        <!-- RIGHT CONTENT: Data Pribadi & Ubah Password (lg:col-span-9) -->
        <div class="lg:col-span-9 space-y-8">

            <!-- Card: Data pribadi -->
            <div class="bg-white p-6 sm:p-8 rounded-3xl border border-slate-200 shadow-sm space-y-6">
                <h2 class="text-xl font-bold text-slate-900 font-display">
                    Data pribadi
                </h2>

                <!-- User Avatar Header (Interactive) -->
                @php
                    $avatarUrl = $user->avatarUrl();
                    $initials = $user->initials();
                @endphp
                <div x-data="{
                        open: {{ $errors->has('avatar') ? 'true' : 'false' }},
                        showLightbox: false,
                        previewUrl: null,
                        fileName: '',
                        isDragging: false,
                        hasImage: {{ $avatarUrl ? 'true' : 'false' }},
                        imgEl: null,
                        cropSize: 208,
                        zoom: 1,
                        offsetX: 0,
                        offsetY: 0,
                        panning: false,
                        panStartX: 0,
                        panStartY: 0,
                        submitting: false,
                        handleFiles(files) {
                            if (!files || !files.length) return;
                            const file = files[0];
                            this.fileName = file.name;
                            if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
                            this.previewUrl = URL.createObjectURL(file);

                            const img = new Image();
                            img.onload = () => {
                                this.imgEl = img;
                                this.zoom = 1;
                                this.offsetX = 0;
                                this.offsetY = 0;
                                this.$nextTick(() => this.drawCropCanvas());
                            };
                            img.onerror = () => {
                                this.imgEl = null;
                            };
                            img.src = this.previewUrl;
                        },
                        clampOffsets() {
                            if (!this.imgEl) return;
                            const baseScale = Math.max(this.cropSize / this.imgEl.naturalWidth, this.cropSize / this.imgEl.naturalHeight);
                            const scale = baseScale * this.zoom;
                            const drawW = this.imgEl.naturalWidth * scale;
                            const drawH = this.imgEl.naturalHeight * scale;
                            const maxX = Math.max(0, (drawW - this.cropSize) / 2);
                            const maxY = Math.max(0, (drawH - this.cropSize) / 2);
                            this.offsetX = Math.min(maxX, Math.max(-maxX, this.offsetX));
                            this.offsetY = Math.min(maxY, Math.max(-maxY, this.offsetY));
                        },
                        drawCropCanvas() {
                            const canvas = this.$refs.cropCanvas;
                            if (!canvas || !this.imgEl) return;
                            this.clampOffsets();
                            const ctx = canvas.getContext('2d');
                            const size = this.cropSize;
                            ctx.clearRect(0, 0, size, size);
                            const baseScale = Math.max(size / this.imgEl.naturalWidth, size / this.imgEl.naturalHeight);
                            const scale = baseScale * this.zoom;
                            const drawW = this.imgEl.naturalWidth * scale;
                            const drawH = this.imgEl.naturalHeight * scale;
                            const x = (size - drawW) / 2 + this.offsetX;
                            const y = (size - drawH) / 2 + this.offsetY;
                            ctx.drawImage(this.imgEl, x, y, drawW, drawH);
                        },
                        startPan(clientX, clientY) {
                            this.panning = true;
                            this.panStartX = clientX - this.offsetX;
                            this.panStartY = clientY - this.offsetY;
                        },
                        movePan(clientX, clientY) {
                            if (!this.panning) return;
                            this.offsetX = clientX - this.panStartX;
                            this.offsetY = clientY - this.panStartY;
                            this.drawCropCanvas();
                        },
                        endPan() {
                            this.panning = false;
                        },
                        resetCrop() {
                            this.zoom = 1;
                            this.offsetX = 0;
                            this.offsetY = 0;
                            this.drawCropCanvas();
                        },
                        submitCropped(form) {
                            if (!this.imgEl) {
                                form.submit();
                                return;
                            }
                            this.submitting = true;
                            const outSize = 512;
                            const outCanvas = document.createElement('canvas');
                            outCanvas.width = outSize;
                            outCanvas.height = outSize;
                            const ctx = outCanvas.getContext('2d');
                            const ratio = outSize / this.cropSize;
                            const baseScale = Math.max(this.cropSize / this.imgEl.naturalWidth, this.cropSize / this.imgEl.naturalHeight);
                            const scale = baseScale * this.zoom * ratio;
                            const drawW = this.imgEl.naturalWidth * scale;
                            const drawH = this.imgEl.naturalHeight * scale;
                            const x = (outSize - drawW) / 2 + this.offsetX * ratio;
                            const y = (outSize - drawH) / 2 + this.offsetY * ratio;
                            ctx.drawImage(this.imgEl, x, y, drawW, drawH);

                            outCanvas.toBlob((blob) => {
                                if (blob) {
                                    const croppedFile = new File([blob], 'avatar-cropped.jpg', { type: 'image/jpeg' });
                                    const dt = new DataTransfer();
                                    dt.items.add(croppedFile);
                                    this.$refs.avatarInput.files = dt.files;
                                }
                                form.submit();
                            }, 'image/jpeg', 0.92);
                        },
                        handleDrop(event) {
                            this.isDragging = false;
                            const files = event.dataTransfer.files;
                            if (files && files.length) {
                                this.$refs.avatarInput.files = files;
                                this.handleFiles(files);
                            }
                        },
                        resetPicker() {
                            this.open = false;
                            if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
                            this.previewUrl = null;
                            this.imgEl = null;
                            this.fileName = '';
                            if (this.$refs.avatarInput) this.$refs.avatarInput.value = '';
                        },
                        handleAvatarClick() {
                            if (this.previewUrl || this.hasImage) {
                                this.showLightbox = true;
                            } else {
                                this.open = !this.open;
                            }
                        }
                    }"
                     @mousemove.window="movePan($event.clientX, $event.clientY)"
                     @mouseup.window="endPan()"
                     @touchmove.window="if (panning && $event.touches.length) movePan($event.touches[0].clientX, $event.touches[0].clientY)"
                     @touchend.window="endPan()"
                     @keydown.escape.window="showLightbox = false"
                     class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <button type="button"
                                    @click="handleAvatarClick()"
                                    :title="(previewUrl || hasImage) ? 'Klik untuk pratinjau detail foto' : 'Klik untuk unggah foto profil'"
                                    class="group relative w-16 h-16 rounded-full overflow-hidden bg-brand-50 text-brand-600 font-display font-extrabold text-xl flex items-center justify-center border border-brand-100 shadow-xs focus:outline-none focus:ring-2 focus:ring-brand-500">
                                <template x-if="previewUrl">
                                    <img :src="previewUrl" alt="Preview Foto Profil" class="w-full h-full object-cover">
                                </template>
                                <template x-if="!previewUrl">
                                    @if ($avatarUrl)
                                        <img src="{{ $avatarUrl }}" alt="Foto Profil {{ $user->name }}" class="w-full h-full object-cover">
                                    @else
                                        <span>{{ $initials }}</span>
                                    @endif
                                </template>
                                <span class="absolute inset-0 bg-slate-900/50 text-white opacity-0 group-hover:opacity-100 transition flex items-center justify-center">
                                    <template x-if="previewUrl || hasImage">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"></path>
                                        </svg>
                                    </template>
                                    <template x-if="!previewUrl && !hasImage">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        </svg>
                                    </template>
                                </span>
                            </button>
                            <div>
                                <div class="font-extrabold text-lg text-slate-900">{{ $user->name }}</div>
                                <span class="inline-block mt-0.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600">
                                    {{ $user->isAdmin() ? 'Administrator Store' : 'Pelanggan Retronics' }}
                                </span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="button"
                                    @click="open = !open"
                                    class="px-3.5 py-2 rounded-xl text-xs font-bold text-brand-700 bg-brand-50 hover:bg-brand-100 border border-brand-100 transition inline-flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                </svg>
                                <span>{{ $avatarUrl ? 'Ganti Foto' : 'Unggah Foto' }}</span>
                            </button>

                            @if ($avatarUrl)
                                <form method="POST" action="{{ route('account.avatar.destroy') }}" onsubmit="return confirm('Hapus foto profil dan kembali ke inisial?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="px-3.5 py-2 rounded-xl text-xs font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 border border-rose-100 transition">
                                        Hapus Foto
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    <!-- Interactive Avatar Upload Panel -->
                    <form x-show="open"
                          x-cloak
                          x-transition
                          method="POST"
                          action="{{ route('account.avatar.update') }}"
                          enctype="multipart/form-data"
                          @submit.prevent="submitCropped($el)"
                          class="p-4 sm:p-5 rounded-2xl border border-brand-100 bg-brand-50/40 space-y-4">
                        @csrf

                        <div @dragover.prevent="isDragging = true"
                             @dragleave.prevent="isDragging = false"
                             @drop.prevent="handleDrop($event)"
                             :class="isDragging ? 'border-brand-500 bg-brand-50' : 'border-slate-300 bg-white'"
                             class="relative rounded-xl border-2 border-dashed p-4 text-center transition">
                            <input type="file"
                                   x-ref="avatarInput"
                                   id="avatar"
                                   name="avatar"
                                   accept="image/jpeg,image/png,image/webp"
                                   @change="handleFiles($event.target.files)"
                                   class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                            <div class="space-y-1 pointer-events-none">
                                <p class="text-xs font-bold text-slate-700" x-text="fileName ? 'File dipilih: ' + fileName : 'Klik atau seret foto ke sini untuk potong 1:1 & pratinjau'"></p>
                                <p class="text-[11px] text-slate-400">Format JPG, JPEG, PNG, atau WEBP (Maks. 2 MB)</p>
                            </div>
                        </div>

                        <!-- Interactive 1:1 Cropper -->
                        <div x-show="imgEl" x-cloak class="p-4 rounded-xl bg-white border border-slate-200 flex flex-col sm:flex-row items-center gap-5">
                            <div class="shrink-0">
                                <canvas x-ref="cropCanvas"
                                        width="208"
                                        height="208"
                                        @mousedown="startPan($event.clientX, $event.clientY)"
                                        @touchstart.prevent="if ($event.touches.length) startPan($event.touches[0].clientX, $event.touches[0].clientY)"
                                        class="w-52 h-52 rounded-full border-2 border-brand-200 cursor-grab active:cursor-grabbing bg-slate-100 touch-none shadow-xs"></canvas>
                            </div>
                            <div class="flex-1 w-full space-y-3">
                                <div>
                                    <p class="text-xs font-bold text-slate-800">Sesuaikan Bingkai 1:1</p>
                                    <p class="text-[11px] text-slate-500">Geser gambar di kotak kiri untuk mengatur posisi dan gunakan slider untuk zoom.</p>
                                </div>
                                <div class="space-y-1">
                                    <div class="flex items-center justify-between text-[11px] font-semibold text-slate-600">
                                        <span>Zoom</span>
                                        <span x-text="Number(zoom).toFixed(2) + 'x'"></span>
                                    </div>
                                    <input type="range"
                                           min="1"
                                           max="3"
                                           step="0.05"
                                           x-model="zoom"
                                           @input="drawCropCanvas()"
                                           class="w-full accent-brand-600 cursor-pointer">
                                </div>
                                <button type="button"
                                        @click="resetCrop()"
                                        class="px-3 py-1.5 rounded-lg text-[11px] font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 transition">
                                    Reset Posisi & Zoom
                                </button>
                            </div>
                        </div>

                        @error('avatar')
                            <p class="text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror

                        <div class="flex flex-wrap items-center justify-end gap-2">
                            <button type="button"
                                    @click="resetPicker()"
                                    class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 bg-white hover:bg-slate-100 border border-slate-200 transition">
                                Batal
                            </button>
                            <button type="submit"
                                    :disabled="submitting"
                                    class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-brand-600 hover:bg-brand-700 disabled:opacity-60 shadow-xs transition">
                                <span x-text="submitting ? 'Menyimpan...' : 'Simpan Foto Profil'"></span>
                            </button>
                        </div>
                    </form>

                    <!-- Lightbox Modal for Detailed Image Preview -->
                    <div x-show="showLightbox"
                         x-cloak
                         x-transition.opacity
                         @click.self="showLightbox = false"
                         class="fixed inset-0 z-50 bg-slate-900/75 backdrop-blur-xs flex items-center justify-center p-4">
                        <div class="relative bg-white rounded-3xl shadow-2xl border border-slate-200 max-w-md w-full overflow-hidden"
                             @click.stop>
                            <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100">
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900">{{ $user->name }}</h3>
                                    <p class="text-[11px] text-slate-500">Pratinjau Foto Profil</p>
                                </div>
                                <button type="button"
                                        @click="showLightbox = false"
                                        class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center transition"
                                        aria-label="Tutup pratinjau">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                    </svg>
                                </button>
                            </div>

                            <div class="bg-slate-950 flex items-center justify-center p-6">
                                <img :src="previewUrl ? previewUrl : '{{ $avatarUrl }}'"
                                     alt="Detail Foto Profil {{ $user->name }}"
                                     class="w-64 h-64 sm:w-72 sm:h-72 rounded-full object-cover shadow-lg border-4 border-white/10">
                            </div>

                            <div class="flex items-center justify-between gap-2 px-5 py-3.5 bg-slate-50 border-t border-slate-100">
                                <button type="button"
                                        @click="showLightbox = false; open = true"
                                        class="px-4 py-2 rounded-xl text-xs font-bold text-brand-700 bg-brand-50 hover:bg-brand-100 border border-brand-100 transition">
                                    Ganti Foto
                                </button>
                                <button type="button"
                                        @click="showLightbox = false"
                                        class="px-4 py-2 rounded-xl text-xs font-bold text-slate-700 bg-white hover:bg-slate-100 border border-slate-200 transition">
                                    Tutup
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('account.profile.update') }}" class="space-y-5">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Nama Lengkap -->
                        <div class="p-3.5 rounded-2xl border border-slate-200 bg-slate-50/50 focus-within:border-brand-500 focus-within:bg-white transition">
                            <label for="name" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">
                                Nama lengkap *
                            </label>
                            <input type="text"
                                   id="name"
                                   name="name"
                                   value="{{ old('name', $user->name) }}"
                                   required
                                   class="w-full bg-transparent text-sm font-semibold text-slate-800 focus:outline-none">
                        </div>

                        <!-- Email -->
                        <div class="p-3.5 rounded-2xl border border-slate-200 bg-slate-50/50 focus-within:border-brand-500 focus-within:bg-white transition">
                            <label for="email" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">
                                Email *
                            </label>
                            <input type="email"
                                   id="email"
                                   name="email"
                                   value="{{ old('email', $user->email) }}"
                                   required
                                   class="w-full bg-transparent text-sm font-semibold text-slate-800 focus:outline-none">
                        </div>

                        <!-- WhatsApp aktif -->
                        <div class="p-3.5 rounded-2xl border border-slate-200 bg-slate-50/50 focus-within:border-brand-500 focus-within:bg-white transition">
                            <label for="phone" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">
                                WhatsApp aktif *
                            </label>
                            <input type="text"
                                   id="phone"
                                   name="phone"
                                   value="{{ old('phone', $user->phone) }}"
                                   placeholder="0812-xxxx-xxxx"
                                   required
                                   class="w-full bg-transparent text-sm font-semibold text-slate-800 focus:outline-none">
                            <span class="block text-[11px] text-slate-400 mt-1">
                                Dipakai untuk koordinasi pengambilan dan pengembalian.
                            </span>
                        </div>

                        <!-- Domisili / Alamat -->
                        <div class="p-3.5 rounded-2xl border border-slate-200 bg-slate-50/50 focus-within:border-brand-500 focus-within:bg-white transition">
                            <label for="address" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">
                                Domisili *
                            </label>
                            <input type="text"
                                   id="address"
                                   name="address"
                                   value="{{ old('address', $user->address ?? 'Gunung Putri, Bogor') }}"
                                   placeholder="Kota domisili saat ini"
                                   required
                                   class="w-full bg-transparent text-sm font-semibold text-slate-800 focus:outline-none">
                            <span class="block text-[11px] text-slate-400 mt-1">
                                Kota tempat tinggal saat ini.
                            </span>
                        </div>
                    </div>

                    <!-- Blue Info Box -->
                    <div class="p-4 rounded-2xl bg-blue-50/70 border border-blue-100 text-xs text-brand-800 leading-relaxed">
                        Data kontak dan domisili Anda digunakan admin store untuk memverifikasi kesiapan unit sewa dan koordinasi serah terima di store Gunung Putri, Bogor.
                    </div>

                    <button type="submit"
                            class="px-6 py-3.5 rounded-xl font-bold text-xs sm:text-sm text-white bg-brand-600 hover:bg-brand-700 shadow-md shadow-brand-500/20 transition">
                        Simpan Perubahan
                    </button>
                </form>
            </div>

            <!-- Card: Ubah password -->
            <div class="bg-white p-6 sm:p-8 rounded-3xl border border-slate-200 shadow-sm space-y-6">
                <h2 class="text-xl font-bold text-slate-900 font-display">
                    Ubah password
                </h2>

                <form method="POST" action="{{ route('account.security.update') }}" class="space-y-5">
                    @csrf
                    <input type="hidden" name="name" value="{{ $user->name }}">
                    <input type="hidden" name="email" value="{{ $user->email }}">

                    <!-- Password Saat Ini -->
                    <div class="p-3.5 rounded-2xl border border-slate-200 bg-slate-50/50 focus-within:border-brand-500 focus-within:bg-white transition">
                        <label for="current_password" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">
                            Password saat ini
                        </label>
                        <input type="password"
                               id="current_password"
                               name="current_password"
                               placeholder="Masukkan password akun Anda saat ini"
                               required
                               class="w-full bg-transparent text-sm font-semibold text-slate-800 focus:outline-none">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Password Baru -->
                        <div class="p-3.5 rounded-2xl border border-slate-200 bg-slate-50/50 focus-within:border-brand-500 focus-within:bg-white transition">
                            <label for="new_password" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">
                                Password baru
                            </label>
                            <input type="password"
                                   id="new_password"
                                   name="new_password"
                                   placeholder="Minimal 8 karakter"
                                   required
                                   class="w-full bg-transparent text-sm font-semibold text-slate-800 focus:outline-none">
                            <span class="block text-[11px] text-slate-400 mt-1">
                                Minimal 8 karakter kombinasi.
                            </span>
                        </div>

                        <!-- Konfirmasi Password Baru -->
                        <div class="p-3.5 rounded-2xl border border-slate-200 bg-slate-50/50 focus-within:border-brand-500 focus-within:bg-white transition">
                            <label for="new_password_confirmation" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">
                                Konfirmasi password baru
                            </label>
                            <input type="password"
                                   id="new_password_confirmation"
                                   name="new_password_confirmation"
                                   placeholder="Ulangi password baru"
                                   required
                                   class="w-full bg-transparent text-sm font-semibold text-slate-800 focus:outline-none">
                        </div>
                    </div>

                    <p class="text-xs text-slate-400">
                        Gunakan kombinasi karakter yang tidak mudah ditebak dan jangan bagikan password kepada siapa pun.
                    </p>

                    <button type="submit"
                            class="px-6 py-3.5 rounded-xl font-bold text-xs sm:text-sm text-white bg-brand-600 hover:bg-brand-700 shadow-md shadow-brand-500/20 transition">
                        Perbarui Password
                    </button>
                </form>
            </div>

        </div>

    </div>

</div>
@endsection
