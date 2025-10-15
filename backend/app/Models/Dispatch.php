<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Dispatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'dispatch_id',
        'created_by_ops_id','created_by_name','encoded_at',
        'batch_label','batch_sequence',
        'region','cluster_name','station_name','count_of_to','total_oid_loaded','dock_number','dock_confirmed',
        'actual_docked_time','actual_depart_time','processor_name','lh_trip','plate_number','fleet_size',
        'assigned_ops_id','assigned_ops_name',
        'verified_flag','verified_by','verified_at','status',
        'seatalk_message_id','csv_file_link','notes',
    ];

    protected $casts = [
        'dock_confirmed' => 'boolean',
        'verified_flag' => 'boolean',
        'encoded_at' => 'datetime',
        'actual_docked_time' => 'datetime',
        'actual_depart_time' => 'datetime',
        'verified_at' => 'datetime',
    ];
}
