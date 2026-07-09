<?php

namespace App\Enum;

/**
 * Role capability bitmask.
 *
 * Each role's integer value encodes its capabilities as a bitmask (following the
 * pattern in trnx/app/Enum/Role.php). Reading the hex value tells the story of
 * what a role can do at a glance, and roles compose cleanly from capability bits
 * — this is exactly what powers the roles × permissions matrix in the spec.
 *
 * Values are INTEGERS (hex bitmask), never strings, and are stored in a plain
 * unsigned integer column cast to this enum — no database enum() column type.
 *
 * Capability bits:
 *   0x000001  View                 — read access to donor/pledge/donation data (everyone)
 *   0x000002  Manage Donors        — create / update donor + contact records
 *   0x000004  Merge Donors         — resolve duplicate donors
 *   0x000008  Manage Pledges       — create / update / cancel pledges + schedules
 *   0x000010  Record Donations     — enter donations (land as pending, need approval)
 *   0x000020  Approve Donations    — maker-checker approval of donations / adjustments
 *   0x000040  Void Donations       — void / reverse a posted donation (with reason)
 *   0x000080  Import Bank          — upload & parse CRDB statements / M-Pesa records
 *   0x000100  Reconcile            — match / unmatch statement lines to donations
 *   0x000200  Approve Reconcile    — approve low-confidence / manual matches
 *   0x000400  Lock Period          — lock a reconciled month (no further edits)
 *   0x000800  Issue Receipts       — generate & send receipts
 *   0x001000  Void Receipts        — void a receipt (with approval)
 *   0x002000  Manage Campaigns     — campaigns & funds
 *   0x004000  Manage Projects      — construction / project tracking
 *   0x008000  Send Comms           — SMS / WhatsApp / email / call logs
 *   0x010000  Manage Tasks         — follow-up tasks & assignments
 *   0x020000  View Reports         — dashboards & reports
 *   0x040000  Export Reports       — export donor / payment / financial data
 *   0x080000  View Audit           — audit trail & export logs
 *   0x100000  Manage Users         — create / update / deactivate users
 *   0x200000  Manage Roles         — assign roles
 *   0x400000  Manage Settings      — org, payment accounts, receipt format, templates
 */
enum Role: int
{
    // ── Capability bits ────────────────────────────────────────────────────
    public const CAP_VIEW = 0x000001;

    public const CAP_MANAGE_DONORS = 0x000002;

    public const CAP_MERGE_DONORS = 0x000004;

    public const CAP_MANAGE_PLEDGES = 0x000008;

    public const CAP_RECORD_DONATIONS = 0x000010;

    public const CAP_APPROVE_DONATIONS = 0x000020;

    public const CAP_VOID_DONATIONS = 0x000040;

    public const CAP_IMPORT_BANK = 0x000080;

    public const CAP_RECONCILE = 0x000100;

    public const CAP_APPROVE_RECONCILIATION = 0x000200;

    public const CAP_LOCK_PERIOD = 0x000400;

    public const CAP_ISSUE_RECEIPTS = 0x000800;

    public const CAP_VOID_RECEIPTS = 0x001000;

    public const CAP_MANAGE_CAMPAIGNS = 0x002000;

    public const CAP_MANAGE_PROJECTS = 0x004000;

    public const CAP_SEND_COMMS = 0x008000;

    public const CAP_MANAGE_TASKS = 0x010000;

    public const CAP_VIEW_REPORTS = 0x020000;

    public const CAP_EXPORT_REPORTS = 0x040000;

    public const CAP_VIEW_AUDIT = 0x080000;

    public const CAP_MANAGE_USERS = 0x100000;

    public const CAP_MANAGE_ROLES = 0x200000;

    public const CAP_MANAGE_SETTINGS = 0x400000;

    /** All capability bits OR-ed together (bits 0x000001 .. 0x400000). */
    public const CAP_ALL = 0x7FFFFF;

    // ── Roles (composite bitmasks — literal hex; composition shown in comment) ─
    // System Admin = every capability.
    case SystemAdmin = 0x7FFFFF;

    // Executive Director / Management = oversight + the maker-checker approvals.
    // VIEW|APPROVE_DONATIONS|VOID_DONATIONS|APPROVE_RECONCILIATION|LOCK_PERIOD|
    // VOID_RECEIPTS|VIEW_REPORTS|EXPORT_REPORTS|VIEW_AUDIT
    case ExecutiveDirector = 0x0E1661;

    // Finance Officer = record money, import, reconcile, receipt — but NOT self-approve.
    // VIEW|RECORD_DONATIONS|IMPORT_BANK|RECONCILE|ISSUE_RECEIPTS|VIEW_REPORTS|EXPORT_REPORTS
    case FinanceOfficer = 0x060991;

    // Fundraising Officer = donors, pledges, communications, tasks.
    // VIEW|MANAGE_DONORS|MERGE_DONORS|MANAGE_PLEDGES|SEND_COMMS|MANAGE_TASKS|VIEW_REPORTS
    case FundraisingOfficer = 0x03800F;

    // Data Entry Officer = capture only (no approve / void / export / delete).
    // VIEW|MANAGE_DONORS|MANAGE_PLEDGES|RECORD_DONATIONS|IMPORT_BANK
    case DataEntryOfficer = 0x00009B;

    // Board / Auditor = read-only + audit + export.
    // VIEW|VIEW_REPORTS|EXPORT_REPORTS|VIEW_AUDIT
    case BoardAuditor = 0x0E0001;

    // Project Manager = construction/projects + campaigns + comms.
    // VIEW|MANAGE_CAMPAIGNS|MANAGE_PROJECTS|SEND_COMMS|VIEW_REPORTS
    case ProjectManager = 0x02E001;

    // Volunteer Coordinator = comms + tasks (mostly P3).
    // VIEW|SEND_COMMS|MANAGE_TASKS
    case VolunteerCoordinator = 0x018001;

    /**
     * Does this role include the given capability bit(s)?
     */
    public function has(int $capability): bool
    {
        return ($this->value & $capability) === $capability;
    }

    public function label(): string
    {
        return match ($this) {
            self::SystemAdmin => 'System Administrator',
            self::ExecutiveDirector => 'Executive Director',
            self::FinanceOfficer => 'Finance Officer',
            self::FundraisingOfficer => 'Fundraising Officer',
            self::DataEntryOfficer => 'Data Entry Officer',
            self::BoardAuditor => 'Board / Auditor',
            self::ProjectManager => 'Project Manager',
            self::VolunteerCoordinator => 'Volunteer Coordinator',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::SystemAdmin => 'Full system access including users, roles and settings',
            self::ExecutiveDirector => 'Oversight, dashboards and maker-checker approvals',
            self::FinanceOfficer => 'Records donations, imports statements, reconciles and issues receipts',
            self::FundraisingOfficer => 'Manages donors, pledges, communications and follow-up tasks',
            self::DataEntryOfficer => 'Captures donors, pledges and donations for approval',
            self::BoardAuditor => 'Read-only access to ledgers, reports and the audit trail',
            self::ProjectManager => 'Manages construction projects and campaign progress',
            self::VolunteerCoordinator => 'Coordinates volunteers, communications and tasks',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::SystemAdmin => 'red',
            self::ExecutiveDirector => 'purple',
            self::FinanceOfficer => 'green',
            self::FundraisingOfficer => 'blue',
            self::DataEntryOfficer => 'cyan',
            self::BoardAuditor => 'grey',
            self::ProjectManager => 'orange',
            self::VolunteerCoordinator => 'teal',
        };
    }

    /**
     * Capability map for this role — handy for sharing to the front-end.
     *
     * @return array<string, bool>
     */
    public function capabilities(): array
    {
        return [
            'view' => $this->has(self::CAP_VIEW),
            'manage_donors' => $this->has(self::CAP_MANAGE_DONORS),
            'merge_donors' => $this->has(self::CAP_MERGE_DONORS),
            'manage_pledges' => $this->has(self::CAP_MANAGE_PLEDGES),
            'record_donations' => $this->has(self::CAP_RECORD_DONATIONS),
            'approve_donations' => $this->has(self::CAP_APPROVE_DONATIONS),
            'void_donations' => $this->has(self::CAP_VOID_DONATIONS),
            'import_bank' => $this->has(self::CAP_IMPORT_BANK),
            'reconcile' => $this->has(self::CAP_RECONCILE),
            'approve_reconciliation' => $this->has(self::CAP_APPROVE_RECONCILIATION),
            'lock_period' => $this->has(self::CAP_LOCK_PERIOD),
            'issue_receipts' => $this->has(self::CAP_ISSUE_RECEIPTS),
            'void_receipts' => $this->has(self::CAP_VOID_RECEIPTS),
            'manage_campaigns' => $this->has(self::CAP_MANAGE_CAMPAIGNS),
            'manage_projects' => $this->has(self::CAP_MANAGE_PROJECTS),
            'send_comms' => $this->has(self::CAP_SEND_COMMS),
            'manage_tasks' => $this->has(self::CAP_MANAGE_TASKS),
            'view_reports' => $this->has(self::CAP_VIEW_REPORTS),
            'export_reports' => $this->has(self::CAP_EXPORT_REPORTS),
            'view_audit' => $this->has(self::CAP_VIEW_AUDIT),
            'manage_users' => $this->has(self::CAP_MANAGE_USERS),
            'manage_roles' => $this->has(self::CAP_MANAGE_ROLES),
            'manage_settings' => $this->has(self::CAP_MANAGE_SETTINGS),
        ];
    }

    /**
     * @return array<int, array{value: int, name: string, label: string, description: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $r) => [
            'value' => $r->value,
            'name' => $r->name,
            'label' => $r->label(),
            'description' => $r->description(),
        ], self::cases());
    }

    /**
     * @return array<int, string>
     */
    public static function names(): array
    {
        return array_map(fn (self $r) => $r->name, self::cases());
    }

    public static function fromName(string $name): ?self
    {
        foreach (self::cases() as $case) {
            if ($case->name === $name) {
                return $case;
            }
        }

        return null;
    }
}
