<?php

namespace App\Services\Checks\Contracts;

use App\Domains\Platform\Models\Check;

interface CheckHandler
{
    /**
     * Run the check and return a standardized array:
     * [
     * 'success' => bool,
     * 'message' => string|null,
     * 'response_time' => float|null,
     * 'meta' => array|null
     * ]
     */
    public function handle(Check $check): array;
}
