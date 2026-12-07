<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VolunteerApplicationSlot extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = null;

    protected $fillable = ['volunteer_application_id', 'slot'];
}
