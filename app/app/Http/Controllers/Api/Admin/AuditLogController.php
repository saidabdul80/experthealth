<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuditLogResource;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AuditLogController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'area' => ['nullable', 'alpha_dash', 'max:40'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));

        return AuditLogResource::collection(AuditLog::query()
            ->with('actor')
            ->when($filters['area'] ?? null, fn (Builder $query, string $area): Builder => $query->whereLike('action', addcslashes($area, '%_\\').'.%'))
            ->when($filters['from'] ?? null, fn (Builder $query, string $from): Builder => $query->where('created_at', '>=', $from.' 00:00:00'))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to): Builder => $query->where('created_at', '<=', $to.' 23:59:59'))
            ->when($search !== '', fn (Builder $query): Builder => $query->where(function (Builder $inner) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $inner->whereLike('action', $like)
                    ->orWhereHas('actor', fn (Builder $actor): Builder => $actor->whereLike('name', $like));
            }))
            ->latest('id')
            ->paginate(20)
            ->withQueryString());
    }
}
