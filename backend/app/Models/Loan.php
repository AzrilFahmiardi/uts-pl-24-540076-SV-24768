<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Loan extends Model
{
    use HasFactory;

    protected $fillable = [
        'equipment_id', 'user_id', 'borrower_nim', 'borrower_name', 'quantity', 'borrowed_at', 'returned_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'borrowed_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    /** Pinjaman yang belum dikembalikan. */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('returned_at');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
