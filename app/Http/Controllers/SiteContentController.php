<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\GalleryItem;
use App\Models\Inquiry;
use App\Models\Opinion;
use Illuminate\Http\Request;

/** Admin: gallery, FAQ, opinions and inquiries; guardians/teachers: submit opinions. */
class SiteContentController extends Controller
{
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
