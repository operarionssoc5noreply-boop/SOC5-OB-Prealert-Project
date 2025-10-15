<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class OutboundMap extends Model
{
    use HasFactory;

    protected $fillable = [
        'cluster','hub_name','region','dock_number',
    ];
}
