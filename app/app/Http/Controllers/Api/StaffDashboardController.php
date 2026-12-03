<?php

namespace App\Http\Controllers\Api;

use App\Enums\ConsultationStatus;
use App\Enums\Urgency;
use App\Http\Controllers\Controller;
use App\Http\Resources\ConsultationListResource;
use App\Models\Consultation;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StaffDashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Consultation::class);

        $facilityId = $request->user()->facility_id;
        $consultations = fn (): Builder => Consultation::query()->where('facility_id', $facilityId);
        $open = fn (): Builder => $consultations()->where('status', '!=', ConsultationStatus::Completed);
        $relations = ['patient', 'staff', 'latestAssessment', 'currentDiagnosis'];

        return response()->json(['data' => [
            'counts' => [
                'patients' => Patient::query()->where('facility_id', $facilityId)->count(),
                'open' => $open()->count(),
                'awaiting_review' => $consultations()->where('status', ConsultationStatus::AwaitingReview)->count(),
                'completed_this_week' => $consultations()
                    ->where('status', ConsultationStatus::Completed)
                    ->where('completed_at', '>=', now()->startOfWeek())
                    ->count(),
            ],
            'urgent' => ConsultationListResource::collection($open()
                ->whereHas('latestAssessment', fn (Builder $query): Builder => $query->whereIn('urgency', [Urgency::EmergencyReview, Urgency::PromptReview]))
                ->with($relations)
                ->latest('id')
                ->limit(50)
                ->get()
                ->sortByDesc(fn (Consultation $consultation): int => $consultation->latestAssessment?->urgency->rank() ?? 0)
                ->take(5)
                ->values()),
            'awaiting_review' => ConsultationListResource::collection($consultations()
                ->where('status', ConsultationStatus::AwaitingReview)
                ->with($relations)
                ->oldest('id')
                ->limit(5)
                ->get()),
            'recent' => ConsultationListResource::collection($consultations()
                ->where('staff_id', $request->user()->id)
                ->with($relations)
                ->latest('id')
                ->limit(6)
                ->get()),
        ]]);
    }
}
