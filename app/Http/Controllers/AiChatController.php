<?php

namespace App\Http\Controllers;

use App\Support\InventoryChatHelper;
use App\Support\SystemSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiChatController extends Controller
{
    public function kirim(Request $request): JsonResponse
    {
        if (! SystemSettings::featureEnabled('ai_chat_enabled') || ! $request->user()?->hasPermission('ai_chat.use')) {
            return response()->json([
                'message' => 'Fitur AI Chat sedang dinonaktifkan.',
            ], 403);
        }

        $validated = $request->validate([
            'pesan' => ['required', 'string', 'max:2000'],
        ]);

        return response()->json([
            'jawaban' => InventoryChatHelper::jawab($validated['pesan']),
        ]);
    }
}
