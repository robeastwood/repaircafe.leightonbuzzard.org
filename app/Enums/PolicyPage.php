<?php

namespace App\Enums;

/**
 * The policy documents in resources/markdown. The value is both the file name
 * and the public address, which people have bookmarked and printed.
 */
enum PolicyPage: string
{
    case RepairDisclaimer = 'repair-disclaimer';
    case HealthAndSafety = 'health-and-safety';
    case VolunteerPolicy = 'volunteer-policy';
    case PrivacyPolicy = 'privacy-policy';
    case TermsOfService = 'terms-of-service';

    public function title(): string
    {
        return match ($this) {
            self::RepairDisclaimer => 'Repair disclaimer',
            self::HealthAndSafety => 'Health and safety policy',
            self::VolunteerPolicy => 'Volunteer policy',
            self::PrivacyPolicy => 'Privacy policy',
            self::TermsOfService => 'Terms of service',
        };
    }

    public function markdown(): string
    {
        return (string) file_get_contents(resource_path("markdown/{$this->value}.md"));
    }
}
