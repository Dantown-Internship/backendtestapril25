<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuditLogResource;
use App\Models\AuditLog;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    /**
     * List the authenticated admin's company audit trail, newest first.
     *
     * The tenant scope on AuditLog guarantees only this company's rows
     * appear. Optional `action` filter: updated|deleted|restored.
     */
    public function index(Request $request): JsonResponse
    {
        $action = trim((string) $request->query('action', ''));

        $paginator = AuditLog::query()
            ->with('user:id,name,email,role,company_id')
            ->when($action !== '', fn (Builder $query) => $query->where('action', $action))
            ->latest('id')
            ->paginate(15);

        return ApiResponse::success(
            AuditLogResource::collection($paginator),
            'Audit logs retrieved.'
        );
    }
}
