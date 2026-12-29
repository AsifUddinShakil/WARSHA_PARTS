<?php

namespace App\Http\Controllers;

use App\Services\ClaudeService;
use Illuminate\Http\Request;

class AiController extends Controller
{
    public function generate(Request $request, ClaudeService $claude)
    {
        $request->validate([
            'prompt' => 'required|string|max:2000',
        ]);

        $reply = $claude->ask(
            prompt: $request->input('prompt'),
            system: 'You are a helpful assistant. Keep answers concise.'
        );

        return response()->json([
            'reply' => $reply,
        ]);
    }
}
