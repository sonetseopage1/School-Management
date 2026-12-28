<?php

namespace App\Services;

use App\Models\StudyResource;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mpdf\Mpdf;
use ZipArchive;

/** Stores the private study files and builds the public demo (first pages / watermarked image). */
class StudyResourceFileService
{
    /**
     * @return array{file_path: string, file_name: string, mime: ?string, file_size: int}
     */
    public function storePrivate(UploadedFile $file): array
    {
        $name = Str::random(40).'.'.strtolower($file->getClientOriginalExtension());

        return [
            'file_path' => $file->storeAs('files', $name, 'study'),
            'file_name' => $file->getClientOriginalName(),
            'mime' => $file->getClientMimeType(),
            'file_size' => (int) $file->getSize(),
        ];
    }

    /** Best-effort page count of a stored file (PDF pages, slides, 1 for an image). */
    public function pageCount(string $type, string $storedPath): ?int
    {
        $full = Storage::disk('study')->path($storedPath);

        return match ($type) {
            'image' => 1,
            'pdf' => $this->pdfPages($full),
            'pptx' => $this->slideCount($full),
            default => null,
        };
    }

    /**
     * Builds the demo from the resource's first file and stores its public path on the model (not saved).
     * Returns false when a demo should exist but could not be made.
     */
    public function buildDemo(StudyResource $resource, ?string $storedPath, ?string $type): bool
    {
        if ($resource->demo_is_custom || ! $storedPath) {
            return true;
        }

        $full = Storage::disk('study')->path($storedPath);

        try {
            if ($type === 'pdf') {
                $this->pdfDemo($resource, $full);
            } elseif ($type === 'image') {
                $this->imageDemo($resource, $full);
            } elseif ($type === 'pptx') {
                $this->pptxCover($resource, $full);
            }
        } catch (\Throwable $e) {
            Log::warning('Study resource demo failed', ['resource' => $resource->id, 'error' => $e->getMessage()]);

            return false;
        }

        return true;
    }

    /** File names inside a zip, shown as a table of contents. */
    public function zipEntries(string $full): array
    {
        $zip = new ZipArchive;
        if ($zip->open($full) !== true) {
            return [];
        }

        $out = [];
        for ($i = 0; $i < $zip->numFiles && count($out) < 500; $i++) {
            $stat = $zip->statIndex($i);
            if (! str_ends_with($stat['name'], '/')) {
                $out[] = ['name' => $stat['name'], 'size' => $stat['size']];
            }
        }
        $zip->close();

        return $out;
    }

    private function mpdf(): Mpdf
    {
        $tmp = storage_path('app/mpdf');
        if (! is_dir($tmp)) {
            mkdir($tmp, 0777, true);
        }

        return new Mpdf(['tempDir' => $tmp, 'mode' => 'utf-8']);
    }

    private function pdfPages(string $full): ?int
    {
        if (! is_file($full) || filesize($full) > 40 * 1048576) {
            return null;
        }

        try {
            return $this->mpdf()->setSourceFile($full) ?: null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function slideCount(string $full): ?int
    {
        $zip = new ZipArchive;
        if ($zip->open($full) !== true) {
            return null;
        }

        $slides = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            if (preg_match('#^ppt/slides/slide\d+\.xml$#', $zip->getNameIndex($i))) {
                $slides++;
            }
        }
        $zip->close();

        return $slides ?: null;
    }

    private function watermark(): string
    {
        return config('school.short_name').' Preview';
    }

    private function publicPath(string $dir, string $extension): array
    {
        $directory = public_path('uploads/study/'.$dir);
        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }
        $name = Str::random(30).'.'.$extension;

        return [$directory.DIRECTORY_SEPARATOR.$name, 'uploads/study/'.$dir.'/'.$name];
    }

    private function pdfDemo(StudyResource $resource, string $full): void
    {
        $mpdf = $this->mpdf();
        $total = $mpdf->setSourceFile($full);
        $take = min(max((int) $resource->preview_pages, 1), $total);

        $mpdf->SetWatermarkText($this->watermark(), 0.08);
        $mpdf->showWatermarkText = true;

        for ($i = 1; $i <= $take; $i++) {
            $template = $mpdf->importPage($i);
            $size = $mpdf->getTemplateSize($template);
            $mpdf->AddPageByArray([
                'orientation' => $size['width'] > $size['height'] ? 'L' : 'P',
                'sheet-size' => [$size['width'], $size['height']],
                'margin-left' => 0,
                'margin-right' => 0,
                'margin-top' => 0,
                'margin-bottom' => 0,
            ]);
            $mpdf->useTemplate($template, 0, 0, $size['width'], $size['height']);
        }

        [$disk, $relative] = $this->publicPath('demos', 'pdf');
        file_put_contents($disk, $mpdf->Output('', 'S'));
        delete_upload($resource->demo_path);
        $resource->demo_path = $relative;
    }

    private function imageDemo(StudyResource $resource, string $full): void
    {
        $info = getimagesize($full);
        $image = match ($info[2] ?? null) {
            IMAGETYPE_PNG => imagecreatefrompng($full),
            IMAGETYPE_GIF => imagecreatefromgif($full),
            IMAGETYPE_WEBP => imagecreatefromwebp($full),
            default => imagecreatefromjpeg($full),
        };

        $width = imagesx($image);
        if ($width > 900) {
            $image = imagescale($image, 900);
        }
        $w = imagesx($image);
        $h = imagesy($image);

        $font = base_path('vendor/mpdf/mpdf/ttfonts/DejaVuSans-Bold.ttf');
        $color = imagecolorallocatealpha($image, 255, 255, 255, 60);
        $size = max(18, (int) ($w / 14));
        $text = $this->watermark();
        if (is_file($font)) {
            $box = imagettfbbox($size, 30, $font, $text);
            imagettftext($image, $size, 30, (int) (($w - abs($box[2] - $box[0])) / 2), (int) (($h + abs($box[7] - $box[1])) / 2), $color, $font, $text);
        } else {
            imagestring($image, 5, 10, 10, $text, $color);
        }

        [$disk, $relative] = $this->publicPath('demos', 'jpg');
        imagejpeg($image, $disk, 70);
        delete_upload($resource->demo_path);
        $resource->demo_path = $relative;
    }

    /** A .pptx is a zip; most files embed a slide-1 thumbnail to use as the cover. */
    private function pptxCover(StudyResource $resource, string $full): void
    {
        $zip = new ZipArchive;
        if ($zip->open($full) !== true || $resource->cover_path) {
            return;
        }

        foreach (['docProps/thumbnail.jpeg' => 'jpg', 'docProps/thumbnail.png' => 'png'] as $entry => $extension) {
            $data = $zip->getFromName($entry);
            if ($data !== false) {
                [$disk, $relative] = $this->publicPath('covers', $extension);
                file_put_contents($disk, $data);
                $resource->cover_path = $relative;
                break;
            }
        }
        $zip->close();
    }
}
