<?php
namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

class FileController
{
    /** Private client uploads, served only to signed-in staff with enquiry access. */
    public function enquiryUpload(string $path)
    {
        $path = base64_decode($path, true) ?: '';
        abort_unless(str_starts_with($path, 'enquiry-uploads/') && ! str_contains($path, '..') && Storage::disk('local')->exists($path), 404);
        return Storage::disk('local')->download($path);
    }
}
