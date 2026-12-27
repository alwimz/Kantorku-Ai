<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProjectChatRequest;
use App\Jobs\RunProjectChatJob;
use App\Models\Project;
use App\Models\ProjectChatMessage;
use App\Services\AiModelSettingsService;
use App\Services\ProjectChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProjectChatController extends Controller
{
    public function index(Project $project): JsonResponse
    {
        return response()->json($this->buildPayload($project));
    }

    public function store(StoreProjectChatRequest $request, Project $project): JsonResponse
    {
        $hasActive = $project->chatMessages()
            ->where('role', 'assistant')
            ->whereIn('status', ['pending', 'running'])
            ->exists();

        if ($hasActive) {
            return response()->json([
                'message' => 'Asisten AI masih memeriksa proyek ini. Tunggu selesai atau klik Hentikan terlebih dahulu.',
            ], 409);
        }

        $workspacePath = (string) $project->workspace_path;
        if ($workspacePath === '' || ! File::isDirectory($workspacePath)) {
            return response()->json([
                'message' => 'Folder workspace proyek belum tersedia untuk diperiksa.',
            ], 422);
        }

        $savedAttachments = [];
        $uploadedFiles = $request->file('attachments', []);
        if (is_array($uploadedFiles) && $uploadedFiles !== []) {
            $attachDir = rtrim($workspacePath, '/').'/docs/chat-attachments';
            File::ensureDirectoryExists($attachDir);

            foreach ($uploadedFiles as $file) {
                if (! $file->isValid()) {
                    continue;
                }
                $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
                $baseName = Str::slug(pathinfo((string) $file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'lampiran';
                $storedName = now()->format('Ymd_His').'_'.Str::lower(Str::random(6))."_{$baseName}.{$ext}";
                $file->move($attachDir, $storedName);

                $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
                $savedAttachments[] = [
                    'name' => $file->getClientOriginalName(),
                    'stored_name' => $storedName,
                    'relative_path' => "docs/chat-attachments/{$storedName}",
                    'is_image' => $isImage,
                    'url' => route('projects.chat.attachment', [$project, $storedName], false),
                ];
            }
        }

        $userMsg = $project->chatMessages()->create([
            'role' => 'user',
            'status' => 'completed',
            'content' => trim((string) $request->validated('message')),
            'attachments_json' => $savedAttachments !== [] ? $savedAttachments : null,
        ]);

        $assistantMsg = $project->chatMessages()->create([
            'role' => 'assistant',
            'status' => 'pending',
            'content' => null,
            'model_used' => app(AiModelSettingsService::class)->activeModel(),
        ]);

        RunProjectChatJob::dispatch($project->id, $userMsg->id, $assistantMsg->id);

        return response()->json($this->buildPayload($project), 201);
    }

    public function stop(Project $project): JsonResponse
    {
        ProjectChatService::requestStop($project->id);

        $project->chatMessages()
            ->where('role', 'assistant')
            ->where('status', 'pending')
            ->update([
                'status' => 'failed',
                'error_message' => 'Dihentikan sebelum berjalan.',
                'content' => 'Pemeriksaan dihentikan oleh Bos Alwi.',
            ]);

        return response()->json($this->buildPayload($project));
    }

    public function destroy(Project $project): JsonResponse
    {
        ProjectChatService::requestStop($project->id);
        $project->chatMessages()->delete();

        return response()->json($this->buildPayload($project));
    }

    public function attachment(Request $request, Project $project, string $filename): BinaryFileResponse
    {
        $safeFilename = basename($filename);
        abort_if($safeFilename === '' || str_contains($safeFilename, '..'), 404);

        $fullPath = rtrim((string) $project->workspace_path, '/').'/docs/chat-attachments/'.$safeFilename;
        abort_unless(File::isFile($fullPath), 404);

        return response()->file($fullPath);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPayload(Project $project): array
    {
        $messages = $project->chatMessages()
            ->orderBy('id')
            ->limit(60)
            ->get()
            ->map(fn (ProjectChatMessage $m): array => [
                'id' => $m->id,
                'role' => $m->role,
                'status' => $m->status,
                'content' => $m->content,
                'attachments' => $m->attachments_json ?? [],
                'trace' => $m->trace_json ?? [],
                'model_used' => $m->model_used,
                'duration_ms' => $m->duration_ms,
                'error_message' => $m->error_message,
                'created_at_label' => $m->created_at?->diffForHumans(),
                'created_at_clock' => $m->created_at?->format('H:i'),
            ])
            ->values();

        $isRunning = $messages->contains(fn (array $m): bool => $m['role'] === 'assistant' && in_array($m['status'], ['pending', 'running'], true));

        return [
            'is_running' => $isRunning,
            'model_label' => app(AiModelSettingsService::class)->activeModelLabel(),
            'messages' => $messages,
            'chat_url' => route('projects.chat.index', $project, false),
            'store_url' => route('projects.chat.store', $project, false),
            'stop_url' => route('projects.chat.stop', $project, false),
            'clear_url' => route('projects.chat.clear', $project, false),
        ];
    }
}
