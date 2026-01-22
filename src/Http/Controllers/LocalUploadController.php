<?php declare(strict_types=1);

namespace LocalTemporaryUpload\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class LocalUploadController
{
    public function __invoke(Request $request): Response
    {
        $path = decrypt($request->query('path'));

        Storage::put($path, $request->getContent());

        return response()->noContent();
    }
}
