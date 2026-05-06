<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

abstract class BaseModel extends Model
{
    public function scopeWhereLike(Builder $query, string $column, string $value): Builder
    {
        return $query->where($column, 'like', '%'.$value.'%');
    }

    public function scopeRecent(Builder $query, int $days = 30): Builder
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    public function scopeOrderByLatest(Builder $query, string $column = 'created_at'): Builder
    {
        return $query->orderByDesc($column);
    }
}
