<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Fee;
use App\Models\Payment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Support\BranchContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Admin + accounts: fees, payments and expenses. */
class FinanceController extends Controller
{
    public function fees(Request $request)
    {
        $fees = Fee::with(['student.schoolClass', 'student.section'])
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->query('class'), fn ($q, $v) => $q->whereHas('student', fn ($s) => $s->where('school_class_id', $v)))
            ->when($request->query('q'), fn ($q, $s) => $q->whereHas('student', fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('student_code', 'like', "%$s%")))
            ->latest('id')->paginate(20)->withQueryString();

        return view('finance.fees', [
            'fees' => $fees,
            'classes' => SchoolClass::ordered()->get(),
            'totals' => [
                'billed' => Fee::sum('amount'),
                'paid' => Fee::sum('paid'),
            ],
        ]);
    }

    public function feeForm()
    {
        return view('finance.fee-form', ['classes' => SchoolClass::ordered()->with('sections')->get(), 'students' => Student::active()->orderBy('name')->get(['id', 'name', 'student_code', 'school_class_id'])]);
    }

    public function feeStore(Request $request)
    {
        $data = $request->validate([
            'scope' => ['required', Rule::in(['student', 'class'])],
            'student_id' => 'required_if:scope,student|nullable|exists:students,id',
            'school_class_id' => 'required_if:scope,class|nullable|exists:school_classes,id',
            'section_id' => 'nullable|exists:sections,id',
            'title' => 'required|string|max:150',
            'amount' => 'required|numeric|min:1',
            'due_date' => 'nullable|date',
        ]);
        $students = $data['scope'] === 'student'
            ? Student::whereKey($data['student_id'])->get()
            : Student::active()->where('school_class_id', $data['school_class_id'])->when($data['section_id'] ?? null, fn ($q, $v) => $q->where('section_id', $v))->get();

        DB::transaction(function () use ($students, $data) {
            foreach ($students as $s) {
                Fee::create(['student_id' => $s->id, 'title' => $data['title'], 'amount' => $data['amount'], 'due_date' => $data['due_date'] ?? null]);
            }
        });

        return redirect()->route('app.fees.index')->with('ok', __(':n invoices created.', ['n' => n($students->count())]));
    }

    public function feeShow(Fee $fee)
    {
        return view('finance.fee-show', ['fee' => $fee->load(['student.schoolClass', 'student.section', 'student.guardian', 'payments.receiver'])]);
    }

    public function feeDestroy(Fee $fee)
    {
        $fee->delete();

        return redirect()->route('app.fees.index')->with('ok', __('Deleted.'));
    }

    public function pay(Request $request, Fee $fee)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:1',
            'method' => ['required', Rule::in(['cash', 'bkash', 'nagad', 'bank'])],
            'note' => 'nullable|string|max:200',
            'paid_on' => 'required|date|before_or_equal:today',
        ]);
        if ($data['amount'] > $fee->due()) {
            return back()->withErrors(['amount' => __('Amount is more than the due balance.')])->withInput();
        }
        DB::transaction(function () use ($fee, $data, $request) {
            $fee->payments()->create($data + ['received_by' => $request->user()->id]);
            $paid = (float) $fee->payments()->sum('amount');
            $fee->update(['paid' => $paid, 'status' => $paid >= $fee->amount ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid')]);
        });

        return back()->with('ok', __('Payment recorded.'));
    }

    public function receipt(Payment $payment)
    {
        return view('finance.receipt', ['payment' => $payment->load(['fee.student.schoolClass', 'receiver'])]);
    }

    // ---- expenses --------------------------------------------------------

    public function expenses(Request $request)
    {
        $month = $request->query('month', now()->format('Y-m'));
        $expenses = Expense::whereRaw("date_format(spent_on, '%Y-%m') = ?", [$month])->latest('spent_on')->latest('id')->get();

        return view('finance.expenses', ['expenses' => $expenses, 'month' => $month, 'income' => Payment::whereRaw("date_format(paid_on, '%Y-%m') = ?", [$month])->sum('amount')]);
    }

    public function expenseStore(Request $request)
    {
        $data = $request->validate([
            'branch_id' => [BranchContext::mustChoose() ? 'required' : 'nullable', 'exists:branches,id'],
            'title' => 'required|string|max:150',
            'category' => 'required|string|max:60',
            'amount' => 'required|numeric|min:1',
            'spent_on' => 'required|date',
            'note' => 'nullable|string|max:200',
        ]);
        if (! BranchContext::mustChoose()) {
            unset($data['branch_id']);
        }
        Expense::create($data + ['created_by' => $request->user()->id]);

        return back()->with('ok', __('Saved.'));
    }

    public function expenseDestroy(Expense $expense)
    {
        $expense->delete();

        return back()->with('ok', __('Deleted.'));
    }
}
