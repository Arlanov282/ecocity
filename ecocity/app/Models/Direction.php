<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Direction extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'placeholder', 'sort'];

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function placeholderUrl(): string
    {
        return asset('images/'.$this->placeholder);
    }
}
