<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trip extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['berangkat_at' => 'datetime', 'hitung_dari' => 'datetime', 'is_next' => 'boolean'];
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(ChecklistItem::class)->orderBy('urutan');
    }

    public static function next(): ?self
    {
        return static::query()->where('is_next', true)->latest('berangkat_at')->first();
    }
}
