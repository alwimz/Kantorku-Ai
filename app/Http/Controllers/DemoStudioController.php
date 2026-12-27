<?php

namespace App\Http\Controllers;

use App\Services\ProjectDemoVideoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DemoStudioController extends Controller
{
    public function __construct(public ProjectDemoVideoService $demoService) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'targets' => $this->demoService->listAvailableTargets(),
            'demos' => $this->demoService->listDemos(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'target_key' => ['required', 'string', 'max:190'],
            'prompt_text' => ['nullable', 'string', 'max:300'],
            'hook_text' => ['nullable', 'string', 'max:120'],
            'cta_text' => ['nullable', 'string', 'max:120'],
            'voice_gender' => ['nullable', 'in:auto,male,female'],
            'tts_provider' => ['nullable', 'in:elevenlabs,edge_tts,auto'],
            'voice_character' => ['nullable', 'string', 'max:80'],
            'watermark_text' => ['nullable', 'string', 'max:80'],
            'duration' => ['nullable', 'integer', 'min:12', 'max:120'],
            'mode' => ['nullable', 'in:auto,combo,desktop,desktop_web,desktop_admin,mobile'],
        ]);

        try {
            $entry = $this->demoService->enqueueDemo($validated);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'demo' => $entry,
            'demos' => $this->demoService->listDemos(),
        ], 201);
    }

    public function stream(Request $request, string $demoId): BinaryFileResponse
    {
        $videoPath = $this->demoService->demoDir($demoId).'/demo-reel-9x16.mp4';
        abort_unless(File::isFile($videoPath), 404);

        if ($request->boolean('download')) {
            return response()->download($videoPath, "{$demoId}.mp4", [
                'Content-Type' => 'video/mp4',
            ]);
        }

        return response()->file($videoPath, [
            'Content-Type' => 'video/mp4',
        ]);
    }

    public function poster(string $demoId): BinaryFileResponse
    {
        $posterPath = $this->demoService->demoDir($demoId).'/demo-poster.png';
        abort_unless(File::isFile($posterPath), 404);

        return response()->file($posterPath, [
            'Content-Type' => 'image/png',
        ]);
    }

    public function destroy(string $demoId): JsonResponse
    {
        $this->demoService->deleteDemo($demoId);

        return response()->json([
            'demos' => $this->demoService->listDemos(),
        ]);
    }
}
