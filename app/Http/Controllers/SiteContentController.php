<?php

namespace App\Http\Controllers;

use App\Models\CampusFacility;
use App\Models\CampusSection;
use App\Models\Faq;
use App\Models\GalleryItem;
use App\Models\HomeHero;
use App\Models\Inquiry;
use App\Models\Opinion;
use App\Models\SchoolSetting;
use Illuminate\Http\Request;

/** Admin: campus section, gallery, FAQ, opinions and inquiries; guardians/teachers: submit opinions. */
class SiteContentController extends Controller
{
    // ---- school settings -------------------------------------------------

    public function settings()
    {
        return view('admin.site.settings');
    }

    public function settingsUpdate(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'name_bn' => 'required|string|max:120',
            'short_name' => 'required|string|max:30',
            'tagline' => 'nullable|string|max:60',
            'motto' => 'nullable|string|max:80',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:120',
            'address' => 'nullable|string|max:200',
            'address_bn' => 'nullable|string|max:200',
            'facebook' => 'nullable|url:http,https|max:255',
            'youtube' => 'nullable|url:http,https|max:255',
            'linkedin' => 'nullable|url:http,https|max:255',
            'logo' => 'nullable|image|extensions:png,jpg,jpeg,webp|max:2048',
        ]);
        unset($data['logo']);

        $setting = SchoolSetting::firstOrNew();
        if ($request->hasFile('logo') || $request->boolean('remove_logo')) {
            delete_upload($setting->logo);
            $data['logo'] = $request->hasFile('logo') ? store_upload($request->file('logo'), 'logo') : null;
        }
        $setting->fill($data)->save();

        return back()->with('ok', __('Saved.'));
    }

    // ---- hero banner -----------------------------------------------------

    public function hero()
    {
        return view('admin.site.hero', ['hero' => HomeHero::firstOrNew()]);
    }

    public function heroUpdate(Request $request)
    {
        $request->validate(['image' => 'nullable|image|extensions:jpg,jpeg,png,webp|max:6144']);

        $hero = HomeHero::firstOrNew();
        if ($request->hasFile('image') || $request->boolean('remove_image')) {
            delete_upload($hero->image);
            $hero->image = $request->hasFile('image') ? store_upload($request->file('image'), 'hero') : null;
            $hero->save();
        }

        return back()->with('ok', __('Saved.'));
    }

    // ---- campus & facilities ---------------------------------------------

    public function campus()
    {
        return view('admin.site.campus', [
            'section' => CampusSection::firstOrNew(),
            'facilities' => CampusFacility::ordered()->get(),
        ]);
    }

    public function campusUpdate(Request $request)
    {
        $data = $request->validate([
            'youtube_url' => ['nullable', 'string', 'max:255', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! CampusSection::youtubeIdFrom($value)) {
                    $fail(__('Enter a valid YouTube video link.'));
                }
            }],
            'image' => 'nullable|image|extensions:jpg,jpeg,png,webp|max:6144',
            'badge' => 'nullable|string|max:80',
            'badge_bn' => 'nullable|string|max:80',
            'title' => 'nullable|string|max:120',
            'title_bn' => 'nullable|string|max:120',
            'description' => 'nullable|string|max:400',
            'description_bn' => 'nullable|string|max:400',
        ]);
        unset($data['image']);

        $section = CampusSection::firstOrNew();
        if ($request->hasFile('image') || $request->boolean('remove_image')) {
            delete_upload($section->image);
            $data['image'] = $request->hasFile('image') ? store_upload($request->file('image'), 'campus') : null;
        }
        $section->fill($data)->save();

        return back()->with('ok', __('Saved.'));
    }

    public function facilityStore(Request $request)
    {
        $data = $request->validate([
            'facility_title' => 'required|string|max:60',
            'facility_title_bn' => 'nullable|string|max:60',
            'facility_image' => 'required|image|extensions:jpg,jpeg,png,webp|max:6144',
        ]);
        CampusFacility::create([
            'title' => $data['facility_title'],
            'title_bn' => $data['facility_title_bn'] ?? null,
            'image' => store_upload($request->file('facility_image'), 'campus'),
            'sort_order' => CampusFacility::max('sort_order') + 1,
        ]);

        return back()->with('ok', __('Photo added.'));
    }

    public function facilityDestroy(CampusFacility $facility)
    {
        delete_upload($facility->image);
        $facility->delete();

        return back()->with('ok', __('Deleted.'));
    }

    // ---- gallery ---------------------------------------------------------

    public function gallery()
    {
        return view('admin.site.gallery', ['items' => GalleryItem::orderBy('sort_order')->orderByDesc('id')->get()]);
    }

    public function galleryStore(Request $request)
    {
        $data = $request->validate([
            'title' => 'nullable|string|max:150',
            'title_bn' => 'nullable|string|max:150',
            'category' => 'nullable|string|max:60',
            'image' => 'nullable|image|max:6144',
            'image_url' => 'nullable|url|max:500',
        ]);
        if (! $request->hasFile('image') && empty($data['image_url'])) {
            return back()->withErrors(['image' => __('Upload an image or provide an image URL.')])->withInput();
        }
        GalleryItem::create([
            'title' => $data['title'] ?? null,
            'title_bn' => $data['title_bn'] ?? null,
            'category' => $data['category'] ?: 'school-life',
            'image' => $request->hasFile('image') ? store_upload($request->file('image'), 'gallery') : $data['image_url'],
        ]);

        return back()->with('ok', __('Photo added.'));
    }

    public function galleryDestroy(GalleryItem $item)
    {
        delete_upload($item->image);
        $item->delete();

        return back()->with('ok', __('Deleted.'));
    }

    // ---- faq -------------------------------------------------------------

    public function faqs()
    {
        return view('admin.site.faqs', ['faqs' => Faq::orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function faqSave(Request $request, ?Faq $faq = null)
    {
        $data = $request->validate([
            'question' => 'required|string|max:255',
            'question_bn' => 'nullable|string|max:255',
            'answer' => 'required|string|max:3000',
            'answer_bn' => 'nullable|string|max:3000',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active', true);
        ($faq ?? new Faq)->fill($data)->save();

        return back()->with('ok', __('Saved.'));
    }

    public function faqDestroy(Faq $faq)
    {
        $faq->delete();

        return back()->with('ok', __('Deleted.'));
    }

    // ---- opinions --------------------------------------------------------

    public function opinionForm(Request $request)
    {
        return view('opinions.form', ['mine' => Opinion::where('user_id', $request->user()->id)->latest()->get()]);
    }

    public function opinionStore(Request $request)
    {
        $data = $request->validate(['body' => 'required|string|min:10|max:1000', 'rating' => 'required|integer|min:1|max:5']);
        Opinion::create($data + ['user_id' => $request->user()->id, 'is_approved' => false]);

        return back()->with('ok', __('Thank you! Your opinion will be shown after approval.'));
    }

    public function opinions()
    {
        return view('admin.site.opinions', ['opinions' => Opinion::with('user')->latest()->get()]);
    }

    public function opinionToggle(Opinion $opinion)
    {
        $opinion->update(['is_approved' => ! $opinion->is_approved]);

        return back()->with('ok', __('Saved.'));
    }

    public function opinionDestroy(Request $request, Opinion $opinion)
    {
        abort_unless($request->user()->hasRole('admin') || $opinion->user_id === $request->user()->id, 403);
        $opinion->delete();

        return back()->with('ok', __('Deleted.'));
    }

    // ---- inquiries -------------------------------------------------------

    public function inquiries()
    {
        return view('admin.site.inquiries', ['inquiries' => Inquiry::latest()->paginate(20)]);
    }

    public function inquiryToggle(Inquiry $inquiry)
    {
        $inquiry->update(['is_handled' => ! $inquiry->is_handled]);

        return back()->with('ok', __('Saved.'));
    }

    public function inquiryDestroy(Inquiry $inquiry)
    {
        $inquiry->delete();

        return back()->with('ok', __('Deleted.'));
    }
}
