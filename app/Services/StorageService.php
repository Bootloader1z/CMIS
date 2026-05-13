<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * StorageService — cloud-agnostic file storage abstraction.
 *
 * Uses the FILESYSTEM_DISK env variable to switch between local and S3.
 * All file paths stored in the DB are relative (no host/bucket prefix).
 * Use getUrl() to generate a temporary signed URL for S3 or a public URL for local.
 */
class StorageService
{
    protected string $disk;

    public function __construct()
    {
        $this->disk = config('filesystems.default', 'local');
    }

    /**
     * Store an uploaded file and return its relative path.
     */
    public function store(UploadedFile $file, string $directory = 'attachments'): string
    {
        $filename = Str::uuid().'.'.$file->getClientOriginalExtension();
        $path = $file->storeAs($directory, $filename, [
            'disk'       => $this->disk,
            'visibility' => 'private',
        ]);

        return $path;
    }

    /**
     * Delete a file by its stored relative path.
     */
    public function delete(string $path): bool
    {
        if (Storage::disk($this->disk)->exists($path)) {
            return Storage::disk($this->disk)->delete($path);
        }
        return false;
    }

    /**
     * Get a URL for the file.
     * - S3: returns a temporary signed URL (15 min expiry).
     * - Local: returns the public URL via storage symlink.
     */
    public function getUrl(string $path, int $expiryMinutes = 15): string
    {
        if ($this->disk === 's3' || $this->disk === 'cloud') {
            return Storage::disk($this->disk)->temporaryUrl(
                $path,
                now()->addMinutes($expiryMinutes)
            );
        }

        return Storage::disk($this->disk)->url($path);
    }

    /**
     * Check if a file exists.
     */
    public function exists(string $path): bool
    {
        return Storage::disk($this->disk)->exists($path);
    }

    /**
     * Move a file from one path to another on the same disk.
     */
    public function move(string $from, string $to): bool
    {
        return Storage::disk($this->disk)->move($from, $to);
    }
}
