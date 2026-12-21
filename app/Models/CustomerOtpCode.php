<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerOtpCode extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'phone',
        'code_hash',
        'expires_at',
        'consumed_at',
        'attempts',
        'ip_address',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }
}
