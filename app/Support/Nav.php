<?php

namespace App\Support;

use App\Models\User;

/** Portal navigation per role: [route, label, emoji, active-pattern]. */
class Nav
{
    public static function for(User $user): array
    {
        $i = fn ($route, $label, $icon, $match = null) => ['route' => $route, 'label' => __($label), 'icon' => $icon, 'match' => $match ?? $route.'*'];

        $home = $i('app.dashboard', 'Home', '🏠', 'app.dashboard');

        return match ($user->role) {
            'admin' => [
                'main' => [
                    $home,
                    $i('app.students.index', 'Students', '🎓', 'app.students.*'),
                    $i('app.attendance.index', 'Attendance', '✅', 'app.attendance.*'),
                    $i('app.exams.index', 'Exams', '📝', 'app.exams.*'),
                ],
                'more' => [
                    $i('app.branches.index', 'Branches', '🏢', 'app.branches.*'),
                    $i('app.releases.index', 'App updates', '📱', 'app.releases.*'),
                    $i('app.users.index', 'People', '👥', 'app.users.*'),
                    $i('app.classes.index', 'Classes', '🏫', 'app.classes.*'),
                    $i('app.promotions.index', 'Promotion', '⬆️', 'app.promotions.*'),
                    $i('app.questions.index', 'Question Bank', '❓', 'app.questions.*'),
                    $i('app.papers.index', 'Question Papers', '📄', 'app.papers.*'),
                    $i('app.idcards.index', 'ID Cards', '🪪', 'app.idcards.*'),
                    $i('app.notices', 'Notices', '📢', 'app.notices*'),
                    $i('app.resources.manage', 'Study Resources', '📚', 'app.resources.*'),
                    $i('app.messages', 'Messages', '💌', 'app.messages*'),
                    $i('app.fees.index', 'Fees', '💰', 'app.fees.*'),
                    $i('app.expenses.index', 'Expenses', '🧾', 'app.expenses.*'),
                    $i('app.site.settings', 'School Settings', '🛠️', 'app.site.settings*'),
                    $i('app.site.hero', 'Hero Image', '🌄', 'app.site.hero*'),
                    $i('app.site.campus', 'Campus', '🏫', 'app.site.campus*'),
                    $i('app.site.gallery', 'Gallery', '🖼️', 'app.site.gallery*'),
                    $i('app.site.faqs', 'FAQ', '🙋', 'app.site.faqs*'),
                    $i('app.site.opinions', 'Opinions', '💬', 'app.site.opinions*'),
                    $i('app.site.inquiries', 'Inquiries', '✉️', 'app.site.inquiries*'),
                    $i('app.profile', 'Profile', '⚙️', 'app.profile*'),
                ],
            ],
            'branch_manager' => [
                'main' => [
                    $home,
                    $i('app.students.index', 'Students', '🎓', 'app.students.*'),
                    $i('app.attendance.index', 'Attendance', '✅', 'app.attendance.*'),
                    $i('app.exams.index', 'Exams', '📝', 'app.exams.*'),
                ],
                'more' => [
                    $i('app.users.index', 'People', '👥', 'app.users.*'),
                    $i('app.classes.index', 'Classes', '🏫', 'app.classes.*'),
                    $i('app.promotions.index', 'Promotion', '⬆️', 'app.promotions.*'),
                    $i('app.questions.index', 'Question Bank', '❓', 'app.questions.*'),
                    $i('app.papers.index', 'Question Papers', '📄', 'app.papers.*'),
                    $i('app.idcards.index', 'ID Cards', '🪪', 'app.idcards.*'),
                    $i('app.notices', 'Notices', '📢', 'app.notices*'),
                    $i('app.resources.manage', 'Study Resources', '📚', 'app.resources.*'),
                    $i('app.messages', 'Messages', '💌', 'app.messages*'),
                    $i('app.fees.index', 'Fees', '💰', 'app.fees.*'),
                    $i('app.expenses.index', 'Expenses', '🧾', 'app.expenses.*'),
                    $i('app.profile', 'Profile', '⚙️', 'app.profile*'),
                ],
            ],
            'accounts' => [
                'main' => [
                    $home,
                    $i('app.fees.index', 'Fees', '💰', 'app.fees.*'),
                    $i('app.expenses.index', 'Expenses', '🧾', 'app.expenses.*'),
                    $i('app.attendance.index', 'Attendance', '✅', 'app.attendance.*'),
                ],
                'more' => [
                    $i('app.students.index', 'Students', '🎓', 'app.students.*'),
                    $i('app.idcards.index', 'ID Cards', '🪪', 'app.idcards.*'),
                    $i('app.notices', 'Notices', '📢', 'app.notices*'),
                    $i('app.messages', 'Messages', '💌', 'app.messages*'),
                    $i('app.profile', 'Profile', '⚙️', 'app.profile*'),
                ],
            ],
            'teacher' => [
                'main' => [
                    $home,
                    $i('app.attendance.index', 'Attendance', '✅', 'app.attendance.*'),
                    $i('app.messages', 'Messages', '💌', 'app.messages*'),
                ],
                'more' => [
                    $i('app.resources.index', 'Study Resources', '📚', 'app.resources.*'),
                    $i('app.notices', 'Notices', '📢', 'app.notices*'),
                    $i('app.exams.index', 'Exams & Marks', '📝', 'app.exams.*'),
                    $i('app.questions.index', 'Question Bank', '❓', 'app.questions.*'),
                    $i('app.papers.index', 'Question Papers', '📄', 'app.papers.*'),
                    $i('app.students.index', 'Students', '🎓', 'app.students.*'),
                    $i('app.idcards.index', 'ID Cards', '🪪', 'app.idcards.*'),
                    $i('app.opinion', 'Share Opinion', '💬', 'app.opinion*'),
                    $i('app.profile', 'Profile', '⚙️', 'app.profile*'),
                ],
            ],
            'guardian' => [
                'main' => [
                    $home,
                    $i('app.my.attendance', 'Attendance', '✅', 'app.my.attendance'),
                    $i('app.my.results', 'Results', '🏆', 'app.my.results'),
                    $i('app.messages', 'Messages', '💌', 'app.messages*'),
                ],
                'more' => [
                    $i('app.my.performance', 'Performance', '📈', 'app.my.performance'),
                    $i('app.resources.index', 'Study Resources', '📚', 'app.resources.*'),
                    $i('app.notices', 'Notices', '📢', 'app.notices*'),
                    $i('app.my.fees', 'Fees', '💰', 'app.my.fees'),
                    $i('app.my.idcard', 'ID Card', '🪪', 'app.my.idcard'),
                    $i('app.opinion', 'Share Opinion', '💬', 'app.opinion*'),
                    $i('app.profile', 'Profile', '⚙️', 'app.profile*'),
                ],
            ],
            default => [ // student
                'main' => [
                    $home,
                    $i('app.my.attendance', 'Attendance', '✅', 'app.my.attendance'),
                    $i('app.my.results', 'Results', '🏆', 'app.my.results'),
                ],
                'more' => [
                    $i('app.resources.index', 'Study Resources', '📚', 'app.resources.*'),
                    $i('app.my.performance', 'Performance', '📈', 'app.my.performance'),
                    $i('app.notices', 'Notices', '📢', 'app.notices*'),
                    $i('app.messages', 'Messages', '💌', 'app.messages*'),
                    $i('app.my.fees', 'Fees', '💰', 'app.my.fees'),
                    $i('app.my.idcard', 'ID Card', '🪪', 'app.my.idcard'),
                    $i('app.profile', 'Profile', '⚙️', 'app.profile*'),
                ],
            ],
        };
    }
}
