<?php

namespace App\Http\Controllers;

use App\Services\ExportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ExportController extends Controller
{
    public function __construct(private ExportService $service) {}

    public function show(): View
    {
        return view('export.index');
    }

    public function html(Request $request): Response
    {
        return response($this->service->toNetscapeHtml($request->user()), 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="bookmarks.html"',
        ]);
    }

    public function csv(Request $request): Response
    {
        return response($this->service->toCsv($request->user()), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="bookmarks.csv"',
        ]);
    }
}
