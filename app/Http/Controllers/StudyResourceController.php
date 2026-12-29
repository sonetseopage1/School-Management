<?php

namespace App\Http\Controllers;

use App\Models\StudyResource;
use App\Models\StudyResourceCategory;
use App\Models\StudyResourceFile;
use App\Models\User;
use App\Services\StudyResourceFileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** What teachers, students and guardians (and the admin) can open from their portal. */
class StudyResourceController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $student = $user->hasRole('guardian', 'student') ? $user->pickStudent($request->query('student')) : null;
        $viewers = $student ? collect([$student]) : $user->familyStudents();

        $query = $user->hasRole('admin')
            ? StudyResource::query()->manageableBy($user)
            : StudyResource::query()->accessibleBy($user, $viewers);

        $resources = $query
            ->with(['category', 'subject', 'schoolClass'])
            ->withCount(['files', 'items'])
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.$request->query('q').'%'))
            ->when($request->filled('category'), fn ($q) => $q->where('study_resource_category_id', $request->query('category')))
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('resources.index', [
            'resources' => $resources,
            'categories' => StudyResourceCategory::visibleTo($user)->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'student' => $student,
            'students' => $user->familyStudents(),
        ]);
    }

    public function show(Request $request, StudyResource $resource, StudyResourceFileService $service): View
    {
        $this->authorizeOpen($request, $resource);

        $resource->load(['category', 'subject', 'schoolClass', 'files']);
        $items = collect();
        if ($resource->is_package) {
            $items = $resource->items()->where('is_active', true)->with(['files', 'category'])->get();
        }

        $entries = [];
        foreach ($resource->files->where('file_type', 'zip') as $zip) {
            $entries[$zip->id] = $service->zipEntries(Storage::disk('study')->path($zip->file_path));
        }

        return view('resources.show', ['resource' => $resource, 'items' => $items, 'zipEntries' => $entries]);
    }

    /** Opens the file in the browser (PDF / image) for someone who has access. */
    public function view(Request $request, StudyResource $resource, StudyResourceFile $file): StreamedResponse
    {
        $this->authorizeFile($request, $resource, $file);

        return Storage::disk('study')->response($file->file_path, $file->file_name, ['Cache-Control' => 'private, no-store'], 'inline');
    }

    public function download(Request $request, StudyResource $resource, StudyResourceFile $file): BinaryFileResponse
    {
        $this->authorizeFile($request, $resource, $file);

        if (! $request->user()->hasRole('admin')) {
            $resource->increment('downloads');
        }

        return response()->download(Storage::disk('study')->path($file->file_path), $file->file_name);
    }

    /** A 10-minute signed link for one file, used by the phone app to open it outside the web view. */
    public function link(Request $request, StudyResource $resource, StudyResourceFile $file): JsonResponse
    {
        $this->authorizeFile($request, $resource, $file);
        $mode = $request->query('mode') === 'download' ? 'download' : 'view';

        return response()->json(['url' => URL::temporarySignedRoute('resources.file.signed', now()->addMinutes(10), [
            'resource' => $resource->id, 'file' => $file->id, 'mode' => $mode, 'u' => $request->user()->id,
        ])]);
    }

    public function signed(Request $request, StudyResource $resource, StudyResourceFile $file, string $mode): StreamedResponse|BinaryFileResponse
    {
        $user = User::findOrFail((int) $request->query('u'));
        abort_unless($file->study_resource_id === $resource->id && StudyResource::canOpen($resource, $user), 403);
        abort_unless(Storage::disk('study')->exists($file->file_path), 404);

        if ($mode === 'download') {
            if (! $user->hasRole('admin')) {
                $resource->increment('downloads');
            }

            return response()->download(Storage::disk('study')->path($file->file_path), $file->file_name);
        }

        return Storage::disk('study')->response($file->file_path, $file->file_name, ['Cache-Control' => 'private, no-store'], 'inline');
    }

    private function authorizeOpen(Request $request, StudyResource $resource): void
    {
        abort_unless(StudyResource::canOpen($resource, $request->user()), 403);
    }

    private function authorizeFile(Request $request, StudyResource $resource, StudyResourceFile $file): void
    {
        abort_unless($file->study_resource_id === $resource->id, 404);
        $this->authorizeOpen($request, $resource);
        abort_unless(Storage::disk('study')->exists($file->file_path), 404);
    }
}
