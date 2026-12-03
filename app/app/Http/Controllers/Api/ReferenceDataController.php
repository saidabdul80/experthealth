<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DiseaseResource;
use App\Http\Resources\InvestigationResource;
use App\Http\Resources\SymptomResource;
use App\Models\Disease;
use App\Models\Investigation;
use App\Models\Symptom;
use Illuminate\Http\JsonResponse;

class ReferenceDataController extends Controller
{
    /**
     * Active catalogue entries for pickers.
     */
    public function __invoke(): JsonResponse
    {
        return response()->json(['data' => [
            'symptoms' => SymptomResource::collection(Symptom::query()->active()->orderBy('name')->get()),
            'diseases' => DiseaseResource::collection(Disease::query()->active()->orderBy('name')->get()),
            'investigations' => InvestigationResource::collection(Investigation::query()->active()->orderBy('name')->get()),
        ]]);
    }
}
