<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Import\Models\DataSource;
use App\Domain\Master\Models\AccountCode;
use App\Domain\Master\Models\FiscalYear;
use App\Domain\Master\Models\Region;
use App\Domain\Organization\Models\Activity;
use App\Domain\Organization\Models\Opd;
use App\Domain\Organization\Models\Program;
use App\Domain\Organization\Models\SubActivity;
use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MasterDataController extends Controller
{
    public function region(): JsonResponse
    {
        return ApiResponse::success(Region::first(), 'Data pemerintah daerah berhasil diambil');
    }

    public function dataSources(): JsonResponse
    {
        return ApiResponse::success(DataSource::where('is_active', true)->orderBy('name')->get(), 'Sumber data berhasil diambil');
    }

    public function indexFiscalYears(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $sortBy = in_array($request->string('sort_by')->toString(), ['year', 'name', 'status', 'created_at'], true)
            ? $request->string('sort_by')->toString() : 'year';
        $dir = $request->string('sort_direction')->toString() === 'asc' ? 'asc' : 'desc';

        $items = FiscalYear::query()
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'ilike', '%'.$request->string('search').'%'))
            ->orderBy($sortBy, $dir)
            ->paginate($perPage);

        return ApiResponse::success($items, 'Daftar tahun anggaran berhasil diambil');
    }

    public function storeFiscalYear(Request $request): JsonResponse
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100', 'unique:fiscal_years,year'],
            'name' => ['required', 'string', 'max:100'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'status' => ['required', Rule::in(['PLANNING', 'ACTIVE', 'CLOSED'])],
        ]);

        $fy = FiscalYear::create($data);
        AuditLogger::log('FISCAL_YEAR_CREATED', 'FiscalYear', $fy->id, null, $fy->toArray(), null, $request->user());

        return ApiResponse::success($fy, 'Tahun anggaran berhasil dibuat', 201);
    }

    public function showFiscalYear(FiscalYear $fiscalYear): JsonResponse
    {
        return ApiResponse::success($fiscalYear, 'Detail tahun anggaran berhasil diambil');
    }

    public function updateFiscalYear(Request $request, FiscalYear $fiscalYear): JsonResponse
    {
        $data = $request->validate([
            'year' => ['sometimes', 'integer', 'min:2000', 'max:2100', Rule::unique('fiscal_years', 'year')->ignore($fiscalYear->id)],
            'name' => ['sometimes', 'string', 'max:100'],
            'start_date' => ['sometimes', 'date'],
            'end_date' => ['sometimes', 'date', 'after:start_date'],
            'status' => ['sometimes', Rule::in(['PLANNING', 'ACTIVE', 'CLOSED'])],
        ]);

        $before = $fiscalYear->toArray();
        $fiscalYear->update($data);
        AuditLogger::log('FISCAL_YEAR_UPDATED', 'FiscalYear', $fiscalYear->id, $before, $fiscalYear->toArray(), null, $request->user());

        return ApiResponse::success($fiscalYear, 'Tahun anggaran berhasil diperbarui');
    }

    public function indexOpd(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 30), 1), 100);
        $sortBy = in_array($request->string('sort_by')->toString(), ['code', 'name', 'is_active', 'created_at'], true)
            ? $request->string('sort_by')->toString() : 'code';
        $dir = $request->string('sort_direction')->toString() === 'desc' ? 'desc' : 'asc';

        $items = Opd::query()
            ->forUser($request->user())
            ->with('parent:id,code,name')
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = '%'.$request->string('search').'%';
                $q->where(fn ($sub) => $sub->where('code', 'ilike', $s)->orWhere('name', 'ilike', $s));
            })
            ->orderBy($sortBy, $dir)
            ->paginate($perPage);

        return ApiResponse::success($items, 'Daftar OPD berhasil diambil');
    }

    public function storeOpd(Request $request): JsonResponse
    {
        $region = Region::firstOrFail();
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:opd,code'],
            'name' => ['required', 'string', 'max:255'],
            'short_name' => ['nullable', 'string', 'max:80'],
            'parent_id' => ['nullable', 'uuid', 'exists:opd,id'],
            'is_active' => ['boolean'],
        ]);

        $opd = Opd::create([...$data, 'region_id' => $region->id, 'is_active' => $data['is_active'] ?? true]);
        AuditLogger::log('OPD_CREATED', 'Opd', $opd->id, null, $opd->toArray(), null, $request->user());

        return ApiResponse::success($opd, 'OPD berhasil ditambahkan', 201);
    }

    public function showOpd(Request $request, Opd $opd): JsonResponse
    {
        if (! $request->user()->canAccessOpd($opd->id)) {
            return ApiResponse::error('Anda tidak memiliki akses ke OPD ini.', 403);
        }

        return ApiResponse::success($opd->load('parent:id,code,name'), 'Detail OPD berhasil diambil');
    }

    public function updateOpd(Request $request, Opd $opd): JsonResponse
    {
        $data = $request->validate([
            'code' => ['sometimes', 'string', 'max:50', Rule::unique('opd', 'code')->ignore($opd->id)],
            'name' => ['sometimes', 'string', 'max:255'],
            'short_name' => ['nullable', 'string', 'max:80'],
            'parent_id' => ['nullable', 'uuid', 'exists:opd,id'],
            'is_active' => ['boolean'],
        ]);

        $before = $opd->toArray();
        $opd->update($data);
        AuditLogger::log('OPD_UPDATED', 'Opd', $opd->id, $before, $opd->toArray(), null, $request->user());

        return ApiResponse::success($opd, 'OPD berhasil diperbarui');
    }

    public function destroyOpd(Request $request, Opd $opd): JsonResponse
    {
        if ($opd->isUsedInTransactions()) {
            $opd->update(['is_active' => false]);
            AuditLogger::log('OPD_DEACTIVATED', 'Opd', $opd->id, ['is_active' => true], ['is_active' => false], 'Memiliki transaksi terkait', $request->user());

            return ApiResponse::success($opd, 'OPD memiliki transaksi terkait sehingga dinonaktifkan (bukan dihapus fisik).');
        }

        $before = $opd->toArray();
        $opd->delete();
        AuditLogger::log('OPD_SOFT_DELETED', 'Opd', $opd->id, $before, null, null, $request->user());

        return ApiResponse::success(null, 'OPD berhasil dihapus');
    }

    public function indexAccountCodes(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 30), 1), 100);
        $sortBy = in_array($request->string('sort_by')->toString(), ['code', 'name', 'level', 'category'], true)
            ? $request->string('sort_by')->toString() : 'code';
        $dir = $request->string('sort_direction')->toString() === 'desc' ? 'desc' : 'asc';

        $items = AccountCode::query()
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = '%'.$request->string('search').'%';
                $q->where(fn ($sub) => $sub->where('code', 'ilike', $s)->orWhere('name', 'ilike', $s));
            })
            ->orderBy($sortBy, $dir)
            ->paginate($perPage);

        return ApiResponse::success($items, 'Daftar kode rekening berhasil diambil');
    }

    public function storeAccountCode(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:255'],
            'level' => ['required', 'integer', 'min:1', 'max:6'],
            'parent_id' => ['nullable', 'uuid', 'exists:account_codes,id'],
            'category' => ['required', Rule::in(['REVENUE', 'EXPENDITURE', 'FINANCING_RECEIPT', 'FINANCING_EXPENDITURE'])],
            'valid_from' => ['required', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'is_active' => ['boolean'],
        ]);

        $exists = AccountCode::where('code', $data['code'])->where('valid_from', $data['valid_from'])->exists();
        if ($exists) {
            return ApiResponse::error('Kombinasi kode rekening dan tanggal berlaku awal sudah ada.', 422, [
                'code' => ['Kombinasi kode rekening dan tanggal berlaku awal sudah ada.'],
            ]);
        }

        $ac = AccountCode::create($data);
        AuditLogger::log('ACCOUNT_CODE_CREATED', 'AccountCode', $ac->id, null, $ac->toArray(), null, $request->user());

        return ApiResponse::success($ac, 'Kode rekening berhasil ditambahkan', 201);
    }

    public function showAccountCode(AccountCode $accountCode): JsonResponse
    {
        return ApiResponse::success($accountCode->load('parent:id,code,name'), 'Detail kode rekening berhasil diambil');
    }

    public function updateAccountCode(Request $request, AccountCode $accountCode): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'level' => ['sometimes', 'integer', 'min:1', 'max:6'],
            'parent_id' => ['nullable', 'uuid', 'exists:account_codes,id'],
            'category' => ['sometimes', Rule::in(['REVENUE', 'EXPENDITURE', 'FINANCING_RECEIPT', 'FINANCING_EXPENDITURE'])],
            'valid_until' => ['nullable', 'date'],
            'is_active' => ['boolean'],
        ]);

        $before = $accountCode->toArray();
        $accountCode->update($data);
        AuditLogger::log('ACCOUNT_CODE_UPDATED', 'AccountCode', $accountCode->id, $before, $accountCode->toArray(), null, $request->user());

        return ApiResponse::success($accountCode, 'Kode rekening berhasil diperbarui');
    }

    public function indexPrograms(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 30), 1), 100);
        $allowedOpdIds = $request->user()->allowedOpdIds();

        $items = Program::query()
            ->with(['fiscalYear:id,year,name', 'opd:id,code,name'])
            ->when($allowedOpdIds !== null, fn ($q) => $q->whereIn('opd_id', $allowedOpdIds))
            ->when($request->filled('fiscal_year'), fn ($q) => $q->whereHas('fiscalYear', fn ($fy) => $fy->where('year', $request->integer('fiscal_year'))))
            ->when($request->filled('opd_id'), fn ($q) => $q->where('opd_id', $request->string('opd_id')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = '%'.$request->string('search').'%';
                $q->where(fn ($sub) => $sub->where('code', 'ilike', $s)->orWhere('name', 'ilike', $s));
            })
            ->orderBy('code')
            ->paginate($perPage);

        return ApiResponse::success($items, 'Daftar program berhasil diambil');
    }

    public function storeProgram(Request $request): JsonResponse
    {
        $data = $request->validate([
            'fiscal_year_id' => ['required', 'uuid', 'exists:fiscal_years,id'],
            'opd_id' => ['nullable', 'uuid', 'exists:opd,id'],
            'code' => ['required', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        if (Program::where('fiscal_year_id', $data['fiscal_year_id'])->where('code', $data['code'])->exists()) {
            return ApiResponse::error('Kode program sudah digunakan pada tahun anggaran tersebut.', 422, [
                'code' => ['Kode program sudah terdaftar pada tahun anggaran tersebut.'],
            ]);
        }

        $program = Program::create($data);
        AuditLogger::log('PROGRAM_CREATED', 'Program', $program->id, null, $program->toArray(), null, $request->user());

        return ApiResponse::success($program, 'Program berhasil ditambahkan', 201);
    }

    public function updateProgram(Request $request, Program $program): JsonResponse
    {
        $data = $request->validate([
            'opd_id' => ['nullable', 'uuid', 'exists:opd,id'],
            'code' => ['sometimes', 'string', 'max:64'],
            'name' => ['sometimes', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        $before = $program->toArray();
        $program->update($data);
        AuditLogger::log('PROGRAM_UPDATED', 'Program', $program->id, $before, $program->toArray(), null, $request->user());

        return ApiResponse::success($program, 'Program berhasil diperbarui');
    }

    public function indexActivities(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 30), 1), 100);
        $allowedOpdIds = $request->user()->allowedOpdIds();

        $items = Activity::query()
            ->with(['program:id,code,name,opd_id'])
            ->when($allowedOpdIds !== null, fn ($q) => $q->whereHas('program', fn ($p) => $p->whereIn('opd_id', $allowedOpdIds)))
            ->when($request->filled('program_id'), fn ($q) => $q->where('program_id', $request->string('program_id')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = '%'.$request->string('search').'%';
                $q->where(fn ($sub) => $sub->where('code', 'ilike', $s)->orWhere('name', 'ilike', $s));
            })
            ->orderBy('code')
            ->paginate($perPage);

        return ApiResponse::success($items, 'Daftar kegiatan berhasil diambil');
    }

    public function storeActivity(Request $request): JsonResponse
    {
        $data = $request->validate([
            'program_id' => ['required', 'uuid', 'exists:programs,id'],
            'code' => ['required', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        if (Activity::where('program_id', $data['program_id'])->where('code', $data['code'])->exists()) {
            return ApiResponse::error('Kode kegiatan sudah terdaftar pada program tersebut.', 422, [
                'code' => ['Kode kegiatan sudah terdaftar pada program tersebut.'],
            ]);
        }

        $activity = Activity::create($data);
        AuditLogger::log('ACTIVITY_CREATED', 'Activity', $activity->id, null, $activity->toArray(), null, $request->user());

        return ApiResponse::success($activity, 'Kegiatan berhasil ditambahkan', 201);
    }

    public function updateActivity(Request $request, Activity $activity): JsonResponse
    {
        $data = $request->validate([
            'code' => ['sometimes', 'string', 'max:64'],
            'name' => ['sometimes', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        $before = $activity->toArray();
        $activity->update($data);
        AuditLogger::log('ACTIVITY_UPDATED', 'Activity', $activity->id, $before, $activity->toArray(), null, $request->user());

        return ApiResponse::success($activity, 'Kegiatan berhasil diperbarui');
    }

    public function indexSubActivities(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 30), 1), 100);
        $allowedOpdIds = $request->user()->allowedOpdIds();

        $items = SubActivity::query()
            ->with(['activity:id,code,name,program_id'])
            ->when($allowedOpdIds !== null, fn ($q) => $q->whereHas('activity.program', fn ($p) => $p->whereIn('opd_id', $allowedOpdIds)))
            ->when($request->filled('activity_id'), fn ($q) => $q->where('activity_id', $request->string('activity_id')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = '%'.$request->string('search').'%';
                $q->where(fn ($sub) => $sub->where('code', 'ilike', $s)->orWhere('name', 'ilike', $s));
            })
            ->orderBy('code')
            ->paginate($perPage);

        return ApiResponse::success($items, 'Daftar subkegiatan berhasil diambil');
    }

    public function storeSubActivity(Request $request): JsonResponse
    {
        $data = $request->validate([
            'activity_id' => ['required', 'uuid', 'exists:activities,id'],
            'code' => ['required', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        if (SubActivity::where('activity_id', $data['activity_id'])->where('code', $data['code'])->exists()) {
            return ApiResponse::error('Kode subkegiatan sudah terdaftar pada kegiatan tersebut.', 422, [
                'code' => ['Kode subkegiatan sudah terdaftar pada kegiatan tersebut.'],
            ]);
        }

        $subActivity = SubActivity::create($data);
        AuditLogger::log('SUB_ACTIVITY_CREATED', 'SubActivity', $subActivity->id, null, $subActivity->toArray(), null, $request->user());

        return ApiResponse::success($subActivity, 'Subkegiatan berhasil ditambahkan', 201);
    }

    public function updateSubActivity(Request $request, SubActivity $subActivity): JsonResponse
    {
        $data = $request->validate([
            'code' => ['sometimes', 'string', 'max:64'],
            'name' => ['sometimes', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        $before = $subActivity->toArray();
        $subActivity->update($data);
        AuditLogger::log('SUB_ACTIVITY_UPDATED', 'SubActivity', $subActivity->id, $before, $subActivity->toArray(), null, $request->user());

        return ApiResponse::success($subActivity, 'Subkegiatan berhasil diperbarui');
    }
}
