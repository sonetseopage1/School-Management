<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\ResultService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    /** Branch of the student being created (also given to the login and guardian accounts made with them). */
    private ?int $branchId = null;

    public function index(Request $request)
    {
        $students = Student::with(['schoolClass', 'section', 'guardian'])
            ->when($request->query('class'), fn ($q, $v) => $q->where('school_class_id', $v))
            ->when($request->query('section'), fn ($q, $v) => $q->where('section_id', $v))
            ->when($request->query('status', 'active'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->query('q'), fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('name_bn', 'like', "%$s%")->orWhere('student_code', 'like', "%$s%")))
            ->orderBy('school_class_id')->orderBy('section_id')->orderBy('roll')->orderBy('name')
            ->paginate(20)->withQueryString();

        return view('students.index', ['students' => $students, 'classes' => SchoolClass::ordered()->with('sections')->get()]);
    }

    public function show(Student $student)
    {
        $student->load(['schoolClass', 'section', 'guardian', 'remarks.teacher', 'promotions.fromClass', 'promotions.toClass']);
        $exams = Exam::where('school_class_id', $student->school_class_id)->where('is_published', true)->latest('published_at')->limit(3)->get();

        return view('students.show', [
            'student' => $student,
            'att' => $student->attendanceSummary(),
            'results' => $exams->map(fn ($e) => ResultService::forStudent($e, $student))->filter(),
            'fees' => $student->fees()->latest()->limit(5)->get(),
        ]);
    }

    public function create()
    {
        return view('students.form', $this->formData(new Student(['status' => 'active', 'gender' => 'male', 'admission_date' => now()])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $this->branchId = SchoolClass::findOrFail($data['school_class_id'])->branch_id;
        DB::transaction(function () use ($request, &$data) {
            $data['guardian_id'] = $this->resolveGuardian($request);
            $data['student_code'] = $this->nextCode();
            if ($request->hasFile('photo')) {
                $data['photo'] = store_upload($request->file('photo'), 'students');
            }
            if ($request->boolean('create_login')) {
                $data['user_id'] = $this->makeLogin($request, $data)->id;
            }
            Student::create($data);
        });

        return redirect()->route('app.students.index')->with('ok', __('Student added.'));
    }

    public function edit(Student $student)
    {
        return view('students.form', $this->formData($student));
    }

    public function update(Request $request, Student $student)
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($request, $student, &$data) {
            $data['guardian_id'] = $this->resolveGuardian($request) ?? $student->guardian_id;
            if ($request->hasFile('photo')) {
                delete_upload($student->photo);
                $data['photo'] = store_upload($request->file('photo'), 'students');
            }
            if ($request->boolean('create_login') && ! $student->user_id) {
                $data['user_id'] = $this->makeLogin($request, $data)->id;
            }
            $student->update($data);
            $this->updateLoginPhone($request, $student);
        });

        return redirect()->route('app.students.show', $student)->with('ok', __('Saved.'));
    }

    public function destroy(Student $student)
    {
        delete_upload($student->photo);
        $student->user?->delete();
        $student->delete();

        return redirect()->route('app.students.index')->with('ok', __('Deleted.'));
    }

    private function formData(Student $student): array
    {
        return [
            'student' => $student,
            'classes' => SchoolClass::ordered()->with('sections')->get(),
            'guardians' => User::where('role', 'guardian')->inMyBranches()->orderBy('name')->get(['id', 'name', 'phone']),
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'name_bn' => 'nullable|string|max:120',
            'school_class_id' => 'required|exists:school_classes,id',
            'section_id' => 'nullable|exists:sections,id',
            'roll' => 'nullable|integer|min:1',
            'dob' => 'nullable|date',
            'gender' => ['required', Rule::in(['male', 'female', 'other'])],
            'blood_group' => 'nullable|string|max:5',
            'address' => 'nullable|string|max:255',
            'admission_date' => 'nullable|date',
            'status' => ['required', Rule::in(['active', 'passed', 'left'])],
            'photo' => 'nullable|image|max:3072',
        ]);
        unset($data['photo']);

        return $data;
    }

    /** Use an existing guardian, or create a new guardian account from the form. */
    private function resolveGuardian(Request $request): ?int
    {
        if ($request->filled('guardian_id')) {
            return (int) $request->validate(['guardian_id' => 'exists:users,id'])['guardian_id'];
        }
        if ($request->filled('new_guardian_name')) {
            $g = $request->validate([
                'new_guardian_name' => 'required|string|max:120',
                'new_guardian_phone' => 'required|string|max:30|unique:users,phone',
                'new_guardian_email' => 'nullable|email|unique:users,email',
                'new_guardian_password' => 'nullable|string|min:6',
            ]);

            return User::create([
                'name' => $g['new_guardian_name'],
                'phone' => $g['new_guardian_phone'],
                'email' => $g['new_guardian_email'] ?? null,
                'password' => $g['new_guardian_password'] ?? '123456',
                'role' => 'guardian',
                'branch_id' => $this->branchId,
            ])->id;
        }

        return null;
    }

    /** The phone of the student's login is where the result SMS goes. */
    private function updateLoginPhone(Request $request, Student $student): void
    {
        $user = $student->user;
        if (! $user || ! $request->has('student_phone')) {
            return;
        }

        $phone = $request->validate([
            'student_phone' => ['nullable', 'string', 'max:30', Rule::unique('users', 'phone')->ignore($user->id)],
        ])['student_phone'];

        abort_if(blank($phone) && blank($user->email), 422, __('Provide an email or a phone number to log in.'));
        $user->update(['phone' => filled($phone) ? $phone : null]);
    }

    private function makeLogin(Request $request, array $data): User
    {
        $l = $request->validate([
            'login_email' => 'nullable|email|unique:users,email',
            'login_phone' => 'nullable|string|max:30|unique:users,phone',
            'login_password' => 'nullable|string|min:6',
        ]);
        abort_if(empty($l['login_email']) && empty($l['login_phone']), 422, __('Provide an email or a phone number to log in.'));

        return User::create([
            'name' => $data['name'],
            'name_bn' => $data['name_bn'] ?? null,
            'email' => $l['login_email'] ?? null,
            'phone' => $l['login_phone'] ?? null,
            'password' => $l['login_password'] ?? '123456',
            'role' => 'student',
            'branch_id' => $this->branchId,
        ]);
    }

    private function nextCode(): string
    {
        $year = config('school.academic_year');
        $seq = Student::withoutGlobalScopes()->where('student_code', 'like', "BF{$year}%")->count() + 1;
        do {
            $code = sprintf('BF%s%04d', $year, $seq++);
        } while (Student::withoutGlobalScopes()->where('student_code', $code)->exists());

        return $code;
    }
}
