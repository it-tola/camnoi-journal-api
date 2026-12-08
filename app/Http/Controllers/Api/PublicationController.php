<?php

namespace App\Http\Controllers\Api;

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
            ->with(['journal', 'discipline', 'tags'])
            ->where('slug', $slug)
            ->firstOrFail();

        return ApiResponse::success(new PublicationResource($publication));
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
