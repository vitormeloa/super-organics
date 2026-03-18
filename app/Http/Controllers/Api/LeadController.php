<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use Illuminate\Http\JsonResponse;

class LeadController extends Controller
{
    public function index(): JsonResponse
    {
        $leads = Lead::query()
            ->with([
                'assignedUser:id,name,email',
                'latestNote:id,lead_id,user_id,note,created_at',
            ])
            ->withCount('notes')
            ->orderBy('id')
            ->paginate(50);

        return response()->json($leads);
    }
}
