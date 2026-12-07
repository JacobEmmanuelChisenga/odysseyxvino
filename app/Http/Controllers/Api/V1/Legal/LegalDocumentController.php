<?php

namespace App\Http\Controllers\Api\V1\Legal;

use App\Http\Controllers\Controller;
use App\Services\Legal\LegalDocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LegalDocumentController extends Controller
{
    public function __construct(private readonly LegalDocumentService $legal) {}

    public function summary(): JsonResponse
    {
        return response()->json([
            'legal' => $this->legal->summary(),
        ]);
    }

    public function show(Request $request, string $document): JsonResponse
    {
        return response()->json([
            'document' => $this->legal->document($document),
        ]);
    }
}