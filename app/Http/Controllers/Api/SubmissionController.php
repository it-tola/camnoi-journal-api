<?php

namespace App\Http\Controllers\Api;

use App\Enums\FileKind;
use App\Enums\ReviewStatus;
use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Submission\StoreReviewRequest;
use App\Http\Requests\Submission\StoreSubmissionRequest;
use App\Http\Requests\Submission\UpdateSubmissionStatusRequest;
use App\Http\Resources\ReviewResource;
use App\Http\Resources\SubmissionResource;
use App\Models\Submission;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class SubmissionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Submission::query()->with(['journal', 'discipline', 'authors', 'files']);

        if (! $user->isEditorialStaff()) {
            $query->where('submitter_id', $user->id);
        }

        return ApiResponse::success(
            SubmissionResource::collection($query->latest()->paginate($request->integer('per_page', 15)))
        );
    }

    public function show(Request $request, Submission $submission): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            $submission->submitter_id === $user->id || $user->isEditorialStaff(),
            403,
            'You are not authorized to view this submission.'
        );

        return ApiResponse::success(
            new SubmissionResource($submission->load(['journal', 'discipline', 'authors', 'files', 'reviews']))
        );
    }

    public function store(StoreSubmissionRequest $request): JsonResponse
    {
        $user = $request->user();

        $submission = DB::transaction(function () use ($request, $user): Submission {
            $submission = Submission::create([
                'submitter_id' => $user->id,
                'journal_id' => $request->integer('journal_id'),
                'discipline_id' => $request->integer('discipline_id'),
                'conference_id' => $request->integer('conference_id') ?: null,
                'title' => $request->string('title')->toString(),
                'abstract' => $request->string('abstract')->toString(),
                'keywords' => $request->string('keywords')->toString(),
                'article_type' => $request->string('article_type')->toString(),
                'funding_declaration' => $request->string('funding_declaration')->toString(),
                'conflict_declaration' => $request->string('conflict_declaration')->toString(),
                'ethics_declaration' => $request->string('ethics_declaration')->toString(),
                'originality_confirmed' => $request->boolean('originality_confirmed'),
                'author_approval_confirmed' => $request->boolean('author_approval_confirmed'),
                'ethics_confirmed' => $request->boolean('ethics_confirmed'),
                'status' => SubmissionStatus::Submitted,
                'submitted_at' => now(),
            ]);

            $submission->authors()->create([
                'user_id' => $user->id,
                'full_name' => $request->string('author_name')->toString(),
                'email' => $request->string('author_email')->toString(),
                'institution' => $request->string('institution')->toString(),
                'department' => $request->string('department')->toString(),
                'orcid' => $request->input('orcid'),
                'is_corresponding' => true,
                'author_order' => 1,
            ]);

            foreach ($request->input('co_authors', []) as $index => $coAuthor) {
                $submission->authors()->create([
                    'full_name' => $coAuthor['full_name'],
                    'email' => $coAuthor['email'],
                    'institution' => $coAuthor['institution'],
                    'department' => $coAuthor['department'] ?? null,
                    'orcid' => $coAuthor['orcid'] ?? null,
                    'is_corresponding' => false,
                    'author_order' => $index + 2,
                ]);
            }

            $this->storeFile($submission, $request->file('manuscript'), FileKind::Manuscript);

            foreach ($request->file('supplementary', []) as $supplementaryFile) {
                $this->storeFile($submission, $supplementaryFile, FileKind::Supplementary);
            }

            return $submission;
        });

        return ApiResponse::success(
            new SubmissionResource($submission->load(['journal', 'discipline', 'authors', 'files'])),
            'Manuscript submitted successfully.',
            201,
        );
    }

    public function updateStatus(UpdateSubmissionStatusRequest $request, Submission $submission): JsonResponse
    {
        $submission->update([
            'status' => SubmissionStatus::from($request->string('status')->toString()),
        ]);

        return ApiResponse::success(
            new SubmissionResource($submission->fresh(['journal', 'discipline'])),
            'Submission status updated.'
        );
    }

    public function storeReview(StoreReviewRequest $request, Submission $submission): JsonResponse
    {
        $review = $submission->reviews()->updateOrCreate(
            ['reviewer_id' => $request->user()->id],
            [
                'status' => ReviewStatus::Completed,
                'recommendation' => $request->string('recommendation')->toString(),
                'comments_to_author' => $request->string('comments_to_author')->toString(),
                'confidential_notes' => $request->input('confidential_notes'),
                'completed_at' => now(),
            ]
        );

        return ApiResponse::success(new ReviewResource($review), 'Review submitted.', 201);
    }

    private function storeFile(Submission $submission, UploadedFile $file, FileKind $kind): void
    {
        $storageKey = $file->store("submissions/{$submission->paper_code}", 'local');

        $submission->files()->create([
            'file_kind' => $kind,
            'file_name' => $file->getClientOriginalName(),
            'storage_key' => $storageKey,
            'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
            'size_bytes' => $file->getSize() ?: 0,
        ]);
    }
}
