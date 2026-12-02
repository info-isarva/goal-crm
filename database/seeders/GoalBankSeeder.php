<?php

namespace Database\Seeders;

use App\Models\GoalBank;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class GoalBankSeeder extends Seeder
{
    public function run(): void
    {
        // name, code, branch (autofilled on Mail to Bank report)
        $defaults = [
            ['HDFC Bank', 'HDFC', 'HSR Layout'],
            ['ICICI Bank', 'ICICI', 'Indiranagar'],
            ['State Bank of India', 'SBI', 'Halasuru'],
            ['Axis Bank', 'AXIS', 'Koramangala'],
            ['Kotak Mahindra Bank', 'KOTAK', 'MG Road'],
            ['Bank of Baroda', 'BOB', 'Jayanagar'],
            ['Punjab National Bank', 'PNB', 'Whitefield'],
            ['Canara Bank', 'CANARA', 'Malleshwaram'],
            ['Union Bank of India', 'UNION', 'BTM Layout'],
            ['Yes Bank', 'YES', 'Electronic City'],
            ['IDFC First Bank', 'IDFC', 'Sarjapur Road'],
            ['IndusInd Bank', 'INDUS', 'Marathahalli'],
        ];

        foreach ($defaults as $i => [$name, $code, $branch]) {
            $existing = GoalBank::withTrashed()
                ->where(function ($q) use ($name, $code) {
                    $q->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                        ->orWhereRaw('UPPER(code) = ?', [Str::upper($code)]);
                })
                ->first();

            $payload = [
                'name' => $name,
                'code' => Str::upper($code),
                'branch' => $branch,
                'slug' => Str::slug($name),
                'sort_order' => ($i + 1) * 10,
                'is_active' => true,
            ];

            if ($existing) {
                if ($existing->trashed()) {
                    $existing->restore();
                }
                $existing->fill($payload)->save();
                continue;
            }

            GoalBank::create($payload);
        }
    }
}
