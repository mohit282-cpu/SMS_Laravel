<?php

namespace App\Services\BulkImport;

class ImportRowResult
{
    public const STATUS_CREATED = 'created';
    public const STATUS_UPDATED = 'updated';
    public const STATUS_SKIPPED = 'skipped';
    public const STATUS_FAILED = 'failed';

    public function __construct(
        public int $rowNumber,
        public string $status,
        public string $identifier,
        public string $label,
        public string $message,
        public array $errors = [],
        public array $raw = []
    ) {
    }

    public function toArray(): array
    {
        return [
            'row_number' => $this->rowNumber,
            'status' => $this->status,
            'identifier' => $this->identifier,
            'label' => $this->label,
            'message' => $this->message,
            'errors' => $this->errors,
            'raw' => $this->raw,
        ];
    }
}
