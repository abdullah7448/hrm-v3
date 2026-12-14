<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Personal documents (NID, resume, certificates, deed paper, IQ PDF) are kept on the
 * private "local" disk (storage/app/private) and are only served through authorised
 * routes. Files uploaded before this change may still live on the "public" disk; they
 * are read from there as a fallback until `php artisan documents:make-private` moves them.
 */
class SecureDocuments
{
    public const DISK = 'local';

    /** Route field name => model column, for employees (users table). */
    public const EMPLOYEE_FIELDS = [
        'resume' => 'resume_path',
        'nid' => 'nid_path',
        'certificate' => 'certificate_path',
        'iq_pdf' => 'iq_pdf_path',
        'deed_paper' => 'deed_paper_path',
    ];

    /** Route field name => model column, for job candidates. */
    public const CANDIDATE_FIELDS = [
        'resume' => 'resume_path',
        'nid' => 'nid_path',
        'certificate' => 'certificate_path',
    ];

    public static function store(UploadedFile $file, string $directory): string
    {
        return $file->store($directory, self::DISK);
    }

    public static function delete(?string $path): void
    {
        if (blank($path)) {
            return;
        }

        Storage::disk(self::DISK)->delete($path);
        Storage::disk('public')->delete($path);
    }

    public static function exists(?string $path): bool
    {
        return filled($path)
            && (Storage::disk(self::DISK)->exists($path) || Storage::disk('public')->exists($path));
    }

    public static function response(?string $path): StreamedResponse
    {
        abort_if(blank($path) || str_contains($path, '..'), 404);

        foreach ([self::DISK, 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return Storage::disk($disk)->response($path, basename($path), [
                    'X-Content-Type-Options' => 'nosniff',
                    'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox",
                    'Cache-Control' => 'private, no-store',
                ]);
            }
        }

        abort(404);
    }

    /** Move a legacy file from the public disk to the private disk. Returns true when moved. */
    public static function moveToPrivate(?string $path): bool
    {
        if (blank($path) || ! Storage::disk('public')->exists($path)) {
            return false;
        }

        if (! Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->put($path, Storage::disk('public')->get($path));
        }

        Storage::disk('public')->delete($path);

        return true;
    }
}
