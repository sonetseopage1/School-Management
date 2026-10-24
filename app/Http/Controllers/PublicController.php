<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\GalleryItem;
use App\Models\Inquiry;
use App\Models\Notice;
use App\Models\Opinion;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\TeacherProfile;
use App\Models\User;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function home()
    {
        return view('public.home', [
            'notices' => Notice::published()->where('is_public', true)->latest('published_at')->limit(6)->get(),
            'teachers' => TeacherProfile::with('user')->where('show_public', true)->orderBy('sort_order')->limit(4)->get(),
            'gallery' => GalleryItem::orderBy('sort_order')->orderByDesc('id')->limit(5)->get(),
            'opinions' => Opinion::with('user')->where('is_approved', true)->latest()->limit(3)->get(),
            'faqs' => Faq::where('is_active', true)->orderBy('sort_order')->get(),
            'stats' => [
                'students' => Student::active()->count(),
                'teachers' => User::where('role', 'teacher')->where('is_active', true)->count(),
                'classes' => SchoolClass::count(),
            ],
        ]);
    }

    public function teachers()
    {
        return view('public.teachers', [
            'teachers' => TeacherProfile::with('user')->where('show_public', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function gallery(Request $request)
    {
        $items = GalleryItem::orderBy('sort_order')->orderByDesc('id')->get();

        return view('public.gallery', ['items' => $items]);
    }

    public function notices()
    {
        return view('public.notices', [
            'notices' => Notice::published()->where('is_public', true)->latest('published_at')->paginate(12),
        ]);
    }

    public function notice(Notice $notice)
    {
        abort_unless($notice->is_public && $notice->published_at && $notice->published_at->isPast(), 404);

        return view('public.notice', ['notice' => $notice]);
    }

    public function faq()
    {
        return view('public.faq', ['faqs' => Faq::where('is_active', true)->orderBy('sort_order')->get()]);
    }

    public function admission()
    {
        return view('public.admission');
    }

    public function inquiry(Request $request)
    {
        $data = $request->validate([
            'type' => 'required|in:contact,admission',
            'name' => 'required|string|max:120',
            'email' => 'nullable|email|max:150',
            'phone' => 'nullable|string|max:30',
            'subject' => 'nullable|string|max:150',
            'message' => 'required|string|max:3000',
        ]);
        Inquiry::create($data);

        return back()->with('ok', __('Thank you! We have received your message.'));
    }

    public function page(string $page)
    {
        abort_unless(in_array($page, ['privacy', 'terms']), 404);

        return view('public.page', ['page' => $page]);
    }

    public function switchLanguage(Request $request, string $locale)
    {
        if (in_array($locale, ['bn', 'en'])) {
            $request->session()->put('locale', $locale);
        }

        return redirect()->back();
    }
}
