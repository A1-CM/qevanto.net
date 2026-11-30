<?php

namespace App\Http\Controllers;

use App\GroqSiteAssistant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssistantController extends Controller
{
    public function __invoke(Request $request, GroqSiteAssistant $assistant): JsonResponse
    {
        $validated = $request->validate(['message' => ['required', 'string', 'max:1000']]);

        return response()->json(['answer' => $assistant->answer($validated['message'])]);
    }
}
