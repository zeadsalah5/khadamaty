<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    public const KIND_HOME = 'home';

    public const KIND_CORPORATE = 'corporate';

    protected $fillable = [
        'kind',
        'name',
        'company',
        'contact_role',
        'phone',
        'area',
        'service',
        'brand',
        'appliance',
        'devices_count',
        'preferred_time',
        'notes',
        'source_url',
        'status',
        'admin_notes',
        'ip',
        'estimate',
    ];

    protected $casts = [
        'estimate' => 'array',
    ];

    public function isCorporate(): bool
    {
        return $this->kind === self::KIND_CORPORATE;
    }
}
