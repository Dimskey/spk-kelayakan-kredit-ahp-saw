<?php

namespace App\Http\Controllers\Spk;

use App\Http\Controllers\Controller;
use App\Models\AhpSession;
use App\Models\Criterion;
use App\Models\Customer;
use App\Models\SpkSetting;
use App\Models\User;
use App\Services\Spk\CriteriaScoringRuleEngine;
use App\Services\Spk\SawCalculatorService;
use App\Services\Spk\SpkAssessmentOrchestratorService;
use Database\Seeders\SpkCriteriaSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use InvalidArgumentException;

class SpkMasterController extends Controller
{
    public const STANDARD_CSV_COLUMNS = [
        'businessEntity',
        'businessEntityName',
        'NAME',
        'npwp',
        'nib',
        'sppkp',
        'sppkpDate',
        'imgSppkp',
        'imgNpwp',
        'pic',
        'nik',
        'imgKtp',
        'customerType',
        'TYPE',
        'COMPANY',
        'DELIVERY ADDRESS',
        'billingAddress',
        'deliveryPhone',
        'billingPhone',
        'email',
        'deliveryEmail',
        'billingEmail',
        'paymentTerm',
        'STATUS',
        'countryId',
        'deliveryPostalCode',
        'billingPostalCode',
        'mobile1',
        'web',
        'taxType',
        'seller',
        'salesId',
        'paymentTermId',
    ];

    public function __construct(
        private readonly CriteriaScoringRuleEngine $ruleEngine,
        private readonly SpkAssessmentOrchestratorService $orchestrator
    ) {}

    public function index(Request $request): View
    {
        if (Criterion::count() === 0 || ! AhpSession::where('is_active', true)->exists()) {
            app(SpkCriteriaSeeder::class)->run();
        }

        $activeTab = (string) $request->query('tab', 'criteria');
        if (! in_array($activeTab, ['criteria', 'thresholds', 'customers', 'users'], true)) {
            $activeTab = 'criteria';
        }

        $criteria = Criterion::orderBy('sort_order')->orderBy('id')->get();
        $activeCriteriaCount = $criteria->where('is_active', true)->count();
        $activeSession = AhpSession::where('is_active', true)->first();
        $thresholds = SpkSetting::getTopThresholds();

        $search = trim((string) $request->query('customer_search', ''));
        $customersQuery = Customer::query()
            ->with(['activeAssessment'])
            ->orderBy('customer_code');

        if ($search !== '') {
            $term = '%' . $search . '%';
            $customersQuery->where(function ($sub) use ($term): void {
                $sub->where('customer_code', 'like', $term)
                    ->orWhere('customer_name', 'like', $term)
                    ->orWhere('pic', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('npwp', 'like', $term);
            });
        }

        $customers = $customersQuery->paginate(15)->withQueryString();
        $sampleCustomers = Customer::orderBy('id')->take(12)->get(['id', 'customer_code', 'customer_name']);

        $userSearch = trim((string) $request->query('user_search', ''));
        $userRoleFilter = (string) $request->query('user_role', '');
        if (! in_array($userRoleFilter, [User::ROLE_ADMIN, User::ROLE_MANAGER], true)) {
            $userRoleFilter = '';
        }

        $usersQuery = User::query()->orderBy('id');
        if ($userSearch !== '') {
            $userTerm = '%' . $userSearch . '%';
            $usersQuery->where(function ($sub) use ($userTerm): void {
                $sub->where('name', 'like', $userTerm)
                    ->orWhere('email', 'like', $userTerm);
            });
        }
        if ($userRoleFilter !== '') {
            $usersQuery->where('role', $userRoleFilter);
        }

        $users = $usersQuery->paginate(15, ['*'], 'users_page')->withQueryString();
        $userStats = [
            'total' => User::count(),
            'admin' => User::where('role', User::ROLE_ADMIN)->count(),
            'manager' => User::where('role', User::ROLE_MANAGER)->count(),
        ];

        $availableColumns = self::STANDARD_CSV_COLUMNS;
        $sampleWithPayload = Customer::whereNotNull('raw_payload')->first();
        if ($sampleWithPayload && is_array($sampleWithPayload->raw_payload)) {
            $availableColumns = array_values(array_unique(array_merge(
                $availableColumns,
                array_keys($sampleWithPayload->raw_payload)
            )));
        }

        return view('spk.master', [
            'activeTab' => $activeTab,
            'criteria' => $criteria,
            'activeCriteriaCount' => $activeCriteriaCount,
            'minCriteria' => SpkAssessmentOrchestratorService::MIN_CRITERIA,
            'maxCriteria' => SpkAssessmentOrchestratorService::MAX_CRITERIA,
            'activeSession' => $activeSession,
            'thresholds' => $thresholds,
            'customers' => $customers,
            'customerSearch' => $search,
            'sampleCustomers' => $sampleCustomers,
            'availableColumns' => $availableColumns,
            'criterionTypes' => Criterion::TYPES,
            'ruleTypes' => Criterion::RULE_TYPES,
            'users' => $users,
            'userSearch' => $userSearch,
            'userRoleFilter' => $userRoleFilter,
            'userStats' => $userStats,
            'userRoles' => [User::ROLE_ADMIN, User::ROLE_MANAGER],
        ]);
    }

    public function storeCriterion(Request $request): RedirectResponse
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code', ''))),
        ]);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:16', 'regex:/^[A-Z0-9_]+$/', 'unique:criteria,code'],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(Criterion::TYPES)],
            'rule_type' => ['required', Rule::in(Criterion::RULE_TYPES)],
            'target_value' => [
                Rule::requiredIf(fn () => in_array($request->input('type'), ['target', 'threshold'], true)),
                'nullable',
                'numeric',
                'gte:0',
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'source_columns' => ['nullable'],
            'rubric' => ['nullable', 'array'],
            'rubric_json' => ['nullable', 'string'],
            'rule_config' => ['nullable', 'array'],
            'rule_config_json' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:99'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $isActive = $request->boolean('is_active', true);
        if ($isActive && Criterion::active()->count() >= SpkAssessmentOrchestratorService::MAX_CRITERIA) {
            return back()
                ->withInput()
                ->withErrors(['code' => 'Maksimal ' . SpkAssessmentOrchestratorService::MAX_CRITERIA . ' kriteria aktif dalam matriks AHP (RI Saaty n≤10).']);
        }

        $sourceColumns = $this->parseSourceColumns($request->input('source_columns'));
        if ($sourceColumns === []) {
            return back()
                ->withInput()
                ->withErrors(['source_columns' => 'Minimal tentukan 1 kolom sumber CSV untuk kriteria baru.']);
        }

        $payload = [
            'code' => $validated['code'],
            'name' => trim($validated['name']),
            'type' => $validated['type'],
            'rule_type' => $validated['rule_type'],
            'target_value' => in_array($validated['type'], ['target', 'threshold'], true)
                ? (float) $validated['target_value']
                : null,
            'description' => $validated['description'] ?? null,
            'source_columns' => $sourceColumns,
            'rubric' => $this->parseJsonOrArray($request->input('rubric'), $request->input('rubric_json'), [
                5 => 'Kondisi sangat baik / memenuhi penuh',
                3 => 'Kondisi cukup / parsial',
                1 => 'Kondisi minim / tidak memenuhi',
            ]),
            'rule_config' => $this->parseJsonOrArray($request->input('rule_config'), $request->input('rule_config_json'), null),
            'sort_order' => (int) ($validated['sort_order'] ?? ((int) Criterion::max('sort_order') + 1)),
            'is_active' => $isActive,
            'weight' => 0.0,
        ];

        $syncResult = null;
        try {
            DB::transaction(function () use ($payload, $isActive, &$syncResult): void {
                Criterion::create($payload);
                if ($isActive) {
                    $syncResult = $this->orchestrator->syncAhpWithActiveCriteria('Sinkronisasi Tambah Kriteria ' . $payload['code']);
                }
            });
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['code' => $e->getMessage()]);
        }

        $msg = "Kriteria {$payload['code']} ({$payload['name']}) berhasil ditambahkan.";
        if ($syncResult) {
            $msg .= sprintf(
                ' Matriks AHP disinkronkan menjadi %dx%d (CR = %.4f)%s.',
                $syncResult['ahp']['matrix_size'],
                $syncResult['ahp']['matrix_size'],
                $syncResult['ahp']['cr'],
                ! empty($syncResult['fell_back_to_identity']) ? ' dengan bobot merata awal' : ''
            );
        }

        return redirect()
            ->route('spk.master.index', ['tab' => 'criteria'])
            ->with('status', $msg);
    }

    public function updateCriterion(Request $request, Criterion $criterion): RedirectResponse
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code', $criterion->code))),
        ]);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:16', 'regex:/^[A-Z0-9_]+$/', Rule::unique('criteria', 'code')->ignore($criterion->id)],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(Criterion::TYPES)],
            'rule_type' => ['required', Rule::in(Criterion::RULE_TYPES)],
            'target_value' => [
                Rule::requiredIf(fn () => in_array($request->input('type'), ['target', 'threshold'], true)),
                'nullable',
                'numeric',
                'gte:0',
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'source_columns' => ['nullable'],
            'rubric' => ['nullable', 'array'],
            'rubric_json' => ['nullable', 'string'],
            'rule_config' => ['nullable', 'array'],
            'rule_config_json' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:99'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $newActive = $request->has('is_active') ? $request->boolean('is_active') : $criterion->is_active;
        $currentActiveCount = Criterion::active()->count();
        $projectedActiveCount = $currentActiveCount
            + ($newActive && ! $criterion->is_active ? 1 : 0)
            - (! $newActive && $criterion->is_active ? 1 : 0);

        if ($projectedActiveCount < SpkAssessmentOrchestratorService::MIN_CRITERIA) {
            return back()->withErrors(['code' => 'Minimal harus ada ' . SpkAssessmentOrchestratorService::MIN_CRITERIA . ' kriteria aktif.']);
        }
        if ($projectedActiveCount > SpkAssessmentOrchestratorService::MAX_CRITERIA) {
            return back()->withErrors(['code' => 'Maksimal hanya ' . SpkAssessmentOrchestratorService::MAX_CRITERIA . ' kriteria aktif yang diizinkan.']);
        }

        $sourceColumns = $this->parseSourceColumns($request->input('source_columns'));
        if ($sourceColumns === []) {
            $sourceColumns = $criterion->source_columns ?? [];
        }

        $syncResult = null;
        try {
            DB::transaction(function () use ($criterion, $validated, $request, $newActive, $sourceColumns, &$syncResult): void {
                $criterion->update([
                    'code' => $validated['code'],
                    'name' => trim($validated['name']),
                    'type' => $validated['type'],
                    'rule_type' => $validated['rule_type'],
                    'target_value' => in_array($validated['type'], ['target', 'threshold'], true)
                        ? (float) $validated['target_value']
                        : null,
                    'description' => $validated['description'] ?? $criterion->description,
                    'source_columns' => $sourceColumns,
                    'rubric' => $this->parseJsonOrArray($request->input('rubric'), $request->input('rubric_json'), $criterion->rubric),
                    'rule_config' => $this->parseJsonOrArray($request->input('rule_config'), $request->input('rule_config_json'), $criterion->rule_config),
                    'sort_order' => (int) ($validated['sort_order'] ?? $criterion->sort_order),
                    'is_active' => $newActive,
                ]);

                $syncResult = $this->orchestrator->syncAhpWithActiveCriteria('Sinkronisasi Ubah Kriteria ' . $criterion->code);
            });
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['code' => $e->getMessage()]);
        }

        return redirect()
            ->route('spk.master.index', ['tab' => 'criteria'])
            ->with('status', sprintf(
                'Kriteria %s diperbarui. Matriks AHP %dx%d & %d penilaian pelanggan dihitung ulang.',
                $criterion->code,
                $syncResult['ahp']['matrix_size'],
                $syncResult['ahp']['matrix_size'],
                $syncResult['saw_summary']['total']
            ));
    }

    public function toggleCriterion(Criterion $criterion): RedirectResponse
    {
        $targetActive = ! $criterion->is_active;
        $activeCount = Criterion::active()->count();

        if (! $targetActive && $activeCount <= SpkAssessmentOrchestratorService::MIN_CRITERIA) {
            return back()->withErrors([
                'criteria' => 'Tidak dapat menonaktifkan kriteria ini: sistem SPK memerlukan minimal ' . SpkAssessmentOrchestratorService::MIN_CRITERIA . ' kriteria aktif.',
            ]);
        }

        if ($targetActive && $activeCount >= SpkAssessmentOrchestratorService::MAX_CRITERIA) {
            return back()->withErrors([
                'criteria' => 'Maksimal ' . SpkAssessmentOrchestratorService::MAX_CRITERIA . ' kriteria aktif dalam matriks AHP.',
            ]);
        }

        $syncResult = DB::transaction(function () use ($criterion, $targetActive) {
            $criterion->update(['is_active' => $targetActive]);

            return $this->orchestrator->syncAhpWithActiveCriteria(
                ($targetActive ? 'Aktivasi Kriteria ' : 'Nonaktifkan Kriteria ') . $criterion->code
            );
        });

        return redirect()
            ->route('spk.master.index', ['tab' => 'criteria'])
            ->with('status', sprintf(
                'Kriteria %s sekarang %s. Matriks AHP otomatis menjadi %dx%d (CR = %.4f).',
                $criterion->code,
                $targetActive ? 'AKTIF' : 'NONAKTIF',
                $syncResult['ahp']['matrix_size'],
                $syncResult['ahp']['matrix_size'],
                $syncResult['ahp']['cr']
            ));
    }

    public function destroyCriterion(Criterion $criterion): RedirectResponse
    {
        $activeCount = Criterion::active()->count();
        if ($criterion->is_active && $activeCount <= SpkAssessmentOrchestratorService::MIN_CRITERIA) {
            return back()->withErrors([
                'criteria' => 'Tidak dapat menghapus kriteria aktif ini: minimal harus tersisa ' . SpkAssessmentOrchestratorService::MIN_CRITERIA . ' kriteria aktif.',
            ]);
        }

        $code = $criterion->code;
        $wasActive = $criterion->is_active;

        $syncResult = DB::transaction(function () use ($criterion, $wasActive, $code) {
            $criterion->delete();

            return $wasActive
                ? $this->orchestrator->syncAhpWithActiveCriteria("Hapus Kriteria {$code}")
                : null;
        });

        $msg = "Kriteria {$code} berhasil dihapus.";
        if ($syncResult) {
            $msg .= sprintf(
                ' Matriks AHP otomatis menjadi %dx%d dan %d pelanggan dihitung ulang.',
                $syncResult['ahp']['matrix_size'],
                $syncResult['ahp']['matrix_size'],
                $syncResult['saw_summary']['total']
            );
        }

        return redirect()
            ->route('spk.master.index', ['tab' => 'criteria'])
            ->with('status', $msg);
    }

    public function previewRule(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'code' => ['required', 'string', 'max:16'],
            'name' => ['nullable', 'string', 'max:120'],
            'type' => ['required', Rule::in(Criterion::TYPES)],
            'rule_type' => ['required', Rule::in(Criterion::RULE_TYPES)],
            'source_columns' => ['nullable'],
            'rule_config' => ['nullable', 'array'],
            'rule_config_json' => ['nullable', 'string'],
        ]);

        $customer = isset($validated['customer_id'])
            ? Customer::findOrFail($validated['customer_id'])
            : Customer::orderBy('id')->first();

        if (! $customer) {
            return response()->json([
                'message' => 'Belum ada data pelanggan di database untuk simulasi uji aturan.',
            ], 404);
        }

        $draftCriterion = [
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim((string) ($validated['name'] ?? $validated['code'])),
            'type' => $validated['type'],
            'rule_type' => $validated['rule_type'],
            'source_columns' => $this->parseSourceColumns($request->input('source_columns')),
            'rule_config' => $this->parseJsonOrArray($request->input('rule_config'), $request->input('rule_config_json'), null),
        ];

        $evaluated = $this->ruleEngine->evaluate($customer, [$draftCriterion]);
        $code = $draftCriterion['code'];

        return response()->json([
            'customer' => [
                'id' => $customer->id,
                'customer_code' => $customer->customer_code,
                'customer_name' => $customer->customer_name,
            ],
            'score' => $evaluated['scores'][$code] ?? null,
            'trace' => $evaluated['trace'][$code] ?? [],
        ]);
    }

    public function updateThresholds(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'net_30' => ['required', 'numeric', 'gt:0', 'lte:1'],
            'net_14' => ['required', 'numeric', 'gt:0', 'lt:1'],
        ]);

        try {
            $saved = SpkSetting::setTopThresholds((float) $validated['net_30'], (float) $validated['net_14']);
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('spk.master.index', ['tab' => 'thresholds'])
                ->withInput()
                ->withErrors(['net_30' => $e->getMessage()]);
        }

        $summary = $this->orchestrator->recalculateForActiveSession($saved);

        return redirect()
            ->route('spk.master.index', ['tab' => 'thresholds'])
            ->with('status', sprintf(
                'Ambang keputusan ToP diperbarui (NET_30 ≥ %.2f, NET_14 ≥ %.2f). Distribusi terbaru: %d NET_30, %d NET_14, %d CBD.',
                $saved['net_30'],
                $saved['net_14'],
                $summary['net_30'],
                $summary['net_14'],
                $summary['cbd']
            ));
    }

    public function resetThresholds(): RedirectResponse
    {
        $defaults = SawCalculatorService::DEFAULT_THRESHOLDS;
        $saved = SpkSetting::setTopThresholds($defaults['net_30'], $defaults['net_14']);
        $summary = $this->orchestrator->recalculateForActiveSession($saved);

        return redirect()
            ->route('spk.master.index', ['tab' => 'thresholds'])
            ->with('status', sprintf(
                'Ambang keputusan dikembalikan ke default (NET_30 ≥ %.2f, NET_14 ≥ %.2f). Distribusi: %d NET_30, %d NET_14, %d CBD.',
                $saved['net_30'],
                $saved['net_14'],
                $summary['net_30'],
                $summary['net_14'],
                $summary['cbd']
            ));
    }

    public function storeCustomer(Request $request): RedirectResponse
    {
        $validated = $this->validateCustomerRequest($request);
        $validated['import_batch_id'] = 'manual_' . now()->format('YmdHis');

        $customer = Customer::create($validated);
        $summary = $this->orchestrator->recalculateForActiveSession();

        return redirect()
            ->route('spk.master.index', ['tab' => 'customers'])
            ->with('status', sprintf(
                'Pelanggan %s (%s) berhasil ditambahkan secara manual. Total populasi dinilai: %d entitas.',
                $customer->customer_code,
                $customer->customer_name,
                $summary['total']
            ));
    }

    public function updateCustomer(Request $request, Customer $customer): RedirectResponse
    {
        $validated = $this->validateCustomerRequest($request, $customer->id);
        $customer->update($validated);
        $summary = $this->orchestrator->recalculateForActiveSession();

        return redirect()
            ->route('spk.master.index', ['tab' => 'customers'])
            ->with('status', sprintf(
                'Data pelanggan %s (%s) diperbarui dan %d entitas dihitung ulang.',
                $customer->customer_code,
                $customer->customer_name,
                $summary['total']
            ));
    }

    public function destroyCustomer(Customer $customer): RedirectResponse
    {
        $code = $customer->customer_code;
        $name = $customer->customer_name;
        $customer->delete();
        $summary = $this->orchestrator->recalculateForActiveSession();

        return redirect()
            ->route('spk.master.index', ['tab' => 'customers'])
            ->with('status', sprintf(
                'Pelanggan %s (%s) dihapus. Sisa populasi dinilai: %d entitas.',
                $code,
                $name,
                $summary['total']
            ));
    }

    private function validateCustomerRequest(Request $request, ?int $ignoreCustomerId = null): array
    {
        return $request->validate([
            'customer_code' => [
                'required',
                'string',
                'max:60',
                Rule::unique('customers', 'customer_code')->ignore($ignoreCustomerId),
            ],
            'customer_name' => ['required', 'string', 'max:255'],
            'business_entity' => ['nullable', 'string', 'max:60'],
            'business_entity_name' => ['nullable', 'string', 'max:255'],
            'customer_type' => ['nullable', 'string', 'max:60'],
            'npwp' => ['nullable', 'string', 'max:100'],
            'nib' => ['nullable', 'string', 'max:100'],
            'sppkp' => ['nullable', 'string', 'max:120'],
            'pic' => ['nullable', 'string', 'max:255'],
            'nik' => ['nullable', 'string', 'max:100'],
            'img_ktp' => ['nullable', 'string', 'max:500'],
            'delivery_address' => ['nullable', 'string', 'max:1000'],
            'billing_address' => ['nullable', 'string', 'max:1000'],
            'delivery_phone' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'string', 'max:255'],
            'current_payment_term' => ['nullable', 'string', 'max:60'],
            'status' => ['nullable', 'string', 'max:60'],
        ]);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email', ''))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_MANAGER])],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => $validated['email'],
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()
            ->route('spk.master.index', ['tab' => 'users'])
            ->with('status', "Akun {$user->name} ({$user->roleLabel()}) berhasil ditambahkan.");
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email', ''))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_MANAGER])],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        if ($user->isAdmin() && $validated['role'] !== User::ROLE_ADMIN) {
            $otherAdminExists = User::where('role', User::ROLE_ADMIN)
                ->where('id', '!=', $user->id)
                ->exists();

            if (! $otherAdminExists) {
                return redirect()
                    ->route('spk.master.index', ['tab' => 'users'])
                    ->with('error', 'Role tidak dapat diturunkan karena harus ada minimal satu akun Admin.');
            }
        }

        $payload = [
            'name' => trim($validated['name']),
            'email' => $validated['email'],
            'role' => $validated['role'],
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        return redirect()
            ->route('spk.master.index', ['tab' => 'users'])
            ->with('status', "Data akun {$user->name} ({$user->roleLabel()}) berhasil diperbarui.");
    }

    public function destroyUser(Request $request, User $user): RedirectResponse
    {
        if ($request->user()?->id === $user->id) {
            return redirect()
                ->route('spk.master.index', ['tab' => 'users'])
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.');
        }

        if ($user->isAdmin() && User::where('role', User::ROLE_ADMIN)->where('id', '!=', $user->id)->doesntExist()) {
            return redirect()
                ->route('spk.master.index', ['tab' => 'users'])
                ->with('error', 'Tidak dapat menghapus satu-satunya akun Admin yang tersisa.');
        }

        $name = $user->name;
        $user->delete();

        return redirect()
            ->route('spk.master.index', ['tab' => 'users'])
            ->with('status', "Akun {$name} berhasil dihapus.");
    }

    /**
     * @return array<int, string>
     */
    private function parseSourceColumns(mixed $input): array
    {
        if (is_array($input)) {
            return array_values(array_filter(array_map(fn ($v) => trim((string) $v), $input), fn ($v) => $v !== ''));
        }

        if (is_string($input)) {
            return array_values(array_filter(array_map('trim', explode(',', $input)), fn ($v) => $v !== ''));
        }

        return [];
    }

    private function parseJsonOrArray(mixed $arrayInput, mixed $jsonStringInput, mixed $fallback): mixed
    {
        if (is_array($arrayInput) && $arrayInput !== []) {
            return $arrayInput;
        }

        if (is_string($jsonStringInput) && trim($jsonStringInput) !== '') {
            $decoded = json_decode($jsonStringInput, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
        }

        return $fallback;
    }
}
