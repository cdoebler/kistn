<?php

namespace App\ValueObjects;

readonly class AdvisoryIdValueObject
{
    public function __construct(public string $id) {}

    /** The id normalized to upper case if it is a well-formed CVE id, else null. */
    public function cveId(): ?string
    {
        $id = strtoupper(trim($this->id));

        return preg_match('/^CVE-\d{4}-\d{4,20}$/', $id) === 1 ? $id : null;
    }

    public function url(): ?string
    {
        if (str_starts_with($this->id, 'GHSA-')) {
            return 'https://github.com/advisories/'.$this->id;
        }

        if (str_starts_with($this->id, 'CVE-')) {
            return 'https://www.cve.org/CVERecord?id='.$this->id;
        }

        if (str_starts_with($this->id, 'PKSA-')) {
            return 'https://packagist.org/security-advisories/'.$this->id;
        }

        return null;
    }
}
