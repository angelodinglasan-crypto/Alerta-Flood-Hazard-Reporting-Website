<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class ResidentController extends Controller
{
    public function index(): View
    {
        $residents = DB::table('barangay_residents')
            ->orderBy('full_name')
            ->paginate(50);

        return view('dashboard.superadmin.residents', compact('residents'));
    }

    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'resident_file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);
        $file = $validated['resident_file'];
        $residents = $this->parseResidentCsv($file);

        if ($residents === []) {
            throw ValidationException::withMessages([
                'resident_file' => __('The resident list does not contain any data rows.'),
            ]);
        }

        $now = now();
        $sourceFile = Str::limit(basename($file->getClientOriginalName()), 255, '');
        $rows = array_map(fn (array $resident): array => $resident + [
            'source_file' => $sourceFile,
            'imported_by' => Auth::id(),
            'created_at' => $now,
            'updated_at' => $now,
        ], $residents);

        DB::table('barangay_residents')->upsert(
            $rows,
            ['normalized_name', 'normalized_contact'],
            ['full_name', 'sitio', 'contact_number', 'source_file', 'imported_by', 'updated_at'],
        );

        return back()->with('success', count($rows).' '.__('resident records imported or updated.'));
    }

    /**
     * @return array<int, array{full_name: string, normalized_name: string, sitio: ?string, contact_number: ?string, normalized_contact: ?string}>
     */
    private function parseResidentCsv(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'rb');

        if ($handle === false) {
            throw new RuntimeException('Unable to read the uploaded resident list.');
        }

        try {
            $headers = fgetcsv($handle, null, ',', '"', '\\');

            if ($headers === false) {
                throw ValidationException::withMessages([
                    'resident_file' => __('The resident list must include a header row.'),
                ]);
            }

            $headerIndexes = [];
            foreach ($headers as $index => $header) {
                $normalizedHeader = Str::of((string) $header)
                    ->replace("\u{FEFF}", '')
                    ->trim()
                    ->lower()
                    ->replace([' ', '-'], '_')
                    ->toString();
                $headerIndexes[$normalizedHeader] = $index;
            }

            $nameIndex = $headerIndexes['full_name'] ?? $headerIndexes['name'] ?? null;
            $sitioIndex = $headerIndexes['sitio'] ?? null;
            $contactIndex = $headerIndexes['contact_number'] ?? $headerIndexes['phone'] ?? null;

            if ($nameIndex === null) {
                throw ValidationException::withMessages([
                    'resident_file' => __('The resident list must include a full_name column.'),
                ]);
            }

            $residents = [];
            $rowNumber = 1;

            while (($row = fgetcsv($handle, null, ',', '"', '\\')) !== false) {
                $rowNumber++;
                $fullName = trim((string) ($row[$nameIndex] ?? ''));
                $sitio = $sitioIndex === null ? '' : trim((string) ($row[$sitioIndex] ?? ''));
                $contactNumber = $contactIndex === null ? '' : trim((string) ($row[$contactIndex] ?? ''));

                if ($fullName === '' && $sitio === '' && $contactNumber === '') {
                    continue;
                }

                if ($fullName === '' || mb_strlen($fullName) > 150 || mb_strlen($sitio) > 100 || mb_strlen($contactNumber) > 20) {
                    throw ValidationException::withMessages([
                        'resident_file' => "Resident data on row {$rowNumber} is incomplete or too long.",
                    ]);
                }

                $normalizedContact = $contactNumber === ''
                    ? null
                    : preg_replace('/\D+/', '', $contactNumber);

                $residents[] = [
                    'full_name' => $fullName,
                    'normalized_name' => Str::lower(Str::squish($fullName)),
                    'sitio' => $sitio === '' ? null : $sitio,
                    'contact_number' => $contactNumber === '' ? null : $contactNumber,
                    'normalized_contact' => $normalizedContact === '' ? null : $normalizedContact,
                ];

                if (count($residents) > 10000) {
                    throw ValidationException::withMessages([
                        'resident_file' => __('A resident list may contain no more than 10,000 rows.'),
                    ]);
                }
            }

            return $residents;
        } finally {
            fclose($handle);
        }
    }
}
