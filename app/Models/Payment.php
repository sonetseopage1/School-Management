<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use BelongsToBranch;

    protected string $branchFrom = 'fee';

    protected $guarded = [];

    protected $casts = ['paid_on' => 'date'];

    public function fee()
    {
        return $this->belongsTo(Fee::class);
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
