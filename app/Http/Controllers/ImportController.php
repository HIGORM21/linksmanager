<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportRequest;
use App\Jobs\ImportBookmarksJob;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ImportController extends Controller
{
    public function show(): View
    {
        return view('import.index');
    }

    public function store(ImportRequest $request): RedirectResponse
    {
        $file = $request->file('file');
        $path = $file->store('imports');
        $extension = strtolower($file->getClientOriginalExtension());

        ImportBookmarksJob::dispatch(
            $request->user()->id,
            Storage::path($path),
            $extension
        );

        return redirect()->route('import.show')->with('status', 'Importação em processamento. Você verá o resultado no dashboard.');
    }
}
