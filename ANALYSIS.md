## Legacy System Vulnerability Analysis

The legacy version of the **Foursa** platform suffered from critical security and architectural flaws that led to data breaches and service downtime. Below is a summary of these vulnerabilities and how they were mitigated in the new API:

| # | Vulnerability | Legacy System Flaw & Impact | New System Mitigation |
| :--- | :--- | :--- | :--- |
| **1** | **Unrestricted File Upload (RCE)** | Allowed uploading disguised PHP scripts renamed as `.pdf` without content inspection, leading to Remote Code Execution. | Enforced dual MIME-type (`File::types`) and extension (`extensions:`) validation, paired with a scanning interface (`FileScannerInterface`). |
| **2** | **Denial of Service (DoS) via Large Files** | Permitted uploading massive files (up to 400MB), exhausting disk space and crashing the server. | Applied strict file size boundaries (`10KB` min, `2MB`max) and image dimension constraints. |
| **3** | **Sensitive Data Exposure (Public Storage)** | Stored candidate CVs in a `public` directory, allowing anyone to guess URLs and download private resumes and phone numbers. | Moved all uploads to an isolated non-public disk (`private_uploads`) with randomized filenames and authorized download endpoints via Policies. |
| **4** | **Mass Assignment** | Passed raw request inputs (`$request->all()`) directly to models, allowing company owners to self-verify their companies via JSON payloads. | Strictly defined `$fillable` attributes, used validated inputs (`$request->validated()`), and isolated sensitive fields (e.g., verification) to Admin-only routes. |
| **5** | **Missing Rate Limiting (Spam & Brute Force)** | Allowed automated scripts to submit 500 duplicate job applications per minute and execute unlimited password-guessing attacks on login. | Implemented multi-tier `RateLimiter` rules (strict on login, moderate on job applications) returning `429 Too Many Requests`. |
| **6** | **Stored Cross-Site Scripting (XSS)** | Allowed injecting malicious JavaScript into job descriptions, leading to Admin session hijacking upon viewing. | Sanitized inputs and enforced strict HTTP response headers via `SecurityHeadersMiddleware` (`Content-Security-Policy` and `X-Content-Type-Options: nosniff`). |
| **7** | **SQL Injection (SQLi)** | Unsanitized advanced search filters allowed attackers to inject malicious SQL queries and dump user records. | Used Eloquent ORM with parameterized queries (Parameter Binding) and strict `FormRequest` validation on all search and filter inputs. |

## Roles & Permissions Matrix

| Action / Endpoint | Guest (Public) | Candidate | Owner | HR | Admin |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **Register Account** (`POST /V1/register`) | ✅ | ❌ | ❌ | ❌ | ❌ |
| **Login** (`POST /V1/login`) *(Rate Limited)* | ✅ | ❌ | ❌ | ❌ | ❌ |
| **Logout** (`DELETE /V1/logout`) | ❌ | ✅ | ✅ | ✅ | ✅ |
| **Browse All Job Posts** (`GET /V1/candidate/job-posts`) | ❌ | ✅ | ❌ | ❌ | ❌ |
| **View Company Job Posts** (`GET /V1/candidate/job-posts/{company}`) | ❌ | ✅ | ❌ | ❌ | ❌ |
| **Upload CV / Attachment** (`POST /V1/candidate/attachments`) | ❌ | ✅ | ❌ | ❌ | ❌ |
| **Apply for a Job** (`POST /V1/candidate/job-applications/{post}/apply`) *(Rate Limited)* | ❌ | ✅ | ❌ | ❌ | ❌ |
| **Sync Candidate Skills** (`POST /V1/candidate/skillables`) | ❌ | ✅ | ❌ | ❌ | ❌ |
| **Create Job Post** (`POST /V1/owner/job-posts`) | ❌ | ❌ | ✅ | ❌ | ❌ |
| **Update Job Post** (`PATCH /V1/owner/job-posts/{post}`) | ❌ | ❌ | ✅ | ❌ | ❌ |
| **Update Company Profile** (`PATCH /V1/owner/companies/{company}`) | ❌ | ❌ | ✅ | ❌ | ❌ |
| **Upload Company Logo** (`POST /V1/owner/attachments/logo`) | ❌ | ❌ | ✅ | ❌ | ❌ |
| **Update Job Application Status** (`PATCH /V1/hr/job-applications/{jobApplication}`) | ❌ | ❌ | ❌ | ✅ | ❌ |
| **Verify Company** (`PATCH /V1/admin/companies/{company}`) | ❌ | ❌ | ❌ | ❌ | ✅ |

### Policy Enforcement Rules

In addition to role-based middleware, fine-grained resource authorization is enforced via Laravel Policies to prevent cross-company unauthorized access:

* **`CompanyPolicy::manage`**: Ensures that a company owner can only manage their own company profile or upload a logo for it (`user->id === company->owner_id`).
* **`JobPostPolicy::update`**: Prevents an owner from modifying job posts that belong to another company (`user->id === jobPost->Company->owner_id`).
* **`JobApplicationPolicy::UpdateStatus`**: Restricts HR personnel to updating the status of job applications submitted exclusively to their assigned company's job posts (`user->id === jobApplication->jobPostWithoutScope?->Company?->HR_id`).



## Database Schema & Relationships

The database architecture uses standard relational foreign keys alongside Laravel Polymorphic relationships to handle shared entities (skills and file attachments) cleanly.

### Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    USERS ||--o{ COMPANIES : "owns (owner_id)"
    USERS ||--o{ COMPANIES : "manages HR (HR_id)"
    USERS ||--o{ JOB_APPLICATIONS : "submits (candidate_id)"
    USERS ||--o{ AUDIT_LOGS : "performs (user_id)"
    COMPANIES ||--o{ JOB_POSTS : "publishes (company_id)"
    JOB_POSTS ||--o{ JOB_APPLICATIONS : "receives (job_post_id)"

    SKILLS ||--o{ SKILLABLES : "referenced in"
    USERS ||--o{ SKILLABLES : "MorphToMany (User)"
    JOB_POSTS ||--o{ SKILLABLES : "MorphToMany (JobPost)"

    USERS ||--o| ATTACHMENTS : "MorphOne (Candidate CV)"
    COMPANIES ||--o| ATTACHMENTS : "MorphOne (Company Logo)"

    COMPANIES ||--o{ AUDIT_LOGS : "MorphMany (Verification logs)"
    JOB_APPLICATIONS ||--o{ AUDIT_LOGS : "MorphMany (Status change logs)"
```

### Relationship Breakdown

* **Users & Companies (`One-to-Many`):**
  * Each company belongs to an **Owner** (`companies.owner_id` -> `users.id`).
  * Each company is assigned an **HR manager** (`companies.HR_id` -> `users.id`).
* **Companies & Job Posts (`One-to-Many`):**
  * A company can publish multiple job posts (`job_posts.company_id` -> `companies.id`).
* **Job Posts, Candidates & Applications (`One-to-Many`):**
  * A candidate (`users.id`) can submit multiple applications (`job_applications.candidate_id`).
  * Each job post (`job_posts.id`) can receive multiple applications (`job_applications.job_post_id`).
* **Skills & Skillables (`Many-to-Many Polymorphic`):**
  * The `skillables` pivot table connects `skills` to multiple models using `skillable_id` and `skillable_type`.
  * Supported morph types: **`candidate`** (User skills) and **`job_post`** (Required job skills), enabling automated skill-matching via `SkillMatchService`.
* **Attachments (`One-to-One / One-to-Many Polymorphic`):**
  * The `attachments` table stores file metadata using `attachable_id` and `attachable_type`.
  * Used to attach a **Logo** to a `Company` and a **CV** to a `Candidate` (`User`).
* **Audit Logs (`Polymorphic`):**
  * The `audit_logs` table tracks critical system actions using `auditable_id` and `auditable_type` along with the actor (`user_id`).
  * Specifically logs **Company verification** events performed by an `Admin` and **Job Application status updates** performed by `HR`.


## Domain State Management (Enums)
The system uses strongly-typed PHP 8.1+ backed Enums to enforce valid lifecycle states for both job postings and candidate applications.

### 1. Job Post Lifecycle (`App\Enums\JobPostStatus`)
Controls the visibility and availability of job openings across the platform:

| State | Value | Description |
| :--- | :--- | :--- |
| **Draft** | `draft` | Initial state when a job post is created by an Owner but not yet visible to candidates. |
| **Published** | `published` | Active job post visible to candidates and open for receiving applications. |
| **Closed** | `closed` | Manually closed by the company Owner when the position is filled or no longer accepting applicants. |
| **Expired** | `expired` | Automatically transitioned via the scheduled `ExpireJobPosts` command once the expiration date passes. |

### 2. Job Application Lifecycle (`App\Enums\JobApplicationStatus`)
Tracks the progress of a candidate's application from submission to final decision (monitored via `audit_logs`):

| State | Value | Description |
| :--- | :--- | :--- |
| **Applied** | `applied` | Default initial state immediately after a candidate submits an application. |
| **In Review** | `in_review` | HR has opened and is actively evaluating the candidate's profile and CV. |
| **Interview** | `interview` | Candidate has been shortlisted and invited for an interview stage. |
| **Accepted** | `accepted` | Final positive outcome indicating a job offer or hiring approval. |
| **Rejected** | `rejected` | Final negative outcome indicating the candidate was not selected. |
| **Withdrawn** | `withdrawn` | Candidate voluntarily retracted their application before a final decision was made. |

