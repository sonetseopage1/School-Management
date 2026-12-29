<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\Expense;
use App\Models\Faq;
use App\Models\Fee;
use App\Models\GalleryItem;
use App\Models\Inquiry;
use App\Models\Mark;
use App\Models\Message;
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
            ['Ms. Tania Islam', 'ম্যাডাম তানিয়া ইসলাম', 'tania@school.test', '01700000006', 'photo-1544005313-94ddf0286df2', 'ICT Lecturer', 'আইসিটি প্রভাষক', 'B.Sc. in CSE', 'সিএসইতে বি.এসসি.', 'ICT & Programming', 'আইসিটি ও প্রোগ্রামিং', 5],
            ['Mr. Mahbub Alam', 'জনাব মাহবুব আলম', 'mahbub@school.test', '01700000007', 'photo-1507003211169-0a1dd7228f2d', 'Physics Lecturer', 'পদার্থবিজ্ঞান প্রভাষক', 'M.Sc. in Physics', 'পদার্থবিজ্ঞানে এম.এসসি.', 'Physics & Higher Math', 'পদার্থবিজ্ঞান ও উচ্চতর গণিত', 10],
            ['Ms. Farhana Karim', 'ম্যাডাম ফারহানা করিম', 'farhana@school.test', '01700000008', 'photo-1494790108377-be9c29b29330', 'Accounting Lecturer', 'হিসাববিজ্ঞান প্রভাষক', 'MBA', 'এমবিএ', 'Accounting & Finance', 'হিসাববিজ্ঞান ও ফিন্যান্স', 9],
        ];
        $teachers = [];
        foreach ($teacherData as $i => [$name, $bn, $email, $phone, $photo, $des, $desBn, $q, $qBn, $sp, $spBn, $exp]) {
            $u = User::create(['name' => $name, 'name_bn' => $bn, 'email' => $email, 'phone' => $phone, 'password' => 'password', 'role' => 'teacher', 'avatar' => $this->img($photo)]);
            TeacherProfile::create([
                'user_id' => $u->id, 'designation' => $des, 'designation_bn' => $desBn, 'qualification' => $q, 'qualification_bn' => $qBn,
                'specialty' => $sp, 'specialty_bn' => $spBn, 'experience_years' => $exp, 'sort_order' => $i,
                'bio' => "{$name} brings {$exp} years of experience and a clear, supportive teaching style.",
                'bio_bn' => "{$bn} {$exp} বছরের অভিজ্ঞতা ও আন্তরিক শিক্ষাদানের মাধ্যমে শিক্ষার্থীদের পাশে থাকেন।",
            ]);
            $teachers[] = $u;
        }

        // ---------------------------------------------------------- classes
        $common = [['Bangla', 'বাংলা', 'BAN'], ['English', 'ইংরেজি', 'ENG'], ['ICT', 'তথ্য ও যোগাযোগ প্রযুক্তি', 'ICT']];
        $junior = [...$common, ['Mathematics', 'গণিত', 'MAT'], ['Science', 'বিজ্ঞান', 'SCI'], ['Bangladesh & Global Studies', 'বাংলাদেশ ও বিশ্বপরিচয়', 'BGS']];
        $secondary = [
            'science' => [['Mathematics', 'গণিত', 'MAT'], ['Physics', 'পদার্থবিজ্ঞান', 'PHY'], ['Chemistry', 'রসায়ন', 'CHE'], ['Biology', 'জীববিজ্ঞান', 'BIO']],
            'business' => [['Mathematics', 'গণিত', 'MAT'], ['Accounting', 'হিসাববিজ্ঞান', 'ACC'], ['Finance & Banking', 'ফিন্যান্স ও ব্যাংকিং', 'FIN'], ['Business Entrepreneurship', 'ব্যবসায় উদ্যোগ', 'BEN']],
            'humanities' => [['Mathematics', 'গণিত', 'MAT'], ['History', 'ইতিহাস', 'HIS'], ['Geography', 'ভূগোল', 'GEO'], ['Civics', 'পৌরনীতি', 'CIV']],
        ];
        $higher = [
            'science' => [['Physics', 'পদার্থবিজ্ঞান', 'PHY'], ['Chemistry', 'রসায়ন', 'CHE'], ['Biology', 'জীববিজ্ঞান', 'BIO'], ['Higher Mathematics', 'উচ্চতর গণিত', 'HMT']],
            'business' => [['Accounting', 'হিসাববিজ্ঞান', 'ACC'], ['Business Organization & Management', 'ব্যবসায় সংগঠন ও ব্যবস্থাপনা', 'BOM'], ['Finance, Banking & Insurance', 'ফিন্যান্স, ব্যাংকিং ও বিমা', 'FBI'], ['Economics', 'অর্থনীতি', 'ECO']],
            'humanities' => [['Economics', 'অর্থনীতি', 'ECO'], ['Civics & Good Governance', 'পৌরনীতি ও সুশাসন', 'CGG'], ['Logic', 'যুক্তিবিদ্যা', 'LOG'], ['History', 'ইতিহাস', 'HIS']],
        ];
        $groups = ['science' => ['Science', 'বিজ্ঞান'], 'business' => ['Business Studies', 'ব্যবসায় শিক্ষা'], 'humanities' => ['Humanities', 'মানবিক']];

        $classDefs = [['Class Six', 'ষষ্ঠ শ্রেণি', 6, null, $junior], ['Class Seven', 'সপ্তম শ্রেণি', 7, null, $junior], ['Class Eight', 'অষ্টম শ্রেণি', 8, null, $junior]];
        foreach ([['Class Nine', 'নবম শ্রেণি', 9, $secondary], ['Class Ten', 'দশম শ্রেণি', 10, $secondary], ['HSC 1st Year', 'একাদশ শ্রেণি', 11, $higher], ['HSC 2nd Year', 'দ্বাদশ শ্রেণি', 12, $higher]] as [$en, $bn, $lvl, $subjectsByGroup]) {
            foreach ($groups as $key => [$groupEn, $groupBn]) {
                $classDefs[] = ["{$en} ({$groupEn})", "{$bn} ({$groupBn})", $lvl, $key, [...$common, ...$subjectsByGroup[$key]]];
            }
        }

        $classes = [];
        foreach ($classDefs as $k => [$en, $bn, $lvl, $group, $subjectList]) {
            $c = SchoolClass::create(['name' => $en, 'name_bn' => $bn, 'level' => $lvl, 'group' => $group]);
            foreach ($group === null ? ['A', 'B'] : ['A'] as $j => $sn) {
                Section::create(['school_class_id' => $c->id, 'name' => $sn, 'capacity' => 45, 'class_teacher_id' => $teachers[($k + $j) % count($teachers)]->id]);
            }
            foreach ($subjectList as [$sn, $sb, $code]) {
                Subject::create(['school_class_id' => $c->id, 'name' => $sn, 'name_bn' => $sb, 'code' => $code.$k, 'full_marks' => 100, 'pass_marks' => 33]);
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
        $plan = [
            'Class Six' => [6, 5], 'Class Seven' => [5, 4], 'Class Eight' => [5, 0],
            'Class Nine (Science)' => [6], 'Class Nine (Business Studies)' => [4], 'Class Nine (Humanities)' => [3],
            'Class Ten (Science)' => [4], 'HSC 1st Year (Science)' => [6], 'HSC 1st Year (Business Studies)' => [4], 'HSC 2nd Year (Science)' => [4],
        ];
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
                        'student_code' => sprintf('BF%s%04d', config('school.academic_year'), $seq), 'name' => $pair[0], 'name_bn' => $pair[1],
                        'roll' => $r, 'dob' => Carbon::now()->subYears(5 + $c->level)->subDays(mt_rand(0, 300)),
                        'gender' => $isBoy ? 'male' : 'female', 'blood_group' => ['A+', 'B+', 'O+', 'AB+', 'O-'][mt_rand(0, 4)],
                        'address' => 'Dhaka, Bangladesh', 'admission_date' => Carbon::now()->subYears(1)->startOfYear(), 'status' => 'active',
                    ]);
                    $seq++;
                }
            }
        }
        // demo student login: first student of Class Nine (Science)
        $demo = collect($students)->first(fn ($s) => $s->school_class_id === $classes['Class Nine (Science)']->id);
        $demoUser = User::create(['name' => $demo->name, 'name_bn' => $demo->name_bn, 'email' => 'student@school.test', 'phone' => '01900000001', 'password' => 'password', 'role' => 'student']);
        $demo->update(['user_id' => $demoUser->id, 'guardian_id' => $guardians[0]->id]);
        // make demo guardian have two children in different classes
        $second = collect($students)->first(fn ($s) => $s->school_class_id === $classes['Class Six']->id);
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
        foreach (['Class Six', 'Class Seven', 'Class Nine (Science)', 'HSC 1st Year (Science)'] as $className) {
            $this->makeExam($classes[$className], 'Half Yearly Exam', 'অর্ধবার্ষিক পরীক্ষা', Carbon::now()->subMonths(2), true);
        }
        $this->makeExam($classes['Class Nine (Science)'], 'Annual Examination', 'বার্ষিক পরীক্ষা', Carbon::now()->addDays(20), false, false);

        // ---------------------------------------------------------- question bank
        $this->seedQuestions($classes, $teachers[0]);

        // ---------------------------------------------------------- notices
        $notices = [
            ['Annual Examination Schedule', 'বার্ষিক পরীক্ষার সময়সূচি', 'Please check the exam routine and prepare accordingly. The annual exam begins soon; all students must bring their admit cards.', 'পরীক্ষার রুটিন দেখে প্রস্তুতি নেওয়ার অনুরোধ করা হচ্ছে। বার্ষিক পরীক্ষা শীঘ্রই শুরু হবে; সকল শিক্ষার্থী প্রবেশপত্র সঙ্গে আনবে।', 'exam', true, true, 'all'],
            ['Annual Sports Day', 'বার্ষিক ক্রীড়া দিবস', 'Athletics, team games and prize giving. Guardians are warmly invited.', 'অ্যাথলেটিকস, দলগত খেলা ও পুরস্কার বিতরণী। অভিভাবকদের আন্তরিক আমন্ত্রণ।', 'event', true, false, 'all'],
            ['New Session Admission', 'নতুন শিক্ষাবর্ষে ভর্তি', 'Applications are welcome for the upcoming academic session. Visit the school office or use the online form.', 'আসন্ন শিক্ষাবর্ষে ভর্তির আবেদন গ্রহণ করা হচ্ছে। স্কুল অফিসে যোগাযোগ করুন অথবা অনলাইন ফর্ম পূরণ করুন।', 'admission', true, false, 'all'],
            ['Staff meeting on Thursday', 'বৃহস্পতিবার শিক্ষক সভা', 'All teachers please attend the monthly staff meeting at 2 PM in the conference room.', 'সকল শিক্ষক মাসিক সভায় বিকেল ২টায় সম্মেলন কক্ষে উপস্থিত থাকবেন।', 'general', false, false, 'teachers'],
            ['Parent-teacher meeting', 'অভিভাবক-শিক্ষক সভা', 'Guardians are requested to meet class teachers to discuss their ward’s progress this Saturday.', 'এই শনিবার সন্তানের অগ্রগতি নিয়ে আলোচনার জন্য অভিভাবকদের শ্রেণিশিক্ষকের সঙ্গে সাক্ষাতের অনুরোধ করা হচ্ছে।', 'general', false, true, 'guardians'],
        ];
        foreach ($notices as $i => [$t, $tb, $b, $bb, $cat, $public, $imp, $aud]) {
            Notice::create(['title' => $t, 'title_bn' => $tb, 'body' => $b, 'body_bn' => $bb, 'category' => $cat, 'is_public' => $public, 'is_important' => $imp, 'audience' => $aud, 'published_at' => now()->subDays($i * 3), 'created_by' => $admin->id]);
        }
        Notice::create(['title' => 'Class Nine Science: physics practical', 'title_bn' => 'নবম বিজ্ঞান: পদার্থবিজ্ঞান ব্যবহারিক', 'body' => 'The physics practical is tomorrow. Bring your practical notebook and calculator.', 'body_bn' => 'আগামীকাল পদার্থবিজ্ঞানের ব্যবহারিক ক্লাস। ব্যবহারিক খাতা ও ক্যালকুলেটর সঙ্গে আনবে।', 'category' => 'general', 'audience' => 'class', 'school_class_id' => $classes['Class Nine (Science)']->id, 'published_at' => now()->subDay(), 'created_by' => $teachers[0]->id]);

        // ---------------------------------------------------------- remarks, messages, opinions
        Remark::create(['student_id' => $demo->id, 'teacher_id' => $teachers[0]->id, 'type' => 'praise', 'rating' => 5, 'body' => 'Participates actively in class and supports classmates. Keep it up!']);
        Remark::create(['student_id' => $demo->id, 'teacher_id' => $teachers[1]->id, 'type' => 'general', 'rating' => 4, 'body' => 'Good progress in mathematics; needs more practice with trigonometry.']);
        Message::create(['sender_id' => $teachers[0]->id, 'recipient_id' => $guardians[0]->id, 'student_id' => $demo->id, 'body' => 'Assalamu alaikum! '.$demo->name.' did very well in the class activity today.']);
        Message::create(['sender_id' => $guardians[0]->id, 'recipient_id' => $teachers[0]->id, 'student_id' => $demo->id, 'body' => 'Thank you, Madam. We will make sure of regular study at home.', 'read_at' => now()]);
        Message::create(['sender_id' => $teachers[0]->id, 'recipient_id' => $guardians[0]->id, 'body' => 'Please send the signed progress report on Sunday.']);

        Opinion::create(['user_id' => $guardians[1]->id, 'rating' => 5, 'is_approved' => true, 'body' => 'My daughter has become far more confident. The teachers explain difficult topics clearly and patiently.']);
        Opinion::create(['user_id' => $guardians[0]->id, 'rating' => 5, 'is_approved' => true, 'body' => 'I can check attendance and exam results online. It gives me peace of mind and helps me support my son before exams.']);
        Opinion::create(['user_id' => $guardians[2]->id, 'rating' => 5, 'is_approved' => true, 'body' => "The school keeps us informed and welcomes our feedback. We feel involved in our children's education."]);
        Opinion::create(['user_id' => $teachers[1]->id, 'rating' => 4, 'is_approved' => false, 'body' => 'The new portal saves a lot of time on attendance and marks entry.']);

        // ---------------------------------------------------------- gallery & FAQ & inquiries
        foreach ([
            ['photo-1509062522246-3755977927d7', 'In the classroom', 'শ্রেণিকক্ষে পাঠদান'], ['photo-1517486808906-6ca8b3f04846', 'Campus friends', 'ক্যাম্পাসের বন্ধুরা'],
            ['photo-1532094349884-543bc11b234d', 'Science laboratory', 'বিজ্ঞানাগার'], ['photo-1498243691581-b145c3f54a5a', 'Our library', 'আমাদের গ্রন্থাগার'],
            ['photo-1541339907198-e08756dedf3f', 'Farewell celebration', 'বিদায় অনুষ্ঠান'],
        ] as $i => [$id, $t, $tb]) {
            GalleryItem::create(['image' => $this->img($id, 900), 'title' => $t, 'title_bn' => $tb, 'sort_order' => $i]);
        }
        foreach ([
            ['Which classes and groups do you offer?', 'কোন কোন শ্রেণি ও বিভাগ আছে?', 'Class Six to HSC 2nd Year. From Class Nine students choose Science, Business Studies or Humanities.', 'ষষ্ঠ শ্রেণি থেকে দ্বাদশ শ্রেণি। নবম শ্রেণি থেকে বিজ্ঞান, ব্যবসায় শিক্ষা বা মানবিক বিভাগ বেছে নেওয়া যায়।'],
            ['How can I apply for admission?', 'ভর্তির আবেদন কীভাবে করব?', 'Visit our admission page, complete the application form and follow the instructions provided by the school office.', 'আমাদের ভর্তি পেজে গিয়ে আবেদন ফর্ম পূরণ করুন এবং স্কুল অফিসের নির্দেশনা অনুসরণ করুন।'],
            ['Can parents check attendance and results online?', 'অভিভাবকেরা কি অনলাইনে উপস্থিতি ও ফলাফল দেখতে পারবেন?', "Yes. Authorized guardians can log in to the portal to view their linked student's attendance, results, progress and school notices.", 'হ্যাঁ। অনুমোদিত অভিভাবকেরা পোর্টালে লগইন করে সংযুক্ত সন্তানের উপস্থিতি, ফলাফল, অগ্রগতি ও স্কুলের নোটিশ দেখতে পারবেন।'],
            ['Does the school support Bangla and English?', 'স্কুলের ওয়েবসাইটে বাংলা ও ইংরেজি থাকবে কি?', 'Yes. The website and portal can be used in both Bangla and English with one tap.', 'হ্যাঁ। এক ট্যাপেই ওয়েবসাইট ও পোর্টাল বাংলা বা ইংরেজিতে ব্যবহার করা যায়।'],
            ['How can I contact a subject teacher?', 'বিষয় শিক্ষকের সঙ্গে কীভাবে যোগাযোগ করব?', 'Guardians can use the secure school messaging portal to communicate with authorized teachers, subject to school policy.', 'স্কুলের নীতিমালা অনুযায়ী অভিভাবকেরা নিরাপদ স্কুল মেসেজিং পোর্টালের মাধ্যমে সংশ্লিষ্ট শিক্ষকের সঙ্গে যোগাযোগ করতে পারবেন।'],
        ] as $i => [$q, $qb, $a, $ab]) {
            Faq::create(['question' => $q, 'question_bn' => $qb, 'answer' => $a, 'answer_bn' => $ab, 'sort_order' => $i]);
        }
        Inquiry::create(['type' => 'admission', 'name' => 'Mr. Anwar Hossain', 'phone' => '01711111111', 'subject' => 'Admission in HSC Science', 'message' => 'Please share the admission schedule and required documents.']);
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

        // ---------------------------------------------------------- branches
        $main = Branch::mainId();
        User::where('role', '!=', 'admin')->whereNull('branch_id')->update(['branch_id' => $main]);
        User::create(['name' => 'Karim Chowdhury', 'name_bn' => 'করিম চৌধুরী', 'email' => 'manager@school.test', 'phone' => '01700000010', 'password' => 'password', 'role' => 'branch_manager', 'branch_id' => $main]);
        $branch = Branch::create(['name' => 'Chattogram Branch', 'name_bn' => 'চট্টগ্রাম শাখা', 'code' => 'CTG', 'address' => 'GEC Circle, Chattogram', 'phone' => '01700000020', 'is_active' => true]);
        User::create(['name' => 'Nasrin Sultana', 'name_bn' => 'নাসরিন সুলতানা', 'email' => 'manager2@school.test', 'phone' => '01700000011', 'password' => 'password', 'role' => 'branch_manager', 'branch_id' => $branch->id]);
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
        foreach (['Class Six', 'Class Seven', 'Class Eight'] as $ci => $className) {
            $c = $classes[$className];
            $add = $this->questionAdder($c, $by);

            // Mathematics — generated
            for ($i = 0; $i < 14; $i++) {
                $x = mt_rand(2, 12 + $ci * 4);
                $a = mt_rand(2, 9);
                $b = mt_rand(1, 20);
                $total = $a * $x + $b;
                $opts = collect([$x, $x + 1, $x - 1, $x + 3])->shuffle()->values();
                $add('Mathematics', 'mcq', "If {$a}x + {$b} = {$total}, what is x?", 1, $i % 3 === 0 ? 'medium' : 'easy', $opts->all(), chr(97 + $opts->search($x)), 'Algebra');
            }
            for ($i = 1; $i <= 5; $i++) {
                $percent = $i * 5;
                $base = 200 + $ci * 100;
                $add('Mathematics', 'fill', "{$percent}% of {$base} = ______", 1, 'easy', [], (string) ($base * $percent / 100), 'Percentage');
            }
            $add('Mathematics', 'short', 'Find the LCM and HCF of 24 and 36.', 3, 'medium', [], 'LCM = 72, HCF = 12', 'Numbers');
            $add('Mathematics', 'short', 'Define a prime number and write the prime numbers between 20 and 40.', 3, 'easy', [], '23, 29, 31, 37', 'Numbers');
            $add('Mathematics', 'short', 'The sides of a rectangle are 12 cm and 8 cm. Find its area and perimeter.', 2, 'easy', [], 'Area 96 cm², perimeter 40 cm', 'Geometry');
            $add('Mathematics', 'broad', 'A shopkeeper buys a bag for 800 taka and sells it at 15% profit. Find the selling price and show your steps.', 5, 'medium', [], '800 × 1.15 = 920 taka', 'Profit and loss');
            $add('Mathematics', 'broad', 'Prove that the sum of the three angles of a triangle is 180°.', 6, 'hard', [], 'Draw a line through one vertex parallel to the opposite side and use alternate angles.', 'Geometry');

            // English
            foreach ([
                ['Choose the correct passive form of "He writes a letter".', ['A letter is written by him', 'A letter was written by him', 'A letter has written him', 'He is written a letter'], 'a'],
                ['Which word is an adverb?', ['quick', 'quickly', 'quickness', 'quicken'], 'b'],
                ['Choose the synonym of "abundant".', ['scarce', 'plentiful', 'tiny', 'late'], 'b'],
                ['"She has lived here ___ 2020."', ['for', 'since', 'from', 'by'], 'b'],
                ['Which sentence is in the past continuous tense?', ['I read a book', 'I was reading a book', 'I have read a book', 'I will read a book'], 'b'],
                ['Choose the antonym of "ancient".', ['old', 'modern', 'historic', 'past'], 'b'],
            ] as $k => [$t, $o, $ans]) {
                $add('English', 'mcq', $t, 1, $k % 3 === 2 ? 'medium' : 'easy', $o, $ans, 'Grammar');
            }
            foreach ([['If it rains, we ______ (stay) at home.', 'will stay'], ['He is good ______ mathematics.', 'at']] as [$t, $a]) {
                $add('English', 'fill', $t, 1, 'easy', [], $a, 'Grammar');
            }
            $add('English', 'short', 'Change into indirect speech: He said, "I am busy."', 2, 'medium', [], 'He said that he was busy.', 'Grammar');
            $add('English', 'short', 'Write three sentences about the importance of reading.', 3, 'easy', [], 'Any three correct sentences.', 'Writing');
            $add('English', 'broad', 'Write a paragraph on "The Importance of Computer Literacy" (about 120 words).', 8, 'medium', [], 'Paragraph with topic sentence, support and conclusion.', 'Composition');

            // Bangla
            foreach ([['"সূর্য" শব্দের সমার্থক কোনটি?', ['রবি', 'শশী', 'তারা', 'মেঘ'], 'a'], ['বাংলা বর্ণমালায় স্বরবর্ণ কতটি?', ['১০', '১১', '১২', '১৪'], 'b'], ['"জাতীয় সংগীত"-এর রচয়িতা কে?', ['কাজী নজরুল ইসলাম', 'রবীন্দ্রনাথ ঠাকুর', 'জসীমউদ্দীন', 'জীবনানন্দ দাশ'], 'b']] as [$t, $o, $ans]) {
                $add('Bangla', 'mcq', $t, 1, 'easy', $o, $ans, 'ভাষা');
            }
            $add('Bangla', 'short', 'সন্ধি কাকে বলে? দুটি উদাহরণ দাও।', 3, 'medium', [], 'পাশাপাশি দুটি ধ্বনির মিলনকে সন্ধি বলে। যেমন: বিদ্যালয়, হিমালয়।', 'ব্যাকরণ');
            $add('Bangla', 'broad', '"অধ্যবসায়" বিষয়ে একটি অনুচ্ছেদ লেখো।', 8, 'medium', [], 'সংজ্ঞা, গুরুত্ব, উদাহরণ ও উপসংহার।', 'রচনা');

            // Science
            foreach ([['What is the basic unit of life?', ['Tissue', 'Cell', 'Organ', 'Atom'], 'b'], ['Which gas do plants absorb during photosynthesis?', ['Oxygen', 'Carbon dioxide', 'Nitrogen', 'Hydrogen'], 'b'], ['What is the SI unit of force?', ['Joule', 'Newton', 'Watt', 'Pascal'], 'b']] as [$t, $o, $ans]) {
                $add('Science', 'mcq', $t, 1, 'easy', $o, $ans, 'General science');
            }
            $add('Science', 'short', 'What is the difference between a physical and a chemical change?', 3, 'medium', [], 'A chemical change forms a new substance; a physical change does not.', 'Matter');
            $add('Science', 'broad', 'Describe the process of photosynthesis with a labelled diagram.', 6, 'hard', [], 'Light, water and CO₂ produce glucose and oxygen in chloroplasts.', 'Plants');

            // ICT
            foreach ([['Which of these is an input device?', ['Monitor', 'Keyboard', 'Printer', 'Speaker'], 'b'], ['What does CPU stand for?', ['Central Processing Unit', 'Computer Personal Unit', 'Central Print Unit', 'Control Program Utility'], 'a']] as [$t, $o, $ans]) {
                $add('ICT', 'mcq', $t, 1, 'easy', $o, $ans, 'Computer basics');
            }
            $add('ICT', 'short', 'Write two rules for staying safe on the internet.', 2, 'easy', [], 'Keep passwords private; do not share personal information.', 'Internet');
        }

        // HSC Science
        $add = $this->questionAdder($classes['HSC 1st Year (Science)'], $by);
        foreach ([['Which of these is a vector quantity?', ['Mass', 'Speed', 'Velocity', 'Energy'], 'c'], ['The dimension of force is', ['MLT⁻²', 'ML²T⁻²', 'MLT⁻¹', 'ML⁻¹T⁻²'], 'a']] as [$t, $o, $ans]) {
            $add('Physics', 'mcq', $t, 1, 'medium', $o, $ans, 'Vector');
        }
        $add('Physics', 'broad', 'Derive the expression for the maximum height and horizontal range of a projectile.', 10, 'hard', [], 'H = u² sin²θ / 2g, R = u² sin 2θ / g', 'Dynamics');
        $add('ICT', 'mcq', 'What is the binary form of the decimal number 13?', 1, 'medium', ['1011', '1101', '1110', '1001'], 'b', 'Number systems');
        $add('ICT', 'short', 'Draw the truth table of a NAND gate.', 3, 'medium', [], 'Output is 0 only when both inputs are 1.', 'Logic gates');
    }

    private function questionAdder(SchoolClass $class, User $by): \Closure
    {
        $subjects = $class->subjects()->get()->keyBy('name');

        return function (string $subject, string $type, string $text, int $marks, string $difficulty = 'easy', array $options = [], ?string $answer = null, ?string $chapter = null) use ($class, $subjects, $by): void {
            Question::create([
                'subject_id' => $subjects[$subject]->id, 'school_class_id' => $class->id, 'type' => $type, 'difficulty' => $difficulty, 'marks' => $marks,
                'chapter' => $chapter, 'text' => $text, 'option_a' => $options[0] ?? null, 'option_b' => $options[1] ?? null, 'option_c' => $options[2] ?? null, 'option_d' => $options[3] ?? null,
                'answer' => $answer, 'created_by' => $by->id,
            ]);
        };
    }
}
