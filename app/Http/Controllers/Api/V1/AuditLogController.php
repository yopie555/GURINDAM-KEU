<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Audit\Models\AuditLog;
use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 30), 1), 100);

        $logs = AuditLog::query()
            ->with('user:id,name,email')
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->string('action')))
            ->when($request->filled('entity_type'), fn ($q) => $q->where('entity_type', $request->string('entity_type')))
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->string('user_id')))
            ->when($request->filled('start_date'), fn ($q) => $q->whereDate('created_at', '>=', $request->string('start_date')))
            ->when($request->filled('end_date'), fn ($q) => $q->whereDate('created_at', '<=', $request->string('end_date')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = '%'.$request->string('search').'%';
                $q->where(fn ($sub) => $sub->where('action', 'ilike', $s)->orWhere('entity_type', 'ilike', $s)->orWhere('reason', 'ilike', $s));
            })
            ->orderByDesc('created_at')
            ->paginate($perPage);

        return ApiResponse::success($logs, 'Jejak audit berhasil diambil');
    }

    public function export(Request $request): BinaryFileResponse
    {
        $logs = AuditLog::query()
            ->with('user:id,name,email')
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->string('action')))
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->string('user_id')))
            ->when($request->filled('start_date'), fn ($q) => $q->whereDate('created_at', '>=', $request->string('start_date')))
            ->when($request->filled('end_date'), fn ($q) => $q->whereDate('created_at', '<=', $request->string('end_date')))
            ->orderByDesc('created_at')
            ->limit(2000)
            ->get();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(['Waktu (WIB)', 'Pengguna', 'Aksi', 'Entitas', 'ID Entitas', 'Alasan / Keterangan', 'IP'], null, 'A1');

        $r = 2;
        foreach ($logs as $log) {
            $sheet->setCellValue("A{$r}", $log->created_at?->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'));
            $sheet->setCellValue("B{$r}", $log->user?->email ?? 'Sistem');
            $sheet->setCellValue("C{$r}", $log->action);
            $sheet->setCellValue("D{$r}", $log->entity_type);
            $sheet->setCellValue("E{$r}", $log->entity_id ?? '-');
            $sheet->setCellValue("F{$r}", $log->reason ?? json_encode($log->after_data ?? $log->before_data ?? []));
            $sheet->setCellValue("G{$r}", $log->ip_address ?? '-');
            $r++;
        }

        $tmpPath = storage_path('app/private/audit-logs-'.uniqid().'.csv');
        (new Csv($spreadsheet))->save($tmpPath);

        return response()->download($tmpPath, 'gurindam-keu-audit-trail.csv')->deleteFileAfterSend(true);
    }
}
