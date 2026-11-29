<?php

namespace App\Services\Files;

use App\Models\BusinessProject;
use App\Models\UploadedFileRecord;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FileStore
{
    private const MAX_PIXELS = 30_000_000;

    public function store(BusinessProject $project, UploadedFile $upload, string $kind): UploadedFileRecord
    {
        // getMimeType() inspects the bytes; the browser-declared type is never trusted.
        $mime = (string) $upload->getMimeType();
        $extension = strtolower($upload->getClientOriginalExtension());
        // CSV has no signature, and systems label it inconsistently: accept any text type.
        if ($extension === 'csv' && (str_starts_with($mime, 'text/') || in_array($mime, ['application/csv', 'application/vnd.ms-excel'], true))) {
            $mime = 'text/csv';
        }
        $rule = config("sitebuilder.uploads.kinds.$kind")[$mime] ?? null;
        if (! $rule || ! in_array($extension, $rule[0], true)) {
            $this->fail('This file type is not allowed here, or its contents do not match its extension.');
        }
        if ($upload->getSize() > $rule[1] * 1024) {
            $this->fail('This file is too large. The limit is '.($rule[1] / 1024).' MB.');
        }
        $head = (string) file_get_contents($upload->getRealPath(), false, null, 0, 8192);
        if ($mime === 'application/pdf' && ! str_starts_with($head, '%PDF-')) {
            $this->fail('This is not a valid PDF file.');
        }
        if ($extension === 'csv' && str_contains($head, "\0")) {
            $this->fail('This is not a valid CSV file.');
        }

        if (str_starts_with($mime, 'image/')) {
            [$contents, $mime, $extension] = $this->reencode($upload->getRealPath(), $mime);
        } else {
            $contents = file_get_contents($upload->getRealPath());
        }

        // The stored name is random; the original name is only ever displayed.
        $path = "projects/{$project->id}/".Str::random(40).'.'.$extension;
        if (! Storage::disk('local')->put($path, $contents)) {
            $this->fail('The file could not be saved. Please try again.');
        }
        $original = preg_replace('/[\x00-\x1f\x7f\/\\\\]+/', ' ', $upload->getClientOriginalName()) ?: 'file';

        return $project->files()->create([
            'kind' => $kind,
            'original_name' => mb_substr($original, 0, 200),
            'disk_path' => $path,
            'mime_type' => $mime,
            'size' => strlen($contents),
            'use_on_site' => false,
        ]);
    }

    public function delete(UploadedFileRecord $file): void
    {
        Storage::disk('local')->delete($file->disk_path);
        $file->delete();
    }

    /**
     * Redrawing the image strips EXIF data (including GPS location) and anything hidden in the file.
     *
     * @return array{0:string,1:string,2:string}
     */
    private function reencode(string $path, string $mime): array
    {
        if (! extension_loaded('gd')) {
            $this->fail('Image uploads need the PHP "gd" extension. Enable it in php.ini.');
        }
        $info = @getimagesize($path);
        if (! $info || $info[0] * $info[1] > self::MAX_PIXELS) {
            $this->fail('This image is damaged or its dimensions are too large.');
        }
        $image = @imagecreatefromstring((string) file_get_contents($path));
        if (! $image) {
            $this->fail('This image could not be read.');
        }
        // Keep phone photos upright before the orientation tag is discarded.
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $angle = match ((int) (@exif_read_data($path)['Orientation'] ?? 1)) {
                3 => 180, 6 => -90, 8 => 90, default => 0,
            };
            if ($angle !== 0) {
                $image = imagerotate($image, $angle, 0);
            }
        }
        if (imagesx($image) > 1920) {
            $image = imagescale($image, 1920);
        }
        imagepalettetotruecolor($image);
        imagesavealpha($image, true);
        ob_start();
        $ok = match ($mime) {
            'image/png' => imagepng($image, null, 8),
            'image/webp' => imagewebp($image, null, 85),
            default => imagejpeg($image, null, 85),
        };
        $bytes = (string) ob_get_clean();
        if (! $ok || $bytes === '') {
            $this->fail('This image could not be processed.');
        }

        return [$bytes, $mime, match ($mime) {
            'image/png' => 'png', 'image/webp' => 'webp', default => 'jpg',
        }];
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
