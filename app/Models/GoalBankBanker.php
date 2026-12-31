<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Banker contacts remembered per master bank (filled from Recommendation).
 */
class GoalBankBanker extends Model
{
    protected $table = 'goal_bank_bankers';

    protected $fillable = [
        'goal_bank_id',
        'name',
        'contact',
        'email',
        'created_by',
        'last_used_at',
    ];

    protected $casts = [
        'last_used_at' => 'datetime',
    ];

    public function bank()
    {
        return $this->belongsTo(GoalBank::class, 'goal_bank_id');
    }

    /**
     * Resolve the master bank referenced by a bm_reco payload.
     */
    public static function bankFromReco(array $br): ?GoalBank
    {
        $bankId = trim((string) ($br['bank_id'] ?? ''));
        if ($bankId !== '' && ctype_digit($bankId)) {
            $bank = GoalBank::query()->find((int) $bankId);
            if ($bank) {
                return $bank;
            }
        }

        return GoalBank::resolveForLender($br['bank_code'] ?? null, $br['suggested_bank'] ?? null);
    }

    /**
     * Save (or update) the banker entered on a recommendation under its bank.
     * Matches an existing banker by contact number, else by name.
     */
    public static function rememberFromReco(array $br, ?int $userId = null): ?self
    {
        $name = trim((string) ($br['banker_name'] ?? ''));
        if ($name === '') {
            return null;
        }

        $bank = static::bankFromReco($br);
        if (! $bank) {
            return null;
        }

        $contact = preg_replace('/\D+/', '', (string) ($br['banker_contact'] ?? '')) ?? '';
        $email = Str::lower(trim((string) ($br['banker_mail'] ?? '')));

        $query = static::query()->where('goal_bank_id', $bank->id);
        $banker = null;
        if ($contact !== '') {
            $banker = (clone $query)->where('contact', $contact)->first();
        }
        if (! $banker) {
            $banker = (clone $query)
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                ->where(function ($q) use ($contact) {
                    $q->whereNull('contact')->orWhere('contact', '');
                    if ($contact !== '') {
                        $q->orWhere('contact', $contact);
                    }
                })
                ->first();
        }

        $banker ??= new static(['goal_bank_id' => $bank->id, 'created_by' => $userId]);
        $banker->name = $name;
        if ($contact !== '') {
            $banker->contact = $contact;
        }
        if ($email !== '') {
            $banker->email = $email;
        }
        $banker->last_used_at = now();
        $banker->save();

        return $banker;
    }
}
