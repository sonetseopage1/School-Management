<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudyResource;
use App\Models\StudyResourceCategory;
use App\Models\StudyResourceFile;
use App\Models\StudyResourceShare;
use App\Models\Subject;
use App\Models\User;
use App\Services\StudyResourceFileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** Admin side of Study Resources: create, edit, share and delete files, packages and categories. */
class StudyResourceAdminController extends Controller
{
    private const FILE_RULE = 'file|mimes:pdf,zip,jpg,jpeg,png,webp,gif,ppt,pptx|max:204800';

    public function index(Request $request): View
    {
        $resources = StudyResource::query()
            ->with(['category', 'schoolClass', 'subject'])
            ->withCount(['files', 'shares', 'items'])
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.$request->query('q').'%'))
            ->when($request->filled('category'), fn ($q) => $q->where('study_resource_category_id', $request->query('category')))
            ->when($request->filled('class'), fn ($q) => $q->where('school_class_id', $request->query('class')))
            ->when($request->query('type') === 'package', fn ($q) => $q->where('is_package', true))
            ->when($request->query('type') === 'file', fn ($q) => $q->where('is_package', false))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('resources.admin.index', [
            'resources' => $resources,
            'categories' => StudyResourceCategory::orderBy('sort_order')->orderBy('name')->get(),
            'classes' => SchoolClass::ordered()->get(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new StudyResource(['preview_pages' => 3, 'is_active' => true]));
    }

    public function edit(StudyResource $resource): View
    {
        return $this->form($resource->load(['files', 'items']));
    }

    private function form(StudyResource $resource): View
    {
        return view('resources.admin.form', [
            'resource' => $resource,
            'categories' => StudyResourceCategory::orderBy('sort_order')->orderBy('name')->get(),
            'classes' => SchoolClass::ordered()->get(),
            'subjects' => Subject::orderBy('name')->get(),
            'bundleChoices' => StudyResource::where('is_package', false)
                ->when($resource->exists, fn ($q) => $q->whereKeyNot($resource->id))
                ->orderBy('title')->get(['id', 'title']),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(Request $request, bool $creating): array
    {
        $package = $request->boolean('is_package');

        return [
            'title' => 'required|string|max:191',
            'description' => 'nullable|string|max:5000',
            'study_resource_category_id' => 'nullable|exists:study_resource_categories,id',
            'school_class_id' => 'nullable|exists:school_classes,id',
            'subject_id' => 'nullable|exists:subjects,id',
            'is_package' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'preview_pages' => 'nullable|integer|min:1|max:10',
            'files' => [$creating && ! $package ? 'required' : 'nullable', 'array', 'max:20'],
            'files.*' => self::FILE_RULE,
            'new_group' => 'nullable|string|max:191',
            'file_titles' => 'nullable|array',
            'file_titles.*' => 'nullable|string|max:191',
            'file_groups' => 'nullable|array',
            'file_groups.*' => 'nullable|string|max:191',
            'file_order' => 'nullable|array',
            'file_order.*' => 'nullable|integer|min:0|max:999',
            'remove_files' => 'nullable|array',
            'remove_files.*' => 'integer',
            'items' => [$package ? 'required' : 'nullable', 'array', $package ? 'min:2' : 'max:0'],
            'items.*' => 'integer|exists:study_resources,id',
            'cover' => 'nullable|image|max:4096',
            'demo_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:30720',
            'remove_demo' => 'nullable|boolean',
        ];
    }

    public function store(Request $request, StudyResourceFileService $service): RedirectResponse
    {
        $data = $request->validate($this->rules($request, true));

        $resource = new StudyResource($this->attributes($data, $request));
        $resource->created_by = $request->user()->id;
        $this->applyPublicAssets($request, $resource);
        $resource->save();

        $demoOk = $this->saveFiles($request, $resource, $service, $data);
        $this->syncItems($resource, $data);
        $resource->save();

        $redirect = redirect()->route('app.resources.share', $resource)->with('ok', __('Resource saved. Now choose who can see it.'));

        return $demoOk ? $redirect : $redirect->with('warn', __('Saved, but the demo could not be generated automatically. Upload a demo file on the edit page.'));
    }

    public function update(Request $request, StudyResource $resource, StudyResourceFileService $service): RedirectResponse
    {
        $data = $request->validate($this->rules($request, false));

        $resource->fill($this->attributes($data, $request));
        $this->applyPublicAssets($request, $resource);
        $resource->save();

        $this->updateExistingFiles($request, $resource, $data);
        $demoOk = $this->saveFiles($request, $resource, $service, $data);
        $this->syncItems($resource, $data);
        $resource->save();

        $redirect = redirect()->route('app.resources.manage')->with('ok', __('Resource updated.'));

        return $demoOk ? $redirect : $redirect->with('warn', __('Saved, but the demo could not be generated automatically. Upload a demo file on the edit page.'));
    }

    public function destroy(StudyResource $resource): RedirectResponse
    {
        $resource->deleteFiles();
        $resource->delete();

        return redirect()->route('app.resources.manage')->with('ok', __('Resource deleted.'));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data, Request $request): array
    {
        return [
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'study_resource_category_id' => $data['study_resource_category_id'] ?? null,
            'school_class_id' => $data['school_class_id'] ?? null,
            'subject_id' => $data['subject_id'] ?? null,
            'is_package' => $request->boolean('is_package'),
            'is_active' => $request->boolean('is_active'),
            'preview_pages' => $data['preview_pages'] ?? 3,
        ];
    }

    /** Cover and a hand-made demo (which stops the automatic demo from being rebuilt). */
    private function applyPublicAssets(Request $request, StudyResource $resource): void
    {
        if ($request->hasFile('cover')) {
            delete_upload($resource->cover_path);
            $resource->cover_path = store_upload($request->file('cover'), 'study/covers');
        }

        if ($request->hasFile('demo_file')) {
            delete_upload($resource->demo_path);
            $resource->demo_path = store_upload($request->file('demo_file'), 'study/demos');
            $resource->demo_is_custom = true;
        } elseif ($request->boolean('remove_demo') && $resource->demo_is_custom) {
            delete_upload($resource->demo_path);
            $resource->demo_path = null;
            $resource->demo_is_custom = false;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function updateExistingFiles(Request $request, StudyResource $resource, array $data): void
    {
        foreach ($data['remove_files'] ?? [] as $id) {
            $file = $resource->files()->find($id);
            $file?->deleteStored();
            $file?->delete();
        }

        foreach ($resource->files()->get() as $file) {
            $title = trim((string) ($data['file_titles'][$file->id] ?? ''));
            $file->update([
                'title' => $title !== '' ? $title : $file->title,
                'group_name' => trim((string) ($data['file_groups'][$file->id] ?? '')) ?: null,
                'sort_order' => (int) ($data['file_order'][$file->id] ?? $file->sort_order),
            ]);
        }
    }

    /**
     * Stores new uploads, refreshes the demo from the first file and returns false if the demo failed.
     *
     * @param  array<string, mixed>  $data
     */
    private function saveFiles(Request $request, StudyResource $resource, StudyResourceFileService $service, array $data): bool
    {
        $order = (int) $resource->files()->max('sort_order');
        $group = trim((string) ($data['new_group'] ?? '')) ?: null;

        foreach ((array) $request->file('files') as $upload) {
            /** @var UploadedFile $upload */
            $type = StudyResource::typeFromExtension($upload->getClientOriginalExtension());
            if (! $type) {
                continue;
            }

            $stored = $service->storePrivate($upload);
            $resource->files()->create($stored + [
                'title' => pathinfo($upload->getClientOriginalName(), PATHINFO_FILENAME) ?: 'File',
                'group_name' => $group,
                'file_type' => $type,
                'total_pages' => $service->pageCount($type, $stored['file_path']),
                'sort_order' => ++$order,
            ]);
        }

        $resource->syncFromFiles();
        $first = $resource->files()->first();
        $ok = $service->buildDemo($resource, $first?->file_path, $first?->file_type);
        $resource->save();

        return $ok || ! $first;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncItems(StudyResource $resource, array $data): void
    {
        if (! $resource->is_package) {
            $resource->items()->detach();

            return;
        }

        $sync = [];
        foreach (array_values(array_unique(array_map('intval', $data['items'] ?? []))) as $position => $id) {
            if ($id !== $resource->id) {
                $sync[$id] = ['sort_order' => $position];
            }
        }
        $resource->items()->sync($sync);
    }

    /* ------------------------------------------------------------- sharing */

    public function share(StudyResource $resource): View
    {
        return view('resources.admin.share', [
            'resource' => $resource->load(['shares.schoolClass', 'shares.section', 'shares.student', 'shares.user']),
            'classes' => SchoolClass::ordered()->with('sections')->get(),
            'students' => Student::with(['schoolClass', 'section'])->orderBy('school_class_id')->orderBy('roll')->get(),
            'teachers' => User::where('role', 'teacher')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function shareStore(Request $request, StudyResource $resource): RedirectResponse
    {
        $request->validate([
            'scope' => 'required|in:'.implode(',', StudyResourceShare::SCOPES),
            'class_targets' => 'required_if:scope,class|array',
            'class_targets.*' => ['regex:/^\d+:\d+$/'],
            'student_ids' => 'required_if:scope,student|array',
            'student_ids.*' => 'integer|exists:students,id',
            'teacher_ids' => 'required_if:scope,teacher|array',
            'teacher_ids.*' => 'integer|exists:users,id',
        ]);

        $targets = match ($request->input('scope')) {
            'class' => collect($request->input('class_targets'))->map(function (string $pair): array {
                [$class, $section] = array_map('intval', explode(':', $pair));

                return ['school_class_id' => $class, 'section_id' => $section ?: null];
            }),
            'student' => collect($request->input('student_ids'))->map(fn ($id) => ['student_id' => (int) $id]),
            'teacher' => User::whereIn('id', $request->input('teacher_ids'))->where('role', 'teacher')->pluck('id')->map(fn ($id) => ['user_id' => $id]),
            default => collect([[]]),
        };

        $added = 0;
        DB::transaction(function () use ($resource, $request, $targets, &$added): void {
            foreach ($targets as $target) {
                $share = $resource->shares()->firstOrCreate(['scope' => $request->input('scope')] + $target);
                $added += $share->wasRecentlyCreated ? 1 : 0;
            }
        });

        return redirect()->route('app.resources.share', $resource)
            ->with('ok', $added ? __(':n shared.', ['n' => n($added)]) : __('Already shared with them.'));
    }

    public function shareDestroy(StudyResource $resource, StudyResourceShare $share): RedirectResponse
    {
        abort_unless($share->study_resource_id === $resource->id, 404);
        $share->delete();

        return redirect()->route('app.resources.share', $resource)->with('ok', __('Access removed.'));
    }

    /** Admin looks at the stored file in the browser. */
    public function source(StudyResource $resource, StudyResourceFile $file)
    {
        abort_unless($file->study_resource_id === $resource->id && Storage::disk('study')->exists($file->file_path), 404);

        return Storage::disk('study')->response($file->file_path, $file->file_name, ['Cache-Control' => 'private, no-store'], 'inline');
    }

    /* ---------------------------------------------------------- categories */

    public function categories(): View
    {
        return view('resources.admin.categories', [
            'categories' => StudyResourceCategory::withCount('resources')->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function categoryStore(Request $request): RedirectResponse
    {
        $data = $this->categoryData($request);
        if (! $request->filled('sort_order')) {
            $data['sort_order'] = (int) StudyResourceCategory::max('sort_order') + 1;
        }
        StudyResourceCategory::create($data);

        return redirect()->route('app.resources.categories')->with('ok', __('Category added.'));
    }

    public function categoryUpdate(Request $request, StudyResourceCategory $category): RedirectResponse
    {
        $category->update($this->categoryData($request));

        return redirect()->route('app.resources.categories')->with('ok', __('Category updated.'));
    }

    public function categoryDestroy(StudyResourceCategory $category): RedirectResponse
    {
        $category->delete();

        return redirect()->route('app.resources.categories')->with('ok', __('Category deleted. Its resources are kept without a category.'));
    }

    /**
     * @return array{name: string, name_bn: ?string, sort_order: int, is_active: bool}
     */
    private function categoryData(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'name_bn' => 'nullable|string|max:120',
            'sort_order' => 'nullable|integer|min:0|max:9999',
        ]);

        return [
            'name' => $data['name'],
            'name_bn' => $data['name_bn'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
