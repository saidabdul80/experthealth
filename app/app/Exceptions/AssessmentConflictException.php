<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class AssessmentConflictException extends ConflictHttpException implements ShouldntReport {}
