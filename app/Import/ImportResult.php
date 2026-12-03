<?php

namespace App\Import;

class ImportResult
{
    /**
     * @param  list<array{line: int, message: string}>  $errors
     * @param  list<array{line: int, message: string, code?: string}>  $skipped
     */
    public function __construct(
        public int $created = 0,
        public int $updated = 0,
        public int $skippedCount = 0,
        public array $errors = [],
        public array $skipped = [],
        public bool $wouldCommit = false,
    ) {}

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }

    public function addError(int $line, string $message): void
    {
        $this->errors[] = ['line' => $line, 'message' => $message];
    }

    public function addSkipped(int $line, string $message, ?string $code = null): void
    {
        $entry = ['line' => $line, 'message' => $message];
        if ($code !== null) {
            $entry['code'] = $code;
        }
        $this->skipped[] = $entry;
        $this->skippedCount++;
    }
}
