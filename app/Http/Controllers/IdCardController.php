<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Models\Student;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;

class IdCardController extends Controller
{
    public function index(Request $request)
    {
        $classes = SchoolClass::ordered()->with('sections')->get();
        $students = $request->query('class')
            ? Student::active()->where('school_class_id', $request->query('class'))
                ->when($request->query('section'), fn ($q, $v) => $q->where('section_id', $v))
                ->with(['schoolClass', 'section'])->orderBy('roll')->orderBy('name')->get()
            : collect();

        return view('idcards.index', ['classes' => $classes, 'students' => $students]);
    }

    /** Print cards for the selected students (or one student for family accounts). */
    public function print(Request $request)
    {
        $ids = array_filter((array) $request->input('students', $request->query('students', [])));
        $students = Student::with(['schoolClass', 'section', 'guardian'])->whereIn('id', $ids)->orderBy('school_class_id')->orderBy('roll')->get();
        abort_if($students->isEmpty(), 404);

        return view('idcards.print', ['students' => $students, 'qr' => fn (Student $s) => $this->qr($s)]);
    }

    public function mine(Request $request)
    {
        $student = $request->user()->pickStudent($request->query('student'));
        abort_unless($student, 404);
        $student->load(['schoolClass', 'section', 'guardian']);

        return view('idcards.print', ['students' => collect([$student]), 'qr' => fn (Student $s) => $this->qr($s)]);
    }

    private function qr(Student $s): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle(120, 0), new SvgImageBackEnd));
        $svg = $writer->writeString($s->student_code.'|'.$s->name);

        return preg_replace('/^<\?xml.*?\?>\s*/', '', $svg);
    }
}
