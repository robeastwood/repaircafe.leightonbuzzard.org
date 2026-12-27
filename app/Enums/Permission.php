<?php

namespace App\Enums;

/**
 * Everything the app can check. Roles are data and combine these freely;
 * code must only ever check a permission, never a role name.
 */
enum Permission: string
{
    case ViewAnyItem = 'items.view-any';
    case AddItemNotes = 'items.add-notes';
    case UpdateItemStatus = 'items.update-status';
    case ManageItems = 'items.manage';

    case FixAtEvents = 'events.fix';
    case HelpAtEvents = 'events.help';
    case CheckInItems = 'events.check-in';
    case PrintItemCards = 'events.print-cards';
    case ManageEvents = 'events.manage';
    case EmailAttendees = 'events.email';

    case ManageReferenceData = 'reference.manage';
    case ManageUsers = 'users.manage';
    case ReviewApplications = 'applications.review';
    case ManageRoles = 'roles.manage';
    case ViewReports = 'reports.view';
    case RestoreRecords = 'records.restore';

    /** Any one of these opens the admin area. */
    public const array ADMIN_AREA = [
        self::ManageReferenceData,
        self::ManageUsers,
        self::ReviewApplications,
        self::ManageRoles,
        self::ViewReports,
        self::RestoreRecords,
    ];

    public function label(): string
    {
        return match ($this) {
            self::ViewAnyItem => 'See everyone’s items, with their owners’ names',
            self::AddItemNotes => 'Add notes to any item',
            self::UpdateItemStatus => 'Change the status of items',
            self::ManageItems => 'Edit and remove any item or repair note',
            self::FixAtEvents => 'Sign up to fix at events, and take items to repair',
            self::HelpAtEvents => 'Sign up to help at events',
            self::CheckInItems => 'Check in visitors and assign fixers',
            self::PrintItemCards => 'Print item cards',
            self::ManageEvents => 'Add, edit and cancel events',
            self::EmailAttendees => 'Email the people coming to an event',
            self::ManageReferenceData => 'Edit the lists of venues, item types and skills',
            self::ManageUsers => 'See, edit and delete people’s accounts',
            self::ReviewApplications => 'Review offers to help',
            self::ManageRoles => 'Edit roles and what they allow',
            self::ViewReports => 'See and download reports',
            self::RestoreRecords => 'Bring back removed records',
        };
    }
}
