<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductImport;
use App\Services\ProductCsvImporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Admin > Products > Import from CSV: upload, then the page runs the import batch by batch. */
class ProductImportController extends Controller
{
    public function index()
    {
        return view('admin.products.import', [
            'imports' => ProductImport::with('user:id,name')->latest()->take(10)->get(),
            'columns' => ProductCsvImporter::COLUMNS,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:20480', 'mimes:csv,txt', 'mimetypes:text/csv,text/plain,application/csv,application/vnd.ms-excel'],
            'replace_images' => 'nullable|boolean',
        ], ['file.mimes' => 'Upload a CSV file. In Excel use File > Save As > CSV UTF-8.']);

        $path = $request->file('file')->store('imports', 'local');
        [$header, $rows] = ProductCsvImporter::read(storage_path('app/private/'.$path));
        $missing = array_diff(['name', 'price'], $header);
        if ($missing) {
            throw ValidationException::withMessages(['file' => 'The file needs these columns: '.implode(', ', $missing).'. Download the template to see every column.']);
        }
        if (! $rows) {
            throw ValidationException::withMessages(['file' => 'The file has a header but no product rows.']);
        }

        $import = ProductImport::create([
            'user_id' => $request->user()->id,
            'file' => $path,
            'original_name' => mb_substr($request->file('file')->getClientOriginalName(), 0, 190),
            'total' => count($rows),
            'replace_images' => (bool) ($data['replace_images'] ?? false),
        ]);

        return redirect()->route('admin.products.import', ['run' => $import->id]);
    }

    /** One batch; the page keeps calling until the import is done. */
    public function run(ProductImport $import, ProductCsvImporter $importer): JsonResponse
    {
        if (! $import->isDone()) {
            @set_time_limit(120);
            $importer->runBatch($import);
        }

        return response()->json([
            'processed' => $import->processed,
            'total' => $import->total,
            'created' => $import->created,
            'updated' => $import->updated,
            'failed' => $import->failed,
            'done' => $import->isDone(),
            'errors' => array_slice($import->errors ?? [], -5),
        ]);
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ProductCsvImporter::COLUMNS);
            fputcsv($out, ['Heartleaf 77% Soothing Toner', 'ANUA-TONER-250', 'Anua', 'Toner', '', '2750', '2350', '25', '250ml', 'A calming toner for sensitive skin.', '<p>Soothes redness and balances oily skin.</p>', 'https://example.com/images/toner.jpg', 'https://example.com/images/toner-2.jpg|https://example.com/images/toner-3.jpg', 'sensitive,oily', '1900', '6', '1']);
            fclose($out);
        }, 'product-import-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
