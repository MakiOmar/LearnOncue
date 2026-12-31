<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessAcademicYearRolloverJob;
use App\Models\AcademicYearRollover;
use App\Services\AcademicYearService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AcademicYearController extends Controller
{
    use ApiResponse;

    public function __construct(private AcademicYearService $years)
    {
    }

    public function show()
    {
        return $this->successResponse([
            'current_academic_year' => $this->years->current(),
            'rollover' => AcademicYearRollover::query()->latest('id')->first(),
        ]);
    }

    public function startNext(Request $request)
    {
        $current = $this->years->current();
        if (! $current) {
            $validated = $request->validate([
                'academic_year' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            ]);
            if (! $this->years->isValid($validated['academic_year'])) {
                return $this->errorResponse(api_message('academic_year_must_be_yyyy_yyyy_with_consecutive_years'), 422);
            }
            $this->years->setCurrent($validated['academic_year']);

            return $this->successResponse(['current_academic_year' => $validated['academic_year']], api_message('academic_year_initialized'));
        }

        $next = $this->years->nextYear($current);
        $validated = $request->validate([
            'confirm' => 'required|accepted',
            'academic_year' => 'nullable|regex:/^\d{4}\/\d{4}$/',
        ]);

        if (! empty($validated['academic_year']) && $validated['academic_year'] !== $next) {
            return $this->errorResponse(api_message('academic_year_can_only_move_forward_to_the_next_year'), 422);
        }

        if (AcademicYearRollover::query()->whereIn('status', ['pending', 'running'])->exists()) {
            return $this->errorResponse(api_message('an_academic_year_rollover_is_already_running'), 409);
        }

        $rollover = DB::transaction(function () use ($current, $next) {
            AcademicYearRollover::query()->where('to_year', $next)->delete();
            $row = AcademicYearRollover::create([
                'from_year' => $current,
                'to_year' => $next,
                'status' => 'pending',
            ]);
            $this->years->setCurrent($next);

            return $row;
        });

        ProcessAcademicYearRolloverJob::dispatch($rollover->id)->afterCommit();

        return $this->successResponse([
            'current_academic_year' => $next,
            'rollover' => $rollover,
        ], api_message('academic_year_rollover_started'));
    }
}
