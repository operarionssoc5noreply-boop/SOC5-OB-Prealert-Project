<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Hub extends Model
{
    use HasFactory;

    protected $fillable = [
        'hub_id','hub_name','region','dock_number','contact_person_name','contact_person_email','seatalk_group_id','active',
    ];
}
