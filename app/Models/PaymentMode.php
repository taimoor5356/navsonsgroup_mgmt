<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentMode extends Model
{
    use HasFactory;

    /**
     * Every payment type other than cash is an online payment. Cash is id 1
     * (the dashboard's cash total relies on that id), whatever it is named.
     */
    public const CASH = 'cash';
    public const CASH_ID = 1;

    protected $guarded = ['id'];

    public function isOnline(): bool
    {
        return (int) $this->id !== self::CASH_ID && $this->name !== self::CASH;
    }

    public static function isOnlineId($id): bool
    {
        $mode = $id ? static::find($id) : null;
        return $mode ? $mode->isOnline() : false;
    }
}
