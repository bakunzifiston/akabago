<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Services;

use App\Modules\Curriculum\Models\Language;
use Illuminate\Support\Facades\DB;

/**
 * Parses and validates a curriculum CSV completely BEFORE anything is written.
 *
 * Every problem is reported with its line number. Nothing is guessed: official codes are copied only if the
 * file supplies them, grade levels must already exist, and a file with any error imports nothing.
 *
 * Columns: type, code, name_<language code> (one or more), official_code, parent_code, domain, kind,
 * area_code, competency_code, grade_level_code, outcome_type, skill_codes (separated by ;),
 * source_reference, sequence.   type is one of: learning_area, competency, skill, outcome.
 */
final class CurriculumCsvParser
{
    public const MAX_ROWS = 5000;

    private const FIXED_COLUMNS = ['type', 'code', 'official_code', 'parent_code', 'domain', 'kind', 'area_code', 'competency_code', 'grade_level_code', 'outcome_type', 'skill_codes', 'source_reference', 'sequence'];

    private const TYPES = ['learning_area', 'competency', 'skill', 'outcome'];

    /** @param  array<string, scalar>  $params */
    private function t(string $key, array $params = []): string
    {
        return (string) __($key, $params);
    }

    /**
     * @return array{rows: list<array<string, string>>, errors: list<string>, languages: list<string>}
     */
    public function parse(string $contents): array
    {
        $errors = [];

        if (! mb_check_encoding($contents, 'UTF-8') || str_contains($contents, "\0")) {
            return ['rows' => [], 'errors' => [$this->t('curriculum.import.not_utf8')], 'languages' => []];
        }

        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents) ?? $contents;
        $lines = preg_split('/\r\n|\n|\r/', trim($contents)) ?: [];

        if (count($lines) < 2) {
            return ['rows' => [], 'errors' => [$this->t('curriculum.import.empty')], 'languages' => []];
        }

        if (count($lines) - 1 > self::MAX_ROWS) {
            return ['rows' => [], 'errors' => [$this->t('curriculum.import.too_many_rows', ['max' => self::MAX_ROWS])], 'languages' => []];
        }

        $header = array_map(fn (?string $h): string => strtolower(trim((string) $h)), str_getcsv((string) array_shift($lines), ',', '"', ''));

        $nameLanguages = Language::query()->where(fn ($q) => $q->where('is_ui_language', true)->orWhere('is_content_language', true))->pluck('code')->all();
        $allowedNames = array_map(fn (string $c): string => 'name_'.$c, $nameLanguages);

        foreach ($header as $column) {
            if (! in_array($column, self::FIXED_COLUMNS, true) && ! in_array($column, $allowedNames, true)) {
                $errors[] = $this->t('curriculum.import.unknown_column', ['column' => $column]);
            }
        }
        foreach (['type', 'code'] as $required) {
            if (! in_array($required, $header, true)) {
                $errors[] = $this->t('curriculum.import.missing_column', ['column' => $required]);
            }
        }
        if (! array_intersect($header, $allowedNames)) {
            $errors[] = $this->t('curriculum.import.no_name_column');
        }
        if ($errors !== []) {
            return ['rows' => [], 'errors' => $errors, 'languages' => []];
        }

        $rows = [];
        $seen = [];
        foreach ($lines as $i => $line) {
            $lineNo = $i + 2;
            if (trim($line) === '') {
                continue;
            }

            $cells = str_getcsv($line, ',', '"', '');
            if (count($cells) !== count($header)) {
                $errors[] = $this->t('curriculum.import.column_count', ['line' => $lineNo, 'expected' => count($header), 'found' => count($cells)]);

                continue;
            }

            $row = array_map(fn (?string $v): string => trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $v)), array_combine($header, $cells));
            $row['_line'] = (string) $lineNo;

            $this->validateRow($row, $allowedNames, $errors);

            $key = ($row['type'] ?? '').'|'.($row['code'] ?? '');
            if (isset($seen[$key])) {
                $errors[] = $this->t('curriculum.import.duplicate_code', ['line' => $lineNo, 'code' => $row['code'] ?? '', 'first' => $seen[$key]]);
            }
            $seen[$key] = $lineNo;

            $rows[] = $row;
        }

        if ($errors === []) {
            $this->validateReferences($rows, $errors);
        }

        return ['rows' => $errors === [] ? $rows : [], 'errors' => $errors, 'languages' => array_map(fn (string $c): string => substr($c, 5), array_values(array_intersect($header, $allowedNames)))];
    }

    /**
     * @param  array<string, string>  $row
     * @param  list<string>  $nameColumns
     * @param  list<string>  $errors
     */
    private function validateRow(array $row, array $nameColumns, array &$errors): void
    {
        $line = (int) $row['_line'];
        $fail = function (string $key, array $params = []) use (&$errors, $line): void {
            $errors[] = $this->t("curriculum.import.{$key}", ['line' => $line, ...$params]);
        };

        if (! in_array($row['type'] ?? '', self::TYPES, true)) {
            $fail('bad_type', ['type' => $row['type'] ?? '']);

            return;
        }
        if (preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,59}$/', $row['code'] ?? '') !== 1) {
            $fail('bad_code', ['code' => $row['code'] ?? '']);
        }

        $named = false;
        foreach ($nameColumns as $column) {
            if (($row[$column] ?? '') !== '') {
                $named = true;
                if (mb_strlen($row[$column]) > 500) {
                    $fail('name_too_long', ['column' => $column]);
                }
            }
        }
        if (! $named) {
            $fail('no_name');
        }

        foreach (['official_code' => 60, 'source_reference' => 255] as $column => $max) {
            if (mb_strlen($row[$column] ?? '') > $max) {
                $fail('too_long', ['column' => $column, 'max' => $max]);
            }
        }
        if (($row['sequence'] ?? '') !== '' && preg_match('/^\d{1,6}$/', $row['sequence']) !== 1) {
            $fail('bad_sequence');
        }

        if ($row['type'] === 'learning_area' && ! in_array($row['domain'] ?? '', ['literacy', 'numeracy', 'other'], true)) {
            $fail('bad_domain');
        } elseif ($row['type'] === 'competency' && ! in_array($row['kind'] ?? '', ['subject', 'generic'], true)) {
            $fail('bad_kind');
        } elseif ($row['type'] === 'skill' && ($row['competency_code'] ?? '') === '') {
            $fail('skill_needs_competency');
        } elseif ($row['type'] === 'outcome' && (($row['area_code'] ?? '') === '' || ($row['grade_level_code'] ?? '') === '' || ($row['outcome_type'] ?? '') === '')) {
            $fail('outcome_needs_fields');
        }
    }

    /**
     * Checks that every reference points at something that exists, now that all rows are known.
     *
     * @param  list<array<string, string>>  $rows
     * @param  list<string>  $errors
     */
    private function validateReferences(array $rows, array &$errors): void
    {
        $codes = [];
        foreach ($rows as $row) {
            $codes[$row['type']][$row['code']] = true;
        }
        $grades = DB::table('grade_levels')->pluck('code')->flip()->all();

        foreach ($rows as $row) {
            $line = (int) $row['_line'];
            $check = function (string $column, string $type) use ($row, $codes, $line, &$errors): void {
                $value = $row[$column] ?? '';
                if ($value !== '' && ! isset($codes[$type][$value])) {
                    $errors[] = $this->t('curriculum.import.unknown_reference', ['line' => $line, 'column' => $column, 'code' => $value, 'type' => $type]);
                }
            };

            $parentType = ['learning_area' => 'learning_area', 'competency' => 'competency', 'outcome' => 'outcome'][$row['type']] ?? null;
            if ($parentType !== null) {
                $check('parent_code', $parentType);
            }
            if (in_array($row['type'], ['competency', 'outcome'], true)) {
                $check('area_code', 'learning_area');
            }
            if ($row['type'] === 'skill') {
                $check('competency_code', 'competency');
            }
            if ($row['type'] === 'outcome') {
                if (! isset($grades[$row['grade_level_code']])) {
                    $errors[] = $this->t('curriculum.import.unknown_grade', ['line' => $line, 'code' => $row['grade_level_code']]);
                }
                foreach (array_filter(array_map('trim', explode(';', $row['skill_codes'] ?? ''))) as $skillCode) {
                    if (! isset($codes['skill'][$skillCode])) {
                        $errors[] = $this->t('curriculum.import.unknown_reference', ['line' => $line, 'column' => 'skill_codes', 'code' => $skillCode, 'type' => 'skill']);
                    }
                }
            }
            if (($row['parent_code'] ?? '') === $row['code']) {
                $errors[] = $this->t('curriculum.import.self_parent', ['line' => $line]);
            }
        }
    }
}
