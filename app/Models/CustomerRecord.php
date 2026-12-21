<?php

namespace App\Models;

use App\Support\PhoneNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** عميل/زيارة في سجل العملاء (بيانات داخلية — مش بتظهر على الموقع). */
class CustomerRecord extends Model
{
    protected $fillable = [
        'name', 'phone', 'area', 'address', 'service', 'visit_date',
        'devices_count', 'amount', 'notes', 'created_by',
    ];

    protected $casts = [
        'visit_date'    => 'date',
        'devices_count' => 'integer',
        'amount'        => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::saving(function (CustomerRecord $r) {
            $r->phone = PhoneNumber::normalize($r->phone) ?? $r->phone;
            if (! $r->created_by && auth()->id()) {
                $r->created_by = auth()->id();
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** اللي المستخدم يقدر يشوفه: الأدمن كله، ومسجّل العملاء اللي سجّله بنفسه بس. */
    public function scopeVisibleTo(Builder $q, ?User $user): Builder
    {
        if ($user?->isAdmin()) {
            return $q;
        }

        return $q->where('created_by', $user?->id ?? 0);
    }
}
