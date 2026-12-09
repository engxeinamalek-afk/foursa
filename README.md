# Foursa API
**Foursa** is a modern Laravel RESTful API for a job recruitment platform, featuring a multi-role authentication and authorization system supporting four distinct roles: **Candidate**, **HR**, **Owner**, and **Admin**.

## Installation & Setup

**1. Clone the repository**
```bash
git clone https://github.com/engxeinamalek-afk/foursa
```

**2. Install dependencies**
```bash
composer install
```

**3. Environment configuration**
Copy the example environment file and generate the application key:
```bash
cp .env.example .env
php artisan key:generate
```

Open `.env` and update your database and Redis credentials:
```env
CACHE_STORE=redis
QUEUE_CONNECTION=redis
```

**4. Run database migrations (and seeders if applicable)**
```bash
php artisan migrate --seed
```

**5. Build frontend assets**
```bash
npm run build
# Or for development with hot-reload:
npm run dev
```

## Running the Application

To run the application properly, you need to start the local server, Redis, and Laravel Horizon.

**1. Ensure Redis is running**
```bash
redis-server
```

**2. Start the Laravel development server**
```bash
php artisan serve
```

**3. Start Laravel Horizon (Queue Worker)**
In a separate terminal window, run:
```bash
php artisan horizon
```
You can access the Horizon dashboard at `http://localhost:8000/horizon`.

## Horizon Management Commands
* **Start Horizon:** `php artisan horizon`
* **Gracefully terminate Horizon (for deployments or after modifying Job classes, Services, or config/horizon.php):** `php artisan horizon:terminate`

## Queue & Failed Jobs Management
* **List all failed jobs:**
  ```bash
  php artisan queue:failed
  ```
* **Retry all failed jobs:**
  ```bash
  php artisan queue:retry all
  ```
## Running the Scheduler Locally
To run the scheduler continuously during local development, execute:
```bash
php artisan schedule:work
```

### Monitoring & Testing Scheduled Tasks
* **List all scheduled commands and their next run times:**
  ```bash
  php artisan schedule:list
  ```
*outputs* : 
```text
  0 * * * *  php artisan jobs:expire ..................................................................... Next Due: 38 minutes from now 
  * * * * *  php artisan reports:generate-weekly .......................................................... Next Due: 5 seconds from now 
```

## Running Tests & Code Coverage
**1. Run all tests**
```bash
php artisan test
```

**2. Run tests with terminal coverage report**
```bash
php artisan test --coverage
```
*outputs* :
```text
  Tests:    59 passed (211 assertions)
  Duration: 42.39s

  Console/Commands\ExpireJobPosts ............................................................................................... 100.0%  
  Console/Commands\GenerateWeeklyReports ........................................................................................ 100.0%  
  Http/Controllers/Api/V1/Admin\CompanyController ............................................................................... 100.0%  
  Http/Controllers/Api/V1\AuthController ........................................................................................ 100.0%  
  Http/Controllers/Api/V1/Candidate\CVController ................................................................................ 100.0%  
  Http/Controllers/Api/V1/Candidate\JobApplicationController .................................................................... 100.0%  
  Http/Controllers/Api/V1/Candidate\JobPostController ........................................................................... 100.0%  
  Http/Controllers/Api/V1/Candidate\SkillController ............................................................................... 0.0%  
  Http/Controllers/Api/V1/HR\JobApplicationController ........................................................................... 100.0%  
  Http/Controllers/Api/V1/Owner\CompanyController ................................................................... 21..23, 24 / 50.0%  
  Http/Controllers/Api/V1/Owner\JobPostController ....................................................................... 29..32 / 62.5%  
  Http/Controllers/Api/V1/Owner\LogoController .................................................................................... 0.0%  
  Http/Controllers\Controller ................................................................................................... 100.0%  
  Http/Middleware\CheckRole ..................................................................................................... 100.0%  
  Http/Middleware\SecurityHeadersMiddleware ................................................................................. 29 / 90.9%  
  Http/Requests\GetJobPostsRequest .............................................................................................. 100.0%  
  Http/Requests\LoginRequest .................................................................................................... 100.0%  
  Http/Requests\RegisterRequest ................................................................................................. 100.0%  
  Http/Requests\StoreCVRequest .................................................................................................. 100.0%  
  Http/Requests\StoreJobApplicationRequest ...................................................................................... 100.0%  
  Http/Requests\StoreJobPostRequest ............................................................................................. 100.0%  
  Http/Requests\StoreLogoRequest .................................................................................................. 0.0%  
  Http/Requests\SyncCandidateSkillsRequest ........................................................................................ 0.0%  
  Http/Requests\UpdateCompanyRequest ............................................................................................ 100.0%  
  Http/Requests\UpdateJobApplicationRequest ..................................................................................... 100.0%  
  Http/Requests\UpdateJobPostRequest .................................................................................... 27..35 / 20.0%  
  Http/Resources\AttachmentResource ............................................................................................. 100.0%  
  Http/Resources\CompanyResource ................................................................................................ 100.0%  
  Http/Resources\JobApplicationResource ......................................................................................... 100.0%  
  Http/Resources\JobPostResource ................................................................................................ 100.0%  
  Http/Resources\SkillResource .................................................................................................. 100.0%  
  Http/Resources\UserResource ................................................................................................... 100.0%  
  Jobs\GenerateCompanyReportJob ............................................................................................. 23 / 50.0%  
  Policies\CompanyPolicy ........................................................................................................ 100.0%  
  Policies\JobApplicationPolicy ................................................................................................. 100.0%  
  Policies\JobPostPolicy ........................................................................................................ 100.0%  
  Services/AttachmentUpload\CloudUploadService .................................................................................... 0.0%  
  Services/AttachmentUpload\LocalUploadService .............................................................................. 35 / 92.9%  
  Services/AttachmentUpload\UploadServiceInterface .............................................................................. 100.0%  
  Services\CompanyReportService ................................................................................................... 0.0%  
  Services/FileCheck\ClamAvFileInspector .......................................................................................... 0.0%  
  Services/FileCheck\FileInspectorInterface ..................................................................................... 100.0%  
  Services/FileCheck\LocalFileInspector ........................................................................................... 0.0%  
  Services\GetJobPostsService ................................................................................................... 100.0%  
  Services\JobApplicationService ................................................................................................ 100.0%  
  Services\JobPostService ....................................................................................................... 100.0%  
  Services\SkillMatchService .................................................................................................... 100.0%  
  ──────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────  
                                                                                                                           Total: 83.5 %
```


## Security & Protection Policies
The application implements a multi-layered security architecture to protect user data, prevent abuse, and mitigate common web vulnerabilities.

### 1. HTTP Security Headers (`SecurityHeadersMiddleware`)
Every HTTP response is hardened with strict security headers to protect against common browser-based attacks:

* **XSS Prevention (`Content-Security-Policy`, `X-Content-Type-Options`, `X-XSS-Protection`):** Restricts script execution to trusted local sources (`script-src 'self'`), prevents MIME-type sniffing (`nosniff`), and disables legacy browser XSS filters (`0`) in favor of modern CSP rules.
* **Clickjacking Protection (`X-Frame-Options: SAMEORIGIN`):** Prevents external websites from embedding the application inside unauthorized `<iframe>` elements.
* **Privacy & Transport Security (`Referrer-Policy`, `HSTS`):** Hides sensitive URL paths when navigating to external sites (`strict-origin-when-cross-origin`) and enforces HTTPS connections in production via `Strict-Transport-Security`.
* **Server Fingerprinting Reduction:** Removes `X-Powered-By` and `Server` headers to conceal underlying PHP and web server details from potential attackers.

### 2. Rate Limiting & Brute-Force Protection
Custom rate limiters are configured to prevent spam, automated abuse, and credential-stuffing attacks:

* **Login Brute-Force Protection (`login`):** Restricts login attempts to **5 requests per 5 minutes** per unique combination of normalized email and IP address (`email|ip`), blocking automated password-guessing attacks without locking out legitimate users sharing the same network.
* **Job Application Spam Prevention (`job-applications`):** Enforces a two-tier throttling policy per user/IP:
  * **Per-Job Limit:** Maximum of **5 attempts every 5 minutes** for a specific job post (`user:{id}|job:{id}`).
  * **Global Limit:** Maximum of **15 job applications per hour** across all job listings (`user:{id}|all-jobs`) to prevent automated mass-applying bots.

### 3. Secure File Upload & Storage Policies
To protect against malicious file uploads, spoofing attacks, and unauthorized file access, strict validation and storage rules are enforced:

* **Dual MIME-Type & Extension Verification:** Uploaded files are validated using both real MIME-type inspection (`File::types()`) and explicit file extension checks (`extensions:`) to prevent attackers from disguising executable scripts as valid PDFs or images.
* **Strict File Size & Dimension Boundaries:** Enforces size limits (`10KB`–`2MB` for PDF resumes, up to `2MB` for images) and safe image resolutions (`100x100` to `4000x4000` pixels) to prevent Denial-of-Service (DoS) and pixel-flood attacks.
* **Private & Isolated Storage (`private_uploads`):** Sensitive attachments are stored on a dedicated non-public disk (`storage/app/private_uploads`) outside the `public/` directory, ensuring files cannot be accessed directly via public URLs.
* **Randomized File Naming:** Uses Laravel's `store()` method to generate unique, hashed filenames, preventing filename collisions and path traversal vulnerabilities.


## Note:
Please attach the malicious file located in the `postman` folder to the `Upload Malicious File` request before sending it.
