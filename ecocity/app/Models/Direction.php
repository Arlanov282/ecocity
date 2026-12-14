<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Direction extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'slug', 'description', 'icon', 'placeholder', 'sort'];

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function placeholderUrl(): string
    {
        return asset('images/placeholders/'.$this->placeholder);
    }

    public function iconUrl(): string
    {
        return asset('images/icons/'.$this->icon.'.svg');
    }
}
