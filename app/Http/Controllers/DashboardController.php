<?php

namespace App\Http\Controllers;

use App\Models\Upload;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $uploads = Upload::withCount('productImports')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Dashboard', [
            'uploads' => $uploads,
        ]);
    }

    public function show(Upload $upload): Response
    {
        $productImports = $upload->productImports()
            ->latest('row_number')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('ImportDetail', [
            'upload' => $upload,
            'productImports' => $productImports,
        ]);
    }

    public function logs(Upload $upload): Response
    {
        $logs = $upload->errorLogs()
            ->latest()
            ->paginate(50)
            ->withQueryString();

        return Inertia::render('Logs', [
            'upload' => $upload,
            'logs' => $logs,
        ]);
    }
}
