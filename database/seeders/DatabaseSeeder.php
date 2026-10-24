<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\Expense;
use App\Models\Faq;
use App\Models\Fee;
use App\Models\GalleryItem;
use App\Models\Inquiry;
use App\Models\Mark;
use App\Models\Message;
use App\Models\Note;
use App\Models\Notice;
use App\Models\Opinion;
use App\Models\Payment;
use App\Models\Question;
use App\Models\Remark;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeacherProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    private function img(string $id, int $w = 600): string
    {
        return "https://images.unsplash.com/{$id}?auto=format&fit=crop&w={$w}&q=80";
    }

    public function run(): void
    {
        mt_srand(2026);

        // ---------------------------------------------------------- staff
        $admin = User::create(['name' => 'School Admin', 'name_bn' => 'স্কুল অ্যাডমিন', 'email' => 'admin@school.test', 'phone' => '01700000001', 'password' => 'password', 'role' => 'admin']);
        User::create(['name' => 'Rahim Uddin', 'name_bn' => 'রহিম উদ্দিন', 'email' => 'accounts@school.test', 'phone' => '01700000002', 'password' => 'password', 'role' => 'accounts']);

        $teacherData = [
            ['Ms. Sarah Ahmed', 'ম্যাডাম সারাহ আহমেদ', 'teacher@school.test', '01700000003', 'photo-1580489944761-15a19d654956', 'Head Teacher', 'প্রধান শিক্ষক', 'M.Ed.', 'এম.এড.', 'Academic Leadership', 'শিক্ষা পরিচালনা', 12],
            ['Mr. Arif Hasan', 'জনাব আরিফ হাসান', 'arif@school.test', '01700000004', 'photo-1500648767791-00dcc994a43e', 'Mathematics Teacher', 'গণিত শিক্ষক', 'B.Sc.', 'বি.এসসি.', 'Math & Science', 'গণিত ও বিজ্ঞান', 8],
            ['Ms. Nabila Rahman', 'ম্যাডাম নাবিলা রহমান', 'nabila@school.test', '01700000005', 'photo-1551836022-d5d88e9218df', 'English Teacher', 'ইংরেজি শিক্ষক', 'M.A. in English', 'ইংরেজিতে এম.এ.', 'Language & Literature', 'ভাষা ও সাহিত্য', 7],
            ['Ms. Tania Islam', 'ম্যাডাম তানিয়া ইসলাম', 'tania@school.test', '01700000006', 'photo-1544005313-94ddf0286df2', 'Art & Creativity Teacher', 'চারুকলা শিক্ষক', 'BFA', 'চারুকলায় স্নাতক', 'Art & Activities', 'শিল্প ও কার্যক্রম', 5],
        ];
        $teachers = [];
        foreach ($teacherData as $i => [$name, $bn, $email, $phone, $photo, $des, $desBn, $q, $qBn, $sp, $spBn, $exp]) {
            $u = User::create(['name' => $name, 'name_bn' => $bn, 'email' => $email, 'phone' => $phone, 'password' => 'password', 'role' => 'teacher', 'avatar' => $this->img($photo)]);
            TeacherProfile::create([
                'user_id' => $u->id, 'designation' => $des, 'designation_bn' => $desBn, 'qualification' => $q, 'qualification_bn' => $qBn,
                'specialty' => $sp, 'specialty_bn' => $spBn, 'experience_years' => $exp, 'sort_order' => $i,
                'bio' => "{$name} brings {$exp} years of experience and a warm, patient teaching style.",
                'bio_bn' => "{$bn} {$exp} বছরের অভিজ্ঞতা ও আন্তরিক শিক্ষাদানের মাধ্যমে শিশুদের পাশে থাকেন।",
            ]);
            $teachers[] = $u;
        }

        // ---------------------------------------------------------- classes
        $classDefs = [['Play', 'প্লে', 1], ['Nursery', 'নার্সারি', 2], ['KG', 'কেজি', 3], ['Class One', 'প্রথম শ্রেণি', 4], ['Class Two', 'দ্বিতীয় শ্রেণি', 5], ['Class Three', 'তৃতীয় শ্রেণি', 6]];
        $classes = [];
        foreach ($classDefs as $k => [$en, $bn, $lvl]) {
            $c = SchoolClass::create(['name' => $en, 'name_bn' => $bn, 'level' => $lvl]);
            $secNames = $lvl >= 4 ? ['A', 'B'] : ['A'];
            foreach ($secNames as $j => $sn) {
                Section::create(['school_class_id' => $c->id, 'name' => $sn, 'capacity' => 35, 'class_teacher_id' => $teachers[($k + $j) % 4]->id]);
            }
            foreach ([['Bangla', 'বাংলা', 'BAN'], ['English', 'ইংরেজি', 'ENG'], ['Mathematics', 'গণিত', 'MAT'], ['Science', 'বিজ্ঞান', 'SCI'], ['Social Studies', 'সমাজ', 'SOC']] as [$sn, $sb, $code]) {
                Subject::create(['school_class_id' => $c->id, 'name' => $sn, 'name_bn' => $sb, 'code' => $code.$lvl, 'full_marks' => 100, 'pass_marks' => 33]);
            }
            $classes[$en] = $c;
        }

        // ---------------------------------------------------------- guardians + students
        $boys = [['Aarav Rahman', 'আরাভ রহমান'], ['Ayaan Hossain', 'আয়ান হোসেন'], ['Rafi Ahmed', 'রাফি আহমেদ'], ['Tahsin Khan', 'তাহসিন খান'], ['Imran Sheikh', 'ইমরান শেখ'], ['Nafis Karim', 'নাফিস করিম'], ['Zayan Chowdhury', 'জায়ান চৌধুরী'], ['Fahim Islam', 'ফাহিম ইসলাম'], ['Siam Mahmud', 'সিয়াম মাহমুদ'], ['Arman Hasan', 'আরমান হাসান'], ['Rayhan Ali', 'রায়হান আলী'], ['Mahir Faisal', 'মাহির ফয়সাল']];
        $girls = [['Anika Tabassum', 'অনিকা তাবাসসুম'], ['Mim Akter', 'মিম আক্তার'], ['Sadia Rahman', 'সাদিয়া রহমান'], ['Nusrat Jahan', 'নুসরাত জাহান'], ['Priya Das', 'প্রিয়া দাস'], ['Tasnim Sultana', 'তাসনিম সুলতানা'], ['Ishrat Jahan', 'ইশরাত জাহান'], ['Maisha Noor', 'মাইশা নূর'], ['Riya Sen', 'রিয়া সেন'], ['Samia Haque', 'সামিয়া হক'], ['Labiba Khanam', 'লাবিবা খানম'], ['Farhana Yesmin', 'ফারহানা ইয়াসমিন']];
        $guardianNames = [['Mr. Imran Hossain', 'জনাব ইমরান হোসেন'], ['Mrs. Farzana Akter', 'মিসেস ফারজানা আক্তার'], ['Mrs. Nusrat Jahan', 'মিসেস নুসরাত জাহান'], ['Mr. Kamal Uddin', 'জনাব কামাল উদ্দিন'], ['Mr. Salim Reza', 'জনাব সেলিম রেজা'], ['Mrs. Rina Das', 'মিসেস রিনা দাস'], ['Mr. Jahid Karim', 'জনাব জাহিদ করিম'], ['Mrs. Shirin Sultana', 'মিসেস শিরিন সুলতানা']];

        $guardians = [];
        foreach ($guardianNames as $i => [$gn, $gb]) {
            $guardians[] = User::create([
                'name' => $gn, 'name_bn' => $gb, 'role' => 'guardian', 'password' => 'password',
                'email' => $i === 0 ? 'guardian@school.test' : null, 'phone' => '0180000'.str_pad($i + 1, 4, '0', STR_PAD_LEFT),
            ]);
        }

        $students = [];
        $seq = 1;
        $bi = 0;
        $gi = 0;
        $plan = ['Class One' => [6, 6], 'Class Two' => [6, 5], 'Class Three' => [5, 0], 'KG' => [4], 'Nursery' => [3], 'Play' => [3]];
        foreach ($plan as $className => $counts) {
            $c = $classes[$className];
            foreach ($c->sections()->get() as $si => $section) {
                $n = $counts[$si] ?? 0;
                for ($r = 1; $r <= $n; $r++) {
                    $isBoy = ($r + $si) % 2 === 1;
                    $pair = $isBoy ? $boys[$bi++ % count($boys)] : $girls[$gi++ % count($girls)];
                    $guardian = $guardians[($seq - 1) % count($guardians)];
                    $students[] = Student::create([
                        'guardian_id' => $guardian->id, 'school_class_id' => $c->id, 'section_id' => $section->id,
                        'student_code' => sprintf('LS%s%04d', config('school.academic_year'), $seq), 'name' => $pair[0], 'name_bn' => $pair[1],
                        'roll' => $r, 'dob' => Carbon::now()->subYears(3 + $c->level)->subDays(mt_rand(0, 300)),
                        'gender' => $isBoy ? 'male' : 'female', 'blood_group' => ['A+', 'B+', 'O+', 'AB+', 'O-'][mt_rand(0, 4)],
                        'address' => 'Dhaka, Bangladesh', 'admission_date' => Carbon::now()->subYears(1)->startOfYear(), 'status' => 'active',
                    ]);
                    $seq++;
                }
            }
        }
        // demo student login: first student of Class One
        $demo = collect($students)->first(fn ($s) => $s->school_class_id === $classes['Class One']->id);
        $demoUser = User::create(['name' => $demo->name, 'name_bn' => $demo->name_bn, 'email' => 'student@school.test', 'phone' => '01900000001', 'password' => 'password', 'role' => 'student']);
        $demo->update(['user_id' => $demoUser->id, 'guardian_id' => $guardians[0]->id]);
        // make demo guardian have two children in different classes
        $second = collect($students)->first(fn ($s) => $s->school_class_id === $classes['Class Three']->id);
        $second->update(['guardian_id' => $guardians[0]->id]);

        // ---------------------------------------------------------- attendance (last ~4 weeks)
        $days = collect();
        for ($d = 0; $d < 30; $d++) {
            $date = today()->subDays($d);
            if (! in_array($date->dayOfWeek, [Carbon::FRIDAY, Carbon::SATURDAY])) {
                $days->push($date);
            }
        }
        foreach ($students as $s) {
            $rate = mt_rand(78, 98);
            foreach ($days as $date) {
                $roll = mt_rand(1, 100);
                $status = $roll <= $rate ? ($roll > $rate - 4 ? 'late' : 'present') : ($roll > 98 ? 'leave' : 'absent');
                Attendance::create(['student_id' => $s->id, 'school_class_id' => $s->school_class_id, 'section_id' => $s->section_id, 'date' => $date, 'status' => $status, 'marked_by' => $teachers[0]->id]);
            }
        }

        // ---------------------------------------------------------- exams & marks
        $this->makeExam($classes['Class One'], 'Half Yearly Exam', 'অর্ধবার্ষিক পরীক্ষা', Carbon::now()->subMonths(2), true);
        $this->makeExam($classes['Class Two'], 'Half Yearly Exam', 'অর্ধবার্ষিক পরীক্ষা', Carbon::now()->subMonths(2), true);
        $this->makeExam($classes['Class Three'], 'Half Yearly Exam', 'অর্ধবার্ষিক পরীক্ষা', Carbon::now()->subMonths(2), true);
        $annual = $this->makeExam($classes['Class One'], 'Annual Examination', 'বার্ষিক পরীক্ষা', Carbon::now()->addDays(20), false, false);

        // ---------------------------------------------------------- question bank
        $this->seedQuestions($classes, $teachers[0]);

        // ---------------------------------------------------------- notices
        $notices = [
            ['Annual Examination Schedule', 'বার্ষিক পরীক্ষার সময়সূচি', 'Please check the exam routine and prepare accordingly. The annual exam begins soon; all students must bring their admit cards.', 'পরীক্ষার রুটিন দেখে প্রস্তুতি নেওয়ার অনুরোধ করা হচ্ছে। বার্ষিক পরীক্ষা শীঘ্রই শুরু হবে; সকল শিক্ষার্থী প্রবেশপত্র সঙ্গে আনবে।', 'exam', true, true, 'all'],
            ['Annual Sports Day', 'বার্ষিক ক্রীড়া দিবস', 'Get ready for a fun-filled day of games and activities! Parents are warmly invited.', 'খেলাধুলা ও আনন্দে ভরা একটি দিনের জন্য প্রস্তুত হও! অভিভাবকদের আন্তরিক আমন্ত্রণ।', 'event', true, false, 'all'],
            ['New Session Admission', 'নতুন শিক্ষাবর্ষে ভর্তি', 'Applications are welcome for the upcoming academic session. Visit the school office or use the online form.', 'আসন্ন শিক্ষাবর্ষে ভর্তির আবেদন গ্রহণ করা হচ্ছে। স্কুল অফিসে যোগাযোগ করুন অথবা অনলাইন ফর্ম পূরণ করুন।', 'admission', true, false, 'all'],
            ['Staff meeting on Thursday', 'বৃহস্পতিবার শিক্ষক সভা', 'All teachers please attend the monthly staff meeting at 2 PM in the conference room.', 'সকল শিক্ষক মাসিক সভায় বিকেল ২টায় সম্মেলন কক্ষে উপস্থিত থাকবেন।', 'general', false, false, 'teachers'],
            ['Parent-teacher meeting', 'অভিভাবক-শিক্ষক সভা', 'Guardians are requested to meet class teachers to discuss their child’s progress this Saturday.', 'এই শনিবার সন্তানের অগ্রগতি নিয়ে আলোচনার জন্য অভিভাবকদের শ্রেণিশিক্ষকের সঙ্গে সাক্ষাতের অনুরোধ করা হচ্ছে।', 'general', false, true, 'guardians'],
        ];
        foreach ($notices as $i => [$t, $tb, $b, $bb, $cat, $public, $imp, $aud]) {
            Notice::create(['title' => $t, 'title_bn' => $tb, 'body' => $b, 'body_bn' => $bb, 'category' => $cat, 'is_public' => $public, 'is_important' => $imp, 'audience' => $aud, 'published_at' => now()->subDays($i * 3), 'created_by' => $admin->id]);
        }
        Notice::create(['title' => 'Class One: bring colour pencils', 'title_bn' => 'প্রথম শ্রেণি: রঙিন পেন্সিল আনবে', 'body' => 'Tomorrow we will have a drawing activity. Please bring colour pencils.', 'body_bn' => 'আগামীকাল ছবি আঁকার কার্যক্রম হবে। রঙিন পেন্সিল সঙ্গে আনবে।', 'category' => 'general', 'audience' => 'class', 'school_class_id' => $classes['Class One']->id, 'published_at' => now()->subDay(), 'created_by' => $teachers[0]->id]);

        // ---------------------------------------------------------- notes
        foreach ([
            [$classes['Class One'], 'Mathematics', 'Addition practice', 'যোগের অনুশীলন', "Solve page 24 (1–10).\nRemember to carry the ones carefully!"],
            [$classes['Class One'], 'English', 'Learn the alphabet song', null, "Practise A–Z with the song and write each letter twice."],
            [$classes['Class Three'], 'Science', 'Parts of a plant', null, "Draw a plant and label roots, stem, leaves and flower."],
        ] as [$c, $subj, $title, $tb, $body]) {
            Note::create(['teacher_id' => $teachers[0]->id, 'school_class_id' => $c->id, 'subject_id' => $c->subjects()->where('name', $subj)->value('id'), 'title' => $title, 'body' => $body]);
        }

        // ---------------------------------------------------------- remarks, messages, opinions
        Remark::create(['student_id' => $demo->id, 'teacher_id' => $teachers[0]->id, 'type' => 'praise', 'rating' => 5, 'body' => 'Very active in class and always helps friends. Keep it up!']);
        Remark::create(['student_id' => $demo->id, 'teacher_id' => $teachers[1]->id, 'type' => 'general', 'rating' => 4, 'body' => 'Good progress in mathematics; needs a little more practice on subtraction.']);
        Message::create(['sender_id' => $teachers[0]->id, 'recipient_id' => $guardians[0]->id, 'student_id' => $demo->id, 'body' => 'Assalamu alaikum! '.$demo->name.' did very well in the class activity today.']);
        Message::create(['sender_id' => $guardians[0]->id, 'recipient_id' => $teachers[0]->id, 'student_id' => $demo->id, 'body' => 'Thank you, Madam. We will keep encouraging him at home.', 'read_at' => now()]);
        Message::create(['sender_id' => $teachers[0]->id, 'recipient_id' => $guardians[0]->id, 'body' => 'Please send the signed progress report on Sunday.']);

        Opinion::create(['user_id' => $guardians[1]->id, 'rating' => 5, 'is_approved' => true, 'body' => 'My daughter looks forward to school every morning. The teachers make learning joyful and meaningful.']);
        Opinion::create(['user_id' => $guardians[0]->id, 'rating' => 5, 'is_approved' => true, 'body' => 'I can check attendance and exam results online. It gives me peace of mind and helps me support my son.']);
        Opinion::create(['user_id' => $guardians[2]->id, 'rating' => 5, 'is_approved' => true, 'body' => "The school keeps us informed and welcomes our feedback. We feel involved in our child's education."]);
        Opinion::create(['user_id' => $teachers[1]->id, 'rating' => 4, 'is_approved' => false, 'body' => 'The new portal saves a lot of time on attendance and marks entry.']);

        // ---------------------------------------------------------- gallery & FAQ & inquiries
        foreach ([
            ['photo-1503676260728-1c00da094a0b', 'Learning together', 'একসঙ্গে শেখা'], ['photo-1503454537195-1dcabb73ffb9', 'Happy moments', 'আনন্দের মুহূর্ত'],
            ['photo-1472162314594-eca3c3d90cfd', 'Outdoor activity', 'খোলা মাঠে খেলা'], ['photo-1516627145497-ae6968895b74', 'Friends forever', 'বন্ধুত্ব'],
            ['photo-1509062522246-3755977927d7', 'Our classroom', 'আমাদের শ্রেণিকক্ষ'],
        ] as $i => [$id, $t, $tb]) {
            GalleryItem::create(['image' => $this->img($id, 900), 'title' => $t, 'title_bn' => $tb, 'sort_order' => $i]);
        }
        foreach ([
            ['How can I apply for admission?', 'ভর্তির আবেদন কীভাবে করব?', 'Visit our admission page, complete the application form and follow the instructions provided by the school office.', 'আমাদের ভর্তি পেজে গিয়ে আবেদন ফর্ম পূরণ করুন এবং স্কুল অফিসের নির্দেশনা অনুসরণ করুন।'],
            ['Can parents check attendance and results online?', 'অভিভাবকেরা কি অনলাইনে উপস্থিতি ও ফলাফল দেখতে পারবেন?', "Yes. Authorized guardians can log in to the portal to view their linked child's attendance, results, progress and school notices.", 'হ্যাঁ। অনুমোদিত অভিভাবকেরা পোর্টালে লগইন করে সংযুক্ত সন্তানের উপস্থিতি, ফলাফল, অগ্রগতি ও স্কুলের নোটিশ দেখতে পারবেন।'],
            ['Does the school support Bangla and English?', 'স্কুলের ওয়েবসাইটে বাংলা ও ইংরেজি থাকবে কি?', 'Yes. The website and portal can be used in both Bangla and English with one tap.', 'হ্যাঁ। এক ট্যাপেই ওয়েবসাইট ও পোর্টাল বাংলা বা ইংরেজিতে ব্যবহার করা যায়।'],
            ['How can I contact my child\'s teacher?', 'সন্তানের শিক্ষকের সঙ্গে কীভাবে যোগাযোগ করব?', 'Guardians can use the secure school messaging portal to communicate with authorized teachers, subject to school policy.', 'স্কুলের নীতিমালা অনুযায়ী অভিভাবকেরা নিরাপদ স্কুল মেসেজিং পোর্টালের মাধ্যমে সংশ্লিষ্ট শিক্ষকের সঙ্গে যোগাযোগ করতে পারবেন।'],
        ] as $i => [$q, $qb, $a, $ab]) {
            Faq::create(['question' => $q, 'question_bn' => $qb, 'answer' => $a, 'answer_bn' => $ab, 'sort_order' => $i]);
        }
        Inquiry::create(['type' => 'admission', 'name' => 'Mr. Anwar Hossain', 'phone' => '01711111111', 'subject' => 'Admission in Class One', 'message' => 'Please share the admission schedule and required documents.']);
        Inquiry::create(['type' => 'contact', 'name' => 'Mrs. Lipi Akter', 'email' => 'lipi@example.com', 'subject' => 'School transport', 'message' => 'Is school transport available from Mirpur?']);

        // ---------------------------------------------------------- fees & expenses
        foreach ($students as $idx => $s) {
            $amount = 800 + $s->school_class_id * 0 + 200 * (SchoolClass::find($s->school_class_id)->level);
            foreach ([['Tuition Fee - '.now()->subMonth()->format('F'), now()->subMonth()->endOfMonth()->subDays(5)], ['Tuition Fee - '.now()->format('F'), now()->endOfMonth()]] as $k => [$title, $due]) {
                $fee = Fee::create(['student_id' => $s->id, 'title' => $title, 'amount' => $amount, 'due_date' => $due]);
                $mode = ($idx + $k) % 4; // 0 paid, 1 partial, 2 unpaid, 3 paid
                if ($mode === 0 || $mode === 3 || ($mode === 1 && $k === 0)) {
                    $pay = $mode === 1 ? $amount / 2 : $amount;
                    Payment::create(['fee_id' => $fee->id, 'amount' => $pay, 'method' => ['cash', 'bkash', 'nagad'][$idx % 3], 'paid_on' => today()->subDays(mt_rand(1, 20)), 'received_by' => 2]);
                    $fee->update(['paid' => $pay, 'status' => $pay >= $amount ? 'paid' : 'partial']);
                }
            }
        }
        foreach ([['Electricity bill', 'utilities', 8500], ['Teachers\' salary', 'salary', 145000], ['Classroom supplies', 'supplies', 6200], ['Sports day arrangements', 'events', 12500]] as $i => [$t, $c, $a]) {
            Expense::create(['title' => $t, 'category' => $c, 'amount' => $a, 'spent_on' => today()->subDays($i * 4), 'created_by' => 2]);
        }
    }

    private function makeExam(SchoolClass $class, string $name, string $bn, Carbon $start, bool $published, bool $withMarks = true): Exam
    {
        $exam = Exam::create([
            'school_class_id' => $class->id, 'name' => $name, 'name_bn' => $bn, 'academic_year' => config('school.academic_year'),
            'start_date' => $start->copy()->toDateString(), 'end_date' => $start->copy()->addDays(6)->toDateString(),
            'is_published' => $published, 'published_at' => $published ? $start->copy()->addDays(14) : null,
        ]);
        $students = Student::where('school_class_id', $class->id)->get();
        foreach ($class->subjects()->get() as $i => $subject) {
            ExamSubject::create([
                'exam_id' => $exam->id, 'subject_id' => $subject->id, 'full_marks' => 100, 'pass_marks' => 33,
                'exam_date' => $start->copy()->addDays($i)->toDateString(), 'start_time' => '10:00', 'duration' => 120, 'room' => 'Room '.(101 + $i),
            ]);
            if ($withMarks) {
                foreach ($students as $s) {
                    $marks = max(18, min(100, (int) round(mt_rand(48, 96) + (mt_rand(0, 12) === 0 ? -35 : 0))));
                    Mark::create(['exam_id' => $exam->id, 'subject_id' => $subject->id, 'student_id' => $s->id, 'marks' => $marks]);
                }
            }
        }

        return $exam;
    }

    private function seedQuestions(array $classes, User $by): void
    {
        foreach (['Class One', 'Class Two', 'Class Three'] as $ci => $cn) {
            $c = $classes[$cn];
            $subjects = $c->subjects()->get()->keyBy('name');
            $add = function (string $subject, string $type, string $text, int $marks, string $diff = 'easy', array $opts = [], ?string $answer = null, ?string $chapter = null) use ($c, $subjects, $by) {
                Question::create([
                    'subject_id' => $subjects[$subject]->id, 'school_class_id' => $c->id, 'type' => $type, 'difficulty' => $diff, 'marks' => $marks,
                    'chapter' => $chapter, 'text' => $text, 'option_a' => $opts[0] ?? null, 'option_b' => $opts[1] ?? null, 'option_c' => $opts[2] ?? null, 'option_d' => $opts[3] ?? null,
                    'answer' => $answer, 'created_by' => $by->id,
                ]);
            };

            // Mathematics — generated
            $max = 10 + $ci * 10;
            for ($i = 0; $i < 14; $i++) {
                $a = mt_rand(2, $max);
                $b = mt_rand(1, $max);
                $sum = $a + $b;
                $opts = collect([$sum, $sum + 1, $sum - 1, $sum + 10])->shuffle()->values();
                $add('Mathematics', 'mcq', "What is {$a} + {$b} ?", 1, $i % 3 === 0 ? 'medium' : 'easy', $opts->all(), chr(97 + $opts->search($sum)), 'Addition');
            }
            for ($i = 0; $i < 5; $i++) {
                $a = mt_rand(3, $max);
                $b = mt_rand(1, $a);
                $add('Mathematics', 'fill', "{$a} − {$b} = ______", 1, 'easy', [], (string) ($a - $b), 'Subtraction');
            }
            $add('Mathematics', 'short', 'Write the numbers from 1 to 20 in order.', 2, 'easy', [], '1, 2, 3, … 20', 'Numbers');
            $add('Mathematics', 'short', 'What is the difference between odd and even numbers? Give two examples of each.', 3, 'medium', [], 'Even numbers are divisible by 2 (2, 4); odd are not (3, 5).', 'Numbers');
            $add('Mathematics', 'short', 'Count and write: how many days are there in a week?', 2, 'easy', [], '7 days', 'Time');
            $add('Mathematics', 'broad', 'Rahim has 15 marbles and gets 8 more from his friend. He then gives 6 to his sister. How many marbles does he have now? Show your steps.', 5, 'medium', [], '15 + 8 = 23; 23 − 6 = 17 marbles.', 'Word problems');
            $add('Mathematics', 'broad', 'Explain how you add two-digit numbers with carrying, using 27 + 38 as an example.', 5, 'hard', [], '27 + 38 = 65 (7+8=15, write 5 carry 1; 2+3+1=6).', 'Addition');

            // English
            foreach ([
                ['Which of these is a noun?', ['run', 'apple', 'quickly', 'blue'], 'b'], ['Choose the correct plural of "child".', ['childs', 'childes', 'children', 'childrens'], 'c'],
                ['"The sun ___ in the east." Choose the right word.', ['rise', 'rises', 'rising', 'rose'], 'b'], ['What is the opposite of "hot"?', ['warm', 'cold', 'sunny', 'dry'], 'b'],
                ['Which letter is a vowel?', ['B', 'K', 'E', 'T'], 'c'], ['Select the colour of the sky on a clear day.', ['green', 'blue', 'red', 'black'], 'b'],
                ['Which word rhymes with "cat"?', ['dog', 'hat', 'cup', 'pen'], 'b'], ['How many letters are in the English alphabet?', ['24', '25', '26', '27'], 'c'],
            ] as $k => [$t, $o, $ans]) {
                $add('English', 'mcq', $t, 1, $k % 3 === 2 ? 'medium' : 'easy', $o, $ans, 'Grammar');
            }
            foreach ([['A dog ___ (bark / barks) loudly.', 'barks'], ['She ___ (is / are) my friend.', 'is'], ['I drink ___ (water / waters) every day.', 'water'], ['The opposite of "big" is ______.', 'small']] as [$t, $a]) {
                $add('English', 'fill', $t, 1, 'easy', [], $a, 'Grammar');
            }
            $add('English', 'short', 'Write three sentences about your best friend.', 3, 'easy', [], 'Any three correct sentences.', 'Writing');
            $add('English', 'short', 'What is a noun? Write two examples.', 2, 'easy', [], 'A noun is the name of a person, place or thing. e.g. boy, school.', 'Grammar');
            $add('English', 'short', 'Write the days of the week in order.', 2, 'easy', [], 'Sunday … Saturday', 'Vocabulary');
            $add('English', 'broad', 'Write a paragraph of five sentences on "My School".', 6, 'medium', [], 'Paragraph about the school, teachers, friends, classroom and activities.', 'Composition');
            $add('English', 'broad', 'Write a short letter to your friend inviting them to your birthday party.', 6, 'hard', [], 'Letter with date, greeting, invitation details, closing.', 'Composition');

            // Bangla
            foreach ([['"মা" শব্দের বিপরীত কোনটি?', ['বাবা', 'ভাই', 'বোন', 'দাদা'], 'a'], ['কোনটি ফলের নাম?', ['আম', 'গাছ', 'নদী', 'পাখি'], 'a'], ['বাংলা বর্ণমালায় স্বরবর্ণ কতটি?', ['১০', '১১', '১২', '১৪'], 'b'], ['"সূর্য" কোন দিকে ওঠে?', ['পশ্চিমে', 'উত্তরে', 'পূর্বে', 'দক্ষিণে'], 'c'], ['আমাদের জাতীয় ফুল কোনটি?', ['গোলাপ', 'শাপলা', 'জবা', 'বেলি'], 'b']] as $k => [$t, $o, $ans]) {
                $add('Bangla', 'mcq', $t, 1, 'easy', $o, $ans, 'ভাষা');
            }
            foreach ([['আমাদের জাতীয় পাখি ______।', 'দোয়েল'], ['বাংলাদেশের রাজধানী ______।', 'ঢাকা']] as [$t, $a]) {
                $add('Bangla', 'fill', $t, 1, 'easy', [], $a, 'সাধারণ জ্ঞান');
            }
            $add('Bangla', 'short', 'তোমার প্রিয় ফলের নাম লেখো এবং কেন প্রিয় তা দুই বাক্যে লেখো।', 3, 'easy', [], 'যেকোনো সঠিক উত্তর।', 'রচনা');
            $add('Bangla', 'short', 'পাঁচটি ফুলের নাম লেখো।', 2, 'easy', [], 'গোলাপ, শাপলা, জবা, বেলি, কদম।', 'শব্দভান্ডার');
            $add('Bangla', 'broad', '"আমার স্কুল" বিষয়ে পাঁচ-ছয়টি বাক্য লেখো।', 6, 'medium', [], 'স্কুল, শিক্ষক, বন্ধু ও খেলার মাঠ নিয়ে অনুচ্ছেদ।', 'রচনা');

            // Science
            foreach ([['Which part of a plant makes food?', ['Root', 'Leaf', 'Stem', 'Seed'], 'b'], ['Which one is a living thing?', ['Stone', 'Table', 'Dog', 'Chair'], 'c'], ['Water freezes into ______.', ['steam', 'ice', 'smoke', 'sand'], 'b'], ['How many legs does an insect have?', ['4', '6', '8', '10'], 'b'], ['Which sense organ do we use to see?', ['Ear', 'Nose', 'Eye', 'Tongue'], 'c']] as $k => [$t, $o, $ans]) {
                $add('Science', 'mcq', $t, 1, 'easy', $o, $ans, 'Living things');
            }
            foreach ([['Plants need sunlight, air and ______ to grow.', 'water'], ['The Sun rises in the ______.', 'east']] as [$t, $a]) {
                $add('Science', 'fill', $t, 1, 'easy', [], $a, 'Plants');
            }
            $add('Science', 'short', 'Name the three states of water.', 3, 'easy', [], 'Solid (ice), liquid (water), gas (steam).', 'Matter');
            $add('Science', 'short', 'Why do we need to brush our teeth every day?', 2, 'easy', [], 'To remove germs and keep teeth healthy.', 'Health');
            $add('Science', 'broad', 'Describe the water cycle in simple words and draw a labelled diagram.', 6, 'hard', [], 'Evaporation → condensation → rain → collection.', 'Water');

            // Social Studies
            foreach ([['Who is the father of our nation?', ['Sheikh Mujibur Rahman', 'Tajuddin Ahmad', 'Ziaur Rahman', 'A. K. Fazlul Huq'], 'a'], ['Which day is International Mother Language Day?', ['26 March', '21 February', '16 December', '14 April'], 'b'], ['Our national flag has which two main colours?', ['Red and green', 'Blue and white', 'Black and yellow', 'Pink and grey'], 'a'], ['Which is the longest river in Bangladesh area known as "Padma"?', ['Ganges', 'Meghna', 'Karnaphuli', 'Teesta'], 'a']] as $k => [$t, $o, $ans]) {
                $add('Social Studies', 'mcq', $t, 1, 'medium', $o, $ans, 'Our country');
            }
            $add('Social Studies', 'fill', 'The capital of Bangladesh is ______.', 1, 'easy', [], 'Dhaka', 'Our country');
            $add('Social Studies', 'short', 'Write two duties of a good citizen.', 2, 'easy', [], 'Obey laws; keep surroundings clean; respect others.', 'Citizenship');
            $add('Social Studies', 'short', 'Name the members of your family and say one thing you love about each.', 3, 'easy', [], 'Any correct answer.', 'Family');
            $add('Social Studies', 'broad', 'Why is it important to keep our school and neighbourhood clean? Write five points.', 5, 'medium', [], 'Health, beauty, no disease, good habits, respect for others.', 'Environment');
        }
    }
}
