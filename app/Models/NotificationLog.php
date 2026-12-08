<?php

namespace App\Models;

use App\Support\UnitContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationLog extends Model
{
    public const CHANNEL_WHATSAPP = 'whatsapp';
    public const CHANNEL_EMAIL = 'email';

    public const STATUS_QUEUED = 'queued';
    public const STATUS_SENT = 'sent';
    public const STATUS_FAILED = 'failed';
    public const STATUS_SKIPPED = 'skipped';

    public const EVENT_PAYMENT_APPROVED = 'payment_approved';
    public const EVENT_PAYMENT_REJECTED = 'payment_rejected';
    public const EVENT_PAYMENT_CASH = 'payment_cash';
    public const EVENT_INVOICE_REMINDER = 'invoice_reminder';
    public const EVENT_PPDB_ACCEPTED = 'ppdb_accepted';
    public const EVENT_TEST = 'test_message';

    protected $guarded = ['id'];

    protected $casts = [
        'sent_at' => 'datetime',
        'unit_id' => 'integer',
        'related_id' => 'integer',
    ];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function scopeForCurrentUser(Builder $query): Builder
    {
        $unitId = UnitContext::activeUnitId();

        if ($unitId !== null) {
            return $query->where('unit_id', $unitId);
        }

        return $query;
    }

    public static function eventLabels(): array
    {
        return [
            self::EVENT_PAYMENT_APPROVED => 'Pembayaran Disetujui',
            self::EVENT_PAYMENT_REJECTED => 'Pembayaran Ditolak',
            self::EVENT_PAYMENT_CASH => 'Kuitansi Pembayaran Tunai',
            self::EVENT_INVOICE_REMINDER => 'Pengingat Tagihan SPP',
            self::EVENT_PPDB_ACCEPTED => 'Kelulusan PPDB',
            self::EVENT_TEST => 'Pesan Uji Coba',
        ];
    }

    public function getEventLabelAttribute(): string
    {
        return self::eventLabels()[$this->event] ?? $this->event;
    }
}
