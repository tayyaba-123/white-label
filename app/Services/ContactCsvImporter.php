<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\ContactImport;
use App\Models\Tag;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

/**
 * Validates every CSV row and imports the valid ones. Must run inside the
 * tenant's context (the queued job takes care of that).
 *
 * Expected columns (header row, any order, case-insensitive):
 *   name (required), email, phone, company, tags (separated by ; , or |)
 */
class ContactCsvImporter
{
    public const MAX_ROWS = 5000;

    public const COLUMNS = ['name', 'email', 'phone', 'company', 'tags'];

    public const MAX_REPORTED_ERRORS = 500;

    public function import(ContactImport $import, string $absolutePath): void
    {
        $handle = @fopen($absolutePath, 'r');

        if ($handle === false) {
            throw new RuntimeException('The uploaded file could not be read.');
        }

        try {
            $this->importRows($import, $handle);
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  resource  $handle
     */
    protected function importRows(ContactImport $import, $handle): void
    {
        $header = $this->readHeader($handle);

        $total = $imported = $skipped = 0;
        $errors = [];
        $seenEmails = [];
        $rowNumber = 1; // the header is row 1

        while (($row = fgetcsv($handle, null, ',', '"', '')) !== false) {
            $rowNumber++;

            if ($this->isBlank($row)) {
                continue;
            }

            $total++;

            if ($total > self::MAX_ROWS) {
                $skipped++;
                $this->addError($errors, $rowNumber, 'File exceeds the maximum of '.self::MAX_ROWS.' rows.', []);

                continue;
            }

            $data = $this->mapRow($header, $row);
            $reason = $this->rejectReason($data, $import, $seenEmails);

            if ($reason) {
                $skipped++;
                $this->addError($errors, $rowNumber, $reason, $data);

                continue;
            }

            DB::transaction(function () use ($data, $import) {
                $contact = Contact::create([
                    'user_id' => $import->user_id,
                    'name' => $data['name'],
                    'email' => $data['email'] ?: null,
                    'phone' => $data['phone'] ?: null,
                    'company' => $data['company'] ?: null,
                ]);

                $contact->tags()->sync(Tag::idsFromString($data['tags']));
            });

            if ($data['email']) {
                $seenEmails[mb_strtolower($data['email'])] = true;
            }

            $imported++;
        }

        $import->update([
            'total_rows' => $total,
            'imported_rows' => $imported,
            'skipped_rows' => $skipped,
            'errors' => $errors,
        ]);
    }

    /**
     * @param  resource  $handle
     * @return array<int, string> column index => field name
     */
    protected function readHeader($handle): array
    {
        $raw = fgetcsv($handle, null, ',', '"', '');

        if (! is_array($raw) || $this->isBlank($raw)) {
            throw new RuntimeException('The file is empty.');
        }

        $header = [];

        foreach ($raw as $i => $column) {
            // Strip a UTF-8 BOM that spreadsheet apps like to add.
            $name = strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $column)));

            if (in_array($name, self::COLUMNS, true)) {
                $header[$i] = $name;
            }
        }

        if (! in_array('name', $header, true)) {
            throw new RuntimeException('The header row must contain a "name" column. Expected columns: '.implode(', ', self::COLUMNS).'.');
        }

        return $header;
    }

    /**
     * @return array{name: string, email: string, phone: string, company: string, tags: string}
     */
    protected function mapRow(array $header, array $row): array
    {
        $data = array_fill_keys(self::COLUMNS, '');

        foreach ($header as $i => $field) {
            $data[$field] = trim((string) ($row[$i] ?? ''));
        }

        return $data;
    }

    protected function rejectReason(array $data, ContactImport $import, array $seenEmails): ?string
    {
        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+().\-\s]{5,40}$/'],
            'company' => ['nullable', 'string', 'max:255'],
            'tags' => ['nullable', 'string', 'max:255'],
        ], [
            'phone.regex' => 'The phone number format is invalid.',
        ]);

        if ($validator->fails()) {
            return implode(' ', $validator->errors()->all());
        }

        if ($data['email']) {
            $email = mb_strtolower($data['email']);

            if (isset($seenEmails[$email])) {
                return "Duplicate email {$data['email']} earlier in this file.";
            }

            $exists = Contact::query()
                ->where('user_id', $import->user_id)
                ->whereRaw('lower(email) = ?', [$email])
                ->exists();

            if ($exists) {
                return "You already have a contact with the email {$data['email']}.";
            }
        }

        return null;
    }

    protected function addError(array &$errors, int $row, string $reason, array $data): void
    {
        if (count($errors) < self::MAX_REPORTED_ERRORS) {
            $errors[] = ['row' => $row, 'reason' => $reason, 'data' => $data];
        }
    }

    protected function isBlank(array $row): bool
    {
        return collect($row)->every(fn ($value) => trim((string) $value) === '');
    }
}
