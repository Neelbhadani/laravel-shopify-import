<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessCsvImport;
use App\Models\Upload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UploadController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Upload');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'], // 10MB max
        ]);

        $file = $request->file('csv_file');
        $storedPath = $file->store('csv-uploads');

        $upload = Upload::create([
            'original_filename' => $file->getClientOriginalName(),
            'stored_path' => $storedPath,
            'status' => 'pending',
        ]);

        ProcessCsvImport::dispatch($upload);

        return redirect()
            ->route('dashboard')
            ->with('success', "'{$upload->original_filename}' uploaded and queued for processing.");
    }
}
