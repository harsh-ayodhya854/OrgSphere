# Tenant Database Schema Design

## ER Overview

```mermaid
erDiagram
    TENANT_USERS ||--o| EMPLOYEES : links
    EMPLOYEES ||--o{ EMPLOYEE_SESSION_ASSIGNMENTS : assigned
    ATTENDANCE_SESSIONS ||--o{ EMPLOYEE_SESSION_ASSIGNMENTS : contains
    BRANCHES ||--o{ EMPLOYEES : hosts
    DEPARTMENTS ||--o{ EMPLOYEES : groups
    EMPLOYEES ||--o{ ATTENDANCE_RECORDS : records
    ATTENDANCE_SESSIONS ||--o{ ATTENDANCE_RECORDS : contains
    ATTENDANCE_RECORDS ||--o{ ATTENDANCE_PUNCHES : has
    EMPLOYEES ||--o{ LEAVE_REQUESTS : submits
    LEAVE_TYPES ||--o{ LEAVE_REQUESTS : categorizes
```

## Table Inventory

| Table | Purpose | Key design considerations |
|---|---|---|
| `organizations` | Tenant-local organization settings and lifecycle marker | PK; exactly one row; `first_session_activated_at` nullable in the Tenant DB; owner-approved Tenant-authoritative field; set exactly once by the tenant session activation service; schema remains conceptual |
| `users` | Tenant login identities | PK; unique normalized email/subject within tenant; password hash; status; timestamps |
| `employees` | Employee master records | PK; stable employee number; user FK optional; branch/department/designation FKs; status |
| `branches` | Organization locations | PK; name/code; status; unique code within tenant |
| `departments` | Organizational units | PK; optional parent; branch scope if applicable; unique scoped name |
| `designations` | Employee roles/jobs | PK; name/code; status; unique code within tenant |
| `attendance_sessions` | Draft/scheduled/active/closed periods | PK; inclusive start/end dates; status; activated_at; created/updated timestamps |
| `employee_session_assignments` | Employee membership in one session | PK; employee/session FKs; unique(employee, session); status; confirmed_at |
| `attendance_records` | Daily attendance aggregate/summary | PK; session/employee/date FKs; unique(employee, date, session where applicable); status |
| `attendance_punches` | Immutable punch events | PK; attendance record/employee/session FKs; punched_at; type; source; audit fields |
| `leave_types` | Tenant leave categories | PK; name/code; status; unique code within tenant |
| `leave_requests` | Employee leave requests | PK; employee/type/session optional; inclusive dates; status; reason; approver; timestamps |
| `holidays` | Organization-wide holidays | PK; date; name; scope; unique date plus optional scope |
| `custom_roles` | Tenant dynamic roles | PK; unique name/slug; status; timestamps |
| `permissions` | Tenant permission catalog | PK; unique namespace/action key; description |
| `role_permissions` | Role-to-permission assignments | role and permission FKs; unique pair |
| `user_permissions` | Direct tenant permission exceptions | user FK; permission FK; allow/deny mode; unique pair |
| `tenant_audit_logs` | Tenant security and business audit | PK; actor; action; target; branch/resource scope; reason; before/after summary; timestamp |

## Boundary and Lifecycle Rules

- Every tenant database belongs to one organization.
- Branches do not receive separate databases.
- Employee master records are separate from session assignments.
- Attendance, punches and leave may reference `session_id` where justified.
- Holidays are organization-wide and reports infer session by date.
- Session overlap is inclusive and applies to every session status.
- Closed sessions are read-only except audited, reasoned historical corrections.
- Tenant audit logs preserve original and corrected values without deleting history.
