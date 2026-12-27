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
}
