<?php

namespace App\Http\Controllers;

use App\Models\AdminFileAuditLog;
use App\Models\Fine;
use App\Models\Product;
use App\Models\Rental;
use App\Models\RentalVerification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AdminFileController extends Controller
{
    /**
     * Hapus foto produk (menjaga data produk, harga, dan stok tetap utuh).
     */
    public function deleteProductImage(Request $request, int $id): RedirectResponse
    {
        $product = Product::findOrFail($id);

        if (empty($product->image)) {
            return back()->with('error', 'Barang ini tidak memiliki berkas foto.');
        }

        $imagePath = $product->image;
        $reason = $request->input('reason', 'Penghapusan foto barang oleh admin');

        // Catat audit log
        AdminFileAuditLog::logDeletion(
            adminId: Auth::id(),
            fileType: 'product_image',
            filePath: $imagePath,
            relatedModelType: Product::class,
            relatedModelId: $product->id,
            referenceCode: 'Barang: '.$product->name,
            reason: $reason,
            fileName: basename($imagePath)
        );

        // Hapus file dari storage public jika tidak digunakan oleh produk lain
        $isReferencedElsewhere = Product::where('id', '!=', $product->id)->where('image', $imagePath)->exists();
        if (! $isReferencedElsewhere && Storage::disk('public')->exists($imagePath)) {
            Storage::disk('public')->delete($imagePath);
        }

        // Set kolom image menjadi null tanpa menghapus data produk
        $product->update(['image' => null]);

        return back()->with('success', "Foto untuk barang '{$product->name}' berhasil dihapus. Data barang, harga, dan stok tetap utuh.");
    }

    /**
     * Hapus foto kerusakan / lampiran denda (menjaga data denda tetap utuh).
     */
    public function deleteFinePhoto(Request $request, int $id): RedirectResponse
    {
        $fine = Fine::with('rental')->findOrFail($id);

        if (empty($fine->photo)) {
            return back()->with('error', 'Catatan denda ini tidak memiliki foto lampiran.');
        }

        $photoPath = $fine->photo;
        $reason = $request->input('reason', 'Penghapusan lampiran foto denda oleh admin');

        // Catat audit log
        AdminFileAuditLog::logDeletion(
            adminId: Auth::id(),
            fileType: 'fine_photo',
            filePath: $photoPath,
            relatedModelType: Fine::class,
            relatedModelId: $fine->id,
            referenceCode: 'Denda #'.$fine->id.' (Rental: '.($fine->rental->rental_code ?? '-').')',
            reason: $reason,
            fileName: basename($photoPath)
        );

        $isReferencedElsewhere = Fine::where('id', '!=', $fine->id)->where('photo', $photoPath)->exists();
        if (! $isReferencedElsewhere && Storage::disk('public')->exists($photoPath)) {
            Storage::disk('public')->delete($photoPath);
        }

        $fine->update(['photo' => null]);

        return back()->with('success', 'Foto lampiran denda berhasil dihapus. Riwayat denda dan nominal tetap tersimpan.');
    }

    /**
     * Hapus foto kondisi pengembalian barang.
     */
    public function deleteReturnPhoto(Request $request, int $id): RedirectResponse
    {
        $rental = Rental::findOrFail($id);

        if (empty($rental->return_photo)) {
            return back()->with('error', 'Pesanan ini tidak memiliki foto pengembalian.');
        }

        $photoPath = $rental->return_photo;
        $reason = $request->input('reason', 'Penghapusan foto kondisi pengembalian oleh admin');

        // Catat audit log
        AdminFileAuditLog::logDeletion(
            adminId: Auth::id(),
            fileType: 'return_photo',
            filePath: $photoPath,
            relatedModelType: Rental::class,
            relatedModelId: $rental->id,
            referenceCode: 'Pengembalian '.$rental->rental_code,
            reason: $reason,
            fileName: basename($photoPath)
        );

        $isReferencedElsewhere = Rental::where('id', '!=', $rental->id)->where('return_photo', $photoPath)->exists();
        if (! $isReferencedElsewhere && Storage::disk('public')->exists($photoPath)) {
            Storage::disk('public')->delete($photoPath);
        }

        $rental->update(['return_photo' => null]);

        return back()->with('success', 'Foto kondisi pengembalian berhasil dihapus tanpa mengubah data transaksi.');
    }

    /**
     * Hapus dokumen KTP/identitas penyewa dengan perlindungan ketat dan alasan wajib.
     */
    public function deleteVerificationDocument(Request $request, int $rentalId, string $type): RedirectResponse
    {
        $rental = Rental::with('verification')->findOrFail($rentalId);
        $verification = $rental->verification;

        if (! $verification) {
            return back()->with('error', 'Pesanan ini tidak memiliki data verifikasi dokumen.');
        }

        $filePath = match ($type) {
            'id_card' => $verification->id_card_file,
            default => null,
        };

        if (empty($filePath)) {
            return back()->with('error', 'Dokumen identitas tidak ditemukan atau sudah dihapus sebelumnya.');
        }

        // PERLINDUNGAN KETAT: Dokumen yang masih aktif digunakan dilarang dihapus sembarangan
        $activeRentalStatuses = ['pending', 'waiting_verification', 'active', 'in_use'];
        $isPendingVerification = in_array($verification->verification_status, ['menunggu', 'waiting_verification']);

        if (in_array($rental->status, $activeRentalStatuses) || $isPendingVerification) {
            return back()->with('error', 'Dokumen KTP ini terlindungi dan tidak dapat dihapus karena transaksi penyewaan atau proses verifikasi masih berlangsung aktif.');
        }

        // Validasi alasan penghapusan (wajib diisi oleh admin)
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => 'Wajib mengisi alasan penghapusan dokumen identitas pelanggan.',
            'reason.min' => 'Alasan penghapusan dokumen minimal 5 karakter.',
        ]);

        // Catat ke Audit Log
        AdminFileAuditLog::logDeletion(
            adminId: Auth::id(),
            fileType: 'id_card_file',
            filePath: $filePath,
            relatedModelType: RentalVerification::class,
            relatedModelId: $verification->id,
            referenceCode: 'KTP Penyewa: '.$rental->rental_code.' ('.$verification->full_name.')',
            reason: $validated['reason'],
            fileName: basename($filePath)
        );

        // Hapus berkas fisik jika ada di local disk atau public disk dan tidak dirujuk data lain
        $isReferencedElsewhere = RentalVerification::where('id', '!=', $verification->id)->where('id_card_file', $filePath)->exists();
        if (! $isReferencedElsewhere) {
            if (Storage::disk('local')->exists($filePath)) {
                Storage::disk('local')->delete($filePath);
            } elseif (Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->delete($filePath);
            }
        }

        // Hapus referensi file pada database tanpa menghapus data verifikasi
        $verification->update([
            'id_card_file' => null,
        ]);

        return back()->with('success', 'Berkas dokumen identitas KTP berhasil dihapus dan tindakan telah dicatat dalam audit log.');
    }

    /**
     * Ganti berkas dokumen KTP penyewa jika alur bisnis mengizinkan koreksi.
     */
    public function replaceVerificationDocument(Request $request, int $rentalId, string $type): RedirectResponse
    {
        $rental = Rental::with('verification')->findOrFail($rentalId);
        $verification = $rental->verification;

        if (! $verification) {
            return back()->with('error', 'Data verifikasi pesanan tidak ditemukan.');
        }

        $request->validate([
            'document' => ['required', 'file', 'mimes:jpeg,png,jpg,pdf', 'max:4096'],
        ], [
            'document.required' => 'Pilih berkas dokumen pengganti.',
            'document.mimes' => 'Format berkas harus JPEG, PNG, JPG, atau PDF.',
            'document.max' => 'Ukuran berkas maksimal 4 MB.',
        ]);

        $oldPath = $verification->id_card_file;
        if (! empty($oldPath)) {
            $isReferencedElsewhere = RentalVerification::where('id', '!=', $verification->id)->where('id_card_file', $oldPath)->exists();
            if (! $isReferencedElsewhere) {
                if (Storage::disk('local')->exists($oldPath)) {
                    Storage::disk('local')->delete($oldPath);
                } elseif (Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->delete($oldPath);
                }
            }
        }

        $newPath = $request->file('document')->store('verifications/id_cards', 'local');
        $verification->update([
            'id_card_file' => $newPath,
        ]);

        return back()->with('success', 'Dokumen identitas berhasil diperbarui.');
    }
}
