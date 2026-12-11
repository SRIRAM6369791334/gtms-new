<?php

namespace App\Http\Middleware;

use App\Models\ChunkedUpload;
use App\Services\ChunkedUploadService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Large files (over ~20 MB, up to 50 GB) are sent by public/js/gtms-large-upload.js in chunks
 * through /api/upload/chunk. The form then carries only "__chunked[<field>]" = upload token.
 * Here each token becomes a normal uploaded file under <field>, so every upload endpoint reads it
 * with $request->file('<field>') exactly as if the browser had posted the file itself.
 */
class MergeChunkedUploads
{
    public function handle(Request $request, Closure $next): Response
    {
        $chunked = $request->input('__chunked');
        if (!is_array($chunked) || !$chunked || !Auth::check()) {
            return $next($request);
        }

        foreach ($chunked as $field => $tokens) {
            $files = $this->resolve($field, $tokens);
            $existing = $request->files->get($field);
            if (is_array($files) && is_array($existing)) {
                // a list field (files[]): keep the small files the browser sent beside the chunked ones
                $files = array_is_list($files) && array_is_list($existing)
                    ? array_merge($existing, $files)
                    : array_replace_recursive($existing, $files);
            }
            $request->files->set($field, $files);
        }
        $request->request->remove('__chunked');

        return $next($request);
    }

    /** @return UploadedFile|array<UploadedFile|array> */
    private function resolve(string $field, $tokens)
    {
        if (is_array($tokens)) {
            return array_map(fn ($t) => $this->resolve($field, $t), $tokens);
        }

        $upload = ChunkedUpload::where('upload_token', (string) $tokens)->where('user_id', Auth::id())->first();
        if (!$upload) {
            throw ValidationException::withMessages([$field => 'The uploaded file was not found. Please upload it again.']);
        }
        $path = $upload->isAssembled()
            ? $upload->file_path
            : app(ChunkedUploadService::class)->assembleFile($upload->upload_token)['file_path'];

        $abs = public_path(ltrim((string) $path, '/'));
        if (!is_file($abs)) {
            throw ValidationException::withMessages([$field => 'The uploaded file was not found. Please upload it again.']);
        }

        // test mode: the file was not posted by PHP itself, so move() renames it instead of move_uploaded_file()
        return new UploadedFile($abs, (string) ($upload->original_name ?: basename($abs)), $upload->mime_type ?: null, UPLOAD_ERR_OK, true);
    }
}
