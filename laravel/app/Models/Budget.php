<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Budget extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'category_id',
        'period_month',
        'amount_limit',
    ];

    protected function casts(): array
    {
        return [
            'amount_limit' => 'decimal:2',
            'period_month' => 'date:Y-m-d',
        ];
    }

    protected static function booted(): void
    {
        // Always normalize period_month to the 1st of the month before saving
        static::saving(function (Budget $budget) {
            if ($budget->period_month) {
                $budget->period_month = Carbon::parse($budget->period_month)->startOfMonth();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class)->withTrashed();
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopeForMonth(Builder $query, string $month): Builder
    {
        $firstDay = Carbon::parse($month)->startOfMonth()->toDateString();

        return $query->whereDate('period_month', $firstDay);
    }
}
