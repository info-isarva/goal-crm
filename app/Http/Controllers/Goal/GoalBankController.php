<?php

namespace App\Http\Controllers\Goal;

use App\Http\Controllers\Controller;
use App\Models\GoalBank;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class GoalBankController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeMasters();

        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'active' => 'nullable|in:1,0',
        ]);

        // Client-side DataTables handles search / status / paging; master list stays small.
        $banks = GoalBank::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->limit(500)
            ->get();
        $kpis = [
            'total' => GoalBank::query()->count(),
            'active' => GoalBank::query()->where('is_active', true)->count(),
            'inactive' => GoalBank::query()->where('is_active', false)->count(),
        ];

        return view('goal.masters.banks', compact('banks', 'kpis', 'filters'));
    }

    public function store(Request $request)
    {
        $this->authorizeMasters();

        $data = $request->validate([
            'name' => 'required|string|max:150',
            'code' => 'required|string|max:40',
            'branch' => 'nullable|string|max:150',
            'description' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'is_active' => 'nullable|boolean',
        ]);

        $name = trim($data['name']);
        $code = Str::upper(trim($data['code']));
        $branch = trim((string) ($data['branch'] ?? ''));

        $existing = GoalBank::withTrashed()
            ->where(function ($q) use ($name, $code) {
                $q->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                    ->orWhereRaw('UPPER(code) = ?', [$code]);
            })
            ->first();

        if ($existing) {
            if ($existing->trashed()) {
                $existing->restore();
            }
            $existing->fill([
                'name' => $name,
                'code' => $code,
                'branch' => $branch !== '' ? $branch : $existing->branch,
                'description' => $data['description'] ?? $existing->description,
                'sort_order' => $data['sort_order'] ?? $existing->sort_order,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
            ])->save();

            return redirect()
                ->route('goal.masters.banks.index')
                ->with('success', 'Bank restored / updated.');
        }

        $maxSort = (int) GoalBank::query()->max('sort_order');
        GoalBank::create([
            'name' => $name,
            'code' => $code,
            'branch' => $branch !== '' ? $branch : null,
            'slug' => Str::slug($name),
            'description' => $data['description'] ?? null,
            'sort_order' => $data['sort_order'] ?? ($maxSort + 10),
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
        ]);

        return redirect()
            ->route('goal.masters.banks.index')
            ->with('success', 'Bank added.');
    }

    public function update(Request $request, GoalBank $bank)
    {
        $this->authorizeMasters();

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('goal_banks', 'name')->ignore($bank->id),
            ],
            'code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('goal_banks', 'code')->ignore($bank->id),
            ],
            'branch' => 'nullable|string|max:150',
            'description' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'is_active' => 'nullable|boolean',
        ]);

        $branch = trim((string) ($data['branch'] ?? ''));
        $bank->fill([
            'name' => trim($data['name']),
            'code' => Str::upper(trim($data['code'])),
            'branch' => $branch !== '' ? $branch : null,
            'description' => $data['description'] ?? null,
            'sort_order' => $data['sort_order'] ?? $bank->sort_order,
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $bank->is_active,
        ])->save();

        return redirect()
            ->route('goal.masters.banks.index')
            ->with('success', 'Bank updated.');
    }

    /**
     * AJAX search for Recommendation Suggested Bank (name or code).
     */
    public function search(Request $request)
    {
        $user = auth()->user();
        $allowed = (int) ($user->crm_role_type ?? -1) === 0
            || $user->hasCrmPermission('edit_case_workspace_guard')
            || $user->hasCrmPermission('manage_banks_guard')
            || $user->hasCrmPermission('view_loan_cases_guard');

        if (! $allowed) {
            abort(403);
        }

        $term = trim((string) $request->query('q', ''));

        return response()->json([
            'ok' => true,
            'results' => GoalBank::searchResults($term),
        ]);
    }

    /**
     * AJAX: bankers saved under a bank (Recommendation → Banker Name dropdown).
     */
    public function bankers(Request $request, string $bank)
    {
        $user = auth()->user();
        $allowed = (int) ($user->crm_role_type ?? -1) === 0
            || $user->hasCrmPermission('edit_case_workspace_guard')
            || $user->hasCrmPermission('manage_banks_guard')
            || $user->hasCrmPermission('view_loan_cases_guard');

        if (! $allowed) {
            abort(403);
        }

        $model = ctype_digit($bank)
            ? GoalBank::query()->find((int) $bank)
            : GoalBank::resolveForLender($request->query('code'), $bank);

        $results = $model
            ? $model->bankers()
                ->orderByDesc('last_used_at')
                ->orderBy('name')
                ->limit(100)
                ->get(['id', 'name', 'contact', 'email'])
                ->map(fn ($b) => [
                    'id' => (int) $b->id,
                    'name' => (string) $b->name,
                    'contact' => (string) ($b->contact ?? ''),
                    'email' => (string) ($b->email ?? ''),
                ])
                ->values()
                ->all()
            : [];

        return response()->json(['ok' => true, 'results' => $results]);
    }
    protected function authorizeMasters(): void
    {
        $user = auth()->user();
        if ((int) ($user->crm_role_type ?? -1) === 0) {
            return;
        }
        if ($user->hasCrmPermission('manage_banks_guard')) {
            return;
        }
        abort(403, 'You do not have permission to manage banks.');
    }
}
