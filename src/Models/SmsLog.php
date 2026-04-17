<?php

namespace Shekili\MsmSms\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Shekili\MsmSms\MsmSms;

/**
 * @property int         $id
 * @property string      $recipient
 * @property string|null $sender_name
 * @property string      $message
 * @property string      $driver
 * @property string|null $message_id
 * @property int|null    $charge
 * @property float|null  $balance
 * @property int         $status
 * @property int|null    $error_code
 * @property string|null $error_text
 * @property string|null $model_type
 * @property int|null    $model_id
 */
class SmsLog extends Model
{
    protected $table = 'msm_sms_logs';

    protected $fillable = [
        'recipient',
        'sender_name',
        'message',
        'driver',
        'message_id',
        'charge',
        'balance',
        'status',
        'error_code',
        'error_text',
        'model_type',
        'model_id',
    ];

    protected $casts = [
        'charge'     => 'integer',
        'balance'    => 'float',
        'status'     => 'integer',
        'error_code' => 'integer',
    ];

    // -----------------------------------------------------------------------
    // İlişkiler
    // -----------------------------------------------------------------------

    /** Polimorfik: hansı modelə bağlıdır (User, Order, vs.) */
    public function loggable(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'model_type', 'model_id');
    }

    // -----------------------------------------------------------------------
    // Scopes
    // -----------------------------------------------------------------------

    public function scopeDelivered($query)
    {
        return $query->where('status', 2);
    }

    public function scopeFailed($query)
    {
        return $query->whereIn('status', [3, 5, 8, 9])
                     ->orWhereNotNull('error_code');
    }

    public function scopePending($query)
    {
        return $query->where('status', 0);
    }

    public function scopeForRecipient($query, string $number)
    {
        return $query->where('recipient', $number);
    }

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    public function isSuccess(): bool
    {
        return is_null($this->error_code);
    }

    public function statusLabel(): string
    {
        return MsmSms::statusLabel($this->status);
    }
}
