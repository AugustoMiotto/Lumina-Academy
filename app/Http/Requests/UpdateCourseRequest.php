<?php

declare(strict_types=1);

namespace App\Http\Requests;

class UpdateCourseRequest extends StoreCourseRequest
{
    // Herda autorização, normalização de is_synchronous/max_students e regras estritas de StoreCourseRequest.
}
