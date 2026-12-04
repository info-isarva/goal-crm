<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoalAccountsPayinReceipt extends Model
{
    protected $table = 'goal_accounts_payin_receipts';

    protected $fillable = [
        'goal_accounts_item_id', 'amount', 'received_on', 'reference',
        'payment_mode', 'document_path', 'remarks', 'recorded_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'received_on' => 'date',
    ];

    public function accountsItem()
    {
        return $this->belongsTo(GoalAccountsItem::class, 'goal_accounts_item_id');
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
