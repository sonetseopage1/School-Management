<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\CampusFacility;
use App\Models\CampusSection;
use App\Models\Faq;
use App\Models\GalleryItem;
use App\Models\HomeHero;
use App\Models\Inquiry;
use App\Models\Notice;
use App\Models\Opinion;
use App\Models\TeacherProfile;
use App\Models\User;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function home()
    {
        return view('public.home', [
            'hero' => HomeHero::firstOrNew(),
            'campus' => CampusSection::firstOrNew(),
            'facilities' => CampusFacility::ordered()->get(),
            'notices' => Notice::published()->where('is_public', true)->latest('published_at')->limit(3)->get(),
            'teachers' => TeacherProfile::with('user.branch')->where('show_public', true)->orderBy('sort_order')->limit(4)->get(),
            'gallery' => GalleryItem::orderBy('sort_order')->orderByDesc('id')->limit(5)->get(),
            'faqs' => Faq::where('is_active', true)->orderBy('sort_order')->get(),
            'opinions' => Opinion::with('user')->where('is_approved', true)->latest()->limit(6)->get(),
        ]);
    }

    public function contact()
    {
        return view('public.contact');
    }

    public function manifest()
    {
        $logo = config('school.logo');
        $size = $logo && is_file(public_path($logo)) ? getimagesize(public_path($logo)) : false;

        return response()->json([
            'name' => config('school.name'),
            'short_name' => config('school.short_name'),
            'description' => 'School management portal for students, guardians, teachers and staff.',
            'start_url' => '/app',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => '#F8F5EE',
            'theme_color' => '#17315C',
            'icons' => [$size
                ? ['src' => asset($logo), 'sizes' => "{$size[0]}x{$size[1]}", 'type' => $size['mime']]
                : ['src' => asset('icon.svg'), 'sizes' => 'any', 'type' => 'image/svg+xml', 'purpose' => 'any maskable'],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json']);
    }

    public function teachers(Request $request)
    {
        $branches = Branch::where('is_active', true)->whereIn('id', User::where('role', 'teacher')->whereIn('id', TeacherProfile::where('show_public', true)->select('user_id'))->select('branch_id'))->orderBy('name')->get();
        $branch = $branches->firstWhere('id', (int) $request->query('branch'));

        return view('public.teachers', [
            'teachers' => TeacherProfile::with('user.branch')->where('show_public', true)
                ->when($branch, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('branch_id', $branch->id)))
                ->orderBy('sort_order')->get(),
            'branches' => $branches,
            'branch' => $branch,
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
