<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class loan extends Model
{
    protected $fillable = [

        'user_id',

        'item_id',

        'loan_date',

        'return_date',

        'status',

    ];

    public function user(){
        return $this->belongsTo(user::class);
    }

     public function item(){
        return $this->belongsTo(Item::class);
    }

}
