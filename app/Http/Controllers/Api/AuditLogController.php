<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AuditLogController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'action' => ['sometimes', Rule::in(['expense.updated', 'expense.deleted'])],
            'user_id' => ['sometimes', 'integer'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $logs = AuditLog::query()
            ->with(['user:id,name,email,company_id'])
            ->where('company_id', $request->user()->company_id)
            ->when(isset($validated['action']), fn ($query) => $query->where('action', $validated['action']))
            ->when(isset($validated['user_id']), fn ($query) => $query->where('user_id', $validated['user_id']))
            ->latest('created_at')
            ->paginate($request->integer('per_page', 15));

        return response()->json($logs);
    }
}
