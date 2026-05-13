<?php

namespace App\Traits;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * HasCaseHistory — shared behaviour for TasFile, admitted, archives models.
 *
 * Eliminates ~150 lines of duplicated code across three models.
 */
trait HasCaseHistory
{
    /**
     * Append an entry to the JSON history log.
     */
    public function logHistory(string $action, array $changes = []): void
    {
        $history   = $this->history ?? [];
        $history[] = [
            'action'    => $action,
            'user_id'   => Auth::id(),
            'fullname'  => Auth::user()?->fullname,
            'username'  => Auth::user()?->username,
            'timestamp' => now()->toDateTimeString(),
            'changes'   => $changes,
        ];
        $this->update(['history' => $history]);
    }

    /**
     * Mark the record complete/incomplete based on file_attach presence.
     */
    public function checkCompleteness(): void
    {
        $attachments = json_decode($this->file_attach ?? '[]', true);
        $this->symbols = (!empty($attachments)) ? 'complete' : 'incomplete';
        $this->save();
    }

    /**
     * Add a violation code if not already present.
     */
    public function addViolation(string $newViolation): void
    {
        $violations = json_decode($this->violation ?? '[]', true) ?? [];
        if (!in_array($newViolation, $violations, true)) {
            $violations[] = $newViolation;
            $this->violation = json_encode($violations);
            $this->save();
        }
    }

    // ---- Shared mutators ----------------------------------------

    public function setOfficerAttribute(string $value): void
    {
        $this->attributes['apprehending_officer'] = strtoupper($value);
    }

    public function setTopAttribute(string $value): void
    {
        $this->attributes['top'] = strtoupper($value);
    }

    public function setDriverAttribute(string $value): void
    {
        $this->attributes['driver'] = strtoupper($value);
    }

    public function setPlateNoAttribute(string $value): void
    {
        $this->attributes['plate_no'] = strtoupper($value);
    }

    public function setTransactionNoAttribute(string $value): void
    {
        $this->attributes['transaction_no'] = strtoupper($value);
    }

    public function setContactNoAttribute(string $value): void
    {
        $this->attributes['contact_no'] = strtoupper($value);
    }

    // ---- Shared accessors / casts --------------------------------

    public function getHistoryAttribute(mixed $value): array
    {
        return $value ? json_decode($value, true) : [];
    }

    public function getViolationAttribute(mixed $value): string
    {
        if (is_array($value)) {
            return implode(',', $value);
        }
        return $value ?? '';
    }

    public function setViolationAttribute(mixed $value): void
    {
        $this->attributes['violation'] = is_array($value)
            ? implode(',', $value)
            : $value;
    }
}
