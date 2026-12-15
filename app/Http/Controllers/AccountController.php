<?php

namespace App\Http\Controllers;

use App\Models\Wishlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    /**
     * Display User Account & Profile Dashboard.
     */
    public function index(): View
    {
        $user = Auth::user();
        $recentRentals = $user->rentals()
            ->with(['items.product'])
            ->latest()
            ->take(5)
            ->get();
        $wishlistsCount = $user->wishlists()->count();

        return view('account.index', compact('user', 'recentRentals', 'wishlistsCount'));
    }

    /**
     * Update user profile (name, email, phone, address, ID card number).
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['required', 'string', 'max:500'],
            'id_card_number' => ['nullable', 'string', 'max:50'],
        ], [
            'phone.required' => 'Nomor WhatsApp / telepon wajib diisi.',
            'address.required' => 'Domisili / alamat lengkap wajib diisi.',
            'email.unique' => 'Alamat email sudah digunakan akun lain.',
        ]);

        if (! empty($validated['name'])) {
            $user->name = $validated['name'];
        }
        if (! empty($validated['email'])) {
            $user->email = $validated['email'];
        }
        $user->phone = $validated['phone'];
        $user->address = $validated['address'];
        if (isset($validated['id_card_number'])) {
            $user->id_card_number = $validated['id_card_number'];
        }
        $user->save();

        return back()->with('success', 'Data profil Anda berhasil diperbarui.');
    }

    /**
     * Upload or replace the authenticated user's profile photo.
     */
    public function updateAvatar(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
        ], [
            'avatar.required' => 'Silakan pilih foto profil terlebih dahulu.',
            'avatar.image' => 'Berkas harus berupa gambar yang valid.',
            'avatar.mimes' => 'Format foto profil harus JPG, JPEG, PNG, atau WEBP.',
            'avatar.max' => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        $user = Auth::user();
        $oldAvatar = $user->avatar;

        $path = $request->file('avatar')->store('avatars', 'public');
        $user->avatar = $path;
        $user->save();

        if (! empty($oldAvatar) && ! str_starts_with($oldAvatar, 'http') && Storage::disk('public')->exists($oldAvatar)) {
            Storage::disk('public')->delete($oldAvatar);
        }

        return back()->with('success', 'Foto profil Anda berhasil diperbarui.');
    }

    /**
     * Remove the authenticated user's profile photo and revert to initials.
     */
    public function deleteAvatar(): RedirectResponse
    {
        $user = Auth::user();

        if (! empty($user->avatar) && ! str_starts_with($user->avatar, 'http') && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->avatar = null;
        $user->save();

        return back()->with('success', 'Foto profil dihapus. Tampilan kembali menggunakan inisial.');
    }

    /**
     * Update user account credentials (name, email, password).
     */
    public function updateAccount(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'current_password' => ['nullable', 'required_with:new_password', 'current_password'],
            'new_password' => ['nullable', 'confirmed', Password::defaults()],
        ], [
            'name.required' => 'Nama pengguna wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];

        if (! empty($validated['new_password'])) {
            $user->password = Hash::make($validated['new_password']);
        }

        $user->save();

        return back()->with('success', 'Data akun dan kata sandi berhasil diperbarui.');
    }

    /**
     * Display user's wishlist page.
     */
    public function wishlist(): View
    {
        $user = Auth::user();
        $wishlistItems = $user->wishlists()
            ->with(['product.category'])
            ->latest()
            ->get();

        return view('account.wishlist', compact('wishlistItems'));
    }

    /**
     * Toggle item in wishlist (add or remove).
     */
    public function toggleWishlist(Request $request, int $productId): RedirectResponse|JsonResponse
    {
        if (! Auth::check()) {
            if ($request->wantsJson()) {
                return response()->json(['status' => 'unauthenticated'], 401);
            }

            return redirect()->route('login')->with('error', 'Silakan login untuk menyimpan ke wishlist.');
        }

        $user = Auth::user();

        if ($user->isAdmin()) {
            $message = 'Akun administrator hanya digunakan untuk pengelolaan operasional toko, bukan untuk wishlist penyewaan.';
            if ($request->wantsJson()) {
                return response()->json(['status' => 'forbidden', 'message' => $message], 403);
            }

            return back()->with('error', $message);
        }

        $existing = Wishlist::where('user_id', $user->id)->where('product_id', $productId)->first();

        if ($existing) {
            $existing->delete();
            $action = 'removed';
            $message = 'Produk dihapus dari wishlist.';
        } else {
            Wishlist::create([
                'user_id' => $user->id,
                'product_id' => $productId,
            ]);
            $action = 'added';
            $message = 'Produk berhasil ditambahkan ke wishlist!';
        }

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'action' => $action,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Display all rental history orders for user.
     */
    public function rentals(): View
    {
        $user = Auth::user();
        $rentals = $user->rentals()
            ->with(['items.product.category', 'fines'])
            ->latest()
            ->paginate(10);

        return view('account.rentals', compact('rentals'));
    }
}
