<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Equipment extends Model
{
    use HasFactory;

    protected $table = 'equipment';

    protected $fillable = ['name', 'code', 'category', 'condition', 'quantity'];

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }
}
