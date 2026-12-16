<?php

namespace App\Modules\Core\Http\Controllers;

use App\Modules\Core\Models\Document;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController
{
    use AuthorizesRequests;

    public function __invoke(Request $request, Document $document): StreamedResponse
    {
        $this->authorize('view', $document);

        return $document->download();
    }
}
