<?php

namespace App\Http\Controllers\Api;

use App\Enums\FileKind;
use App\Exceptions\ResourceNotFoundException;
use App\Http\Controllers\Controller;
use App\Http\Resources\DisciplineResource;
use App\Http\Resources\JournalResource;
use App\Http\Resources\PublicationResource;
use App\Models\Discipline;
use App\Models\Journal;
use App\Models\Publication;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PublicationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Publication::query()->with(['journal', 'discipline', 'tags']);

        if ($category = $request->query('category')) {
            $query->whereHas('discipline', fn($q) => $q->where('slug', $category)->orWhere('name', $category));
        }

        if ($journal = $request->query('journal')) {
            $query->whereHas('journal', fn($q) => $q->where('slug', $journal));
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('abstract', 'like', "%{$search}%")
                    ->orWhere('authors_display', 'like', "%{$search}%");
            });
        }

        if ($request->boolean('open_access')) {
            $query->where('open_access', true);
        }

        match ($request->query('sort')) {
            'popular' => $query->orderByDesc('citations_count'),
            default => $query->orderByDesc('published_on'),
        };

        $publications = $query->paginate($request->integer('per_page', 12));

        return ApiResponse::success([
            'items' => PublicationResource::collection($publications),
            'meta' => [
                'current_page' => $publications->currentPage(),
                'last_page' => $publications->lastPage(),
                'total' => $publications->total(),
            ],
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $publication = Publication::query()
            ->with(['journal', 'discipline', 'tags', 'submission.files'])
            ->where('slug', $slug)
            ->firstOrFail();

        return ApiResponse::success(new PublicationResource($publication));
    }

    public function pdf(string $slug): BinaryFileResponse
    {
        $publication = Publication::query()
            ->with('submission.files')
            ->where('slug', $slug)
            ->firstOrFail();

        $files = $publication->submission?->files ?? collect();
        $pdfFile = $files->firstWhere('file_kind', FileKind::CameraReady)
            ?? $files->firstWhere('file_kind', FileKind::Manuscript);

        if (! $pdfFile || ! Storage::disk('local')->exists($pdfFile->storage_key)) {
            throw new ResourceNotFoundException('Manuscript file not found.');
        }

        return response()->file(
            Storage::disk('local')->path($pdfFile->storage_key),
            [
                'Content-Type' => $pdfFile->mime_type ?: 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $pdfFile->file_name . '"',
            ]
        );
    }

    public function journals(): JsonResponse
    {
        return ApiResponse::success(
            JournalResource::collection(Journal::withCount('publications')->orderBy('name')->get())
        );
    }

    public function disciplines(): JsonResponse
    {
        return ApiResponse::success(DisciplineResource::collection(Discipline::orderBy('name')->get()));
    }
}
