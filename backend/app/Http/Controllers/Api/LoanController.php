<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLoanRequest;
use App\Http\Resources\LoanResource;
use App\Models\Equipment;
use App\Models\Loan;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class LoanController extends Controller
{
    private const MAX_ACTIVE_LOANS_PER_NIM = 3;

    public function index()
    {
        return LoanResource::collection(
            Loan::with(['equipment', 'recorder'])->latest('borrowed_at')->latest('id')->get()
        );
    }

    public function store(StoreLoanRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Kunci per NIM: batas 3 dihitung dari baris lain, jadi dua permintaan untuk NIM
        // yang sama harus bergiliran. Huruf disamakan karena MySQL tidak membedakannya.
        $nimLock = Cache::lock('loan-nim:'.sha1(mb_strtolower($data['borrower_nim'])), 10);

        try {
            // Transaksi dimulai setelah kunci didapat dan sudah commit sebelum kunci dilepas.
            $loan = $nimLock->block(3, fn () => DB::transaction(function () use ($data, $request) {
                // Baris alat dikunci supaya dua permintaan tidak memakai stok yang sama.
                $equipment = Equipment::lockForUpdate()->findOrFail($data['equipment_id']);

                $this->ensureBorrowable($equipment, $data);

                return Loan::create([...$data, 'user_id' => $request->user()->id, 'borrowed_at' => now()]);
            }));
        } catch (LockTimeoutException) {
            return response()->json(['message' => 'Pinjaman lain untuk NIM ini sedang diproses. Coba lagi.'], 409);
        }

        // NIM dan nama peminjam sengaja tidak ditulis ke log.
        Log::info('Mencatat pinjaman alat', [
            'event' => 'loan.created',
            'user_id' => $request->user()->id,
            'action' => 'mencatat pinjaman alat',
            'loan_id' => $loan->id,
            'equipment_id' => $loan->equipment_id,
        ]);

        return (new LoanResource($loan))->response()->setStatusCode(201);
    }

    public function markReturned(Request $request, Loan $loan): LoanResource|JsonResponse
    {
        // Satu UPDATE bersyarat: dari dua permintaan bersamaan hanya satu yang berhasil.
        $updated = Loan::active()->whereKey($loan->id)->update(['returned_at' => now()]);

        if ($updated === 0) {
            return response()->json(['message' => 'Pinjaman ini sudah dikembalikan.'], 409);
        }

        Log::info('Menerima pengembalian alat', [
            'event' => 'loan.returned',
            'user_id' => $request->user()->id,
            'action' => 'menerima pengembalian alat',
            'loan_id' => $loan->id,
            'equipment_id' => $loan->equipment_id,
        ]);

        return new LoanResource($loan->refresh());
    }

    private function ensureBorrowable(Equipment $equipment, array $data): void
    {
        // Yang dihitung baris pinjaman aktif, bukan jumlah unitnya.
        $activeLoans = Loan::active()->where('borrower_nim', $data['borrower_nim'])->count();

        if ($activeLoans >= self::MAX_ACTIVE_LOANS_PER_NIM) {
            $this->reject('borrower_nim', 'NIM ini sudah memiliki '.self::MAX_ACTIVE_LOANS_PER_NIM.' pinjaman aktif.');
        }

        if ($equipment->condition === 'rusak berat') {
            $this->reject('equipment_id', 'Alat rusak berat tidak bisa dipinjam.');
        }

        $alreadyBorrowing = $equipment->loans()->active()
            ->where('borrower_nim', $data['borrower_nim'])
            ->exists();

        if ($alreadyBorrowing) {
            $this->reject('equipment_id', 'NIM ini masih meminjam alat tersebut.');
        }

        $available = $equipment->quantity - (int) $equipment->loans()->active()->sum('quantity');

        if ($data['quantity'] > $available) {
            $this->reject('quantity', 'Jumlah melebihi stok tersedia ('.max($available, 0).' unit).');
        }
    }

    private function reject(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
