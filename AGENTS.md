---
trigger: always_on
---

# Laravel Project Rules

**Goal:** Keep code simple, readable, performant, secure, and strictly scoped to the requested task. Follow existing project conventions — never over-engineer or refactor unrelated code.

---

## 1. Architecture & Scope

Default flow (do **not** introduce Repository, Action, Manager, Handler, Factory, Interface, DTO, or Strategy unless explicitly requested or genuinely required):

```text
Form Request → Controller → Service → Model
```

- **Scope:** Modify only code directly related to the task. Do not rename, move, reformat, or refactor unrelated files/queries.
- **Imports:** Always import Models and classes via `use` (never `\App\Models\...` or `app('App\Models\...')`).
- **Controller:** Thin layer only (request → service → response). Always inject Services via `__construct()` (never `new Service()`).
- **Service:** Holds all business logic. Reuse helpers in `app/Helpers/helpers.php` when appropriate.
- **Form Request:** Always validate user input with Form Requests and pass `$request->validated()` (never `$request->all()` directly into Models).
- **Enum:** Use backed Enums only for meaningful fixed value sets (`status`, `type`, `payment_status`, `order_status`, etc.).
- **API / AJAX Contract:** Always return `error: true | false` in JSON responses.

### SOLID Principles (Pragmatic Laravel)

Apply SOLID pragmatically without over-engineering:

- **S — Single Responsibility Principle (SRP):**
  - Keep each class focused on one responsibility: Form Requests validate, Controllers handle HTTP input/output, Services contain business logic, Models handle persistence/relationships, and Jobs/Listeners handle async side effects.
  - Split large Services into smaller, cohesive methods or focused Services only when a class grows too broad.
- **O — Open/Closed Principle (OCP):**
  - Extend behavior via configuration, backed Enums, Policies, Events/Listeners, or Service bindings rather than modifying stable core logic with sprawling `if/else` or `switch` chains.
- **L — Liskov Substitution Principle (LSP):**
  - Subclasses and implementations (e.g., custom Form Requests, Models, Notifications, or Drivers) must honor parent contracts, return types, and expected behavior without throwing unexpected exceptions or breaking callers.
- **I — Interface Segregation Principle (ISP):**
  - Keep contracts/interfaces small and client-specific. Do not force classes to implement unused methods; only introduce interfaces when multiple implementations genuinely exist or are needed for testing/swapping.
- **D — Dependency Inversion Principle (DIP):**
  - Inject dependencies via `__construct()` (Laravel's IoC container) instead of instantiating concrete classes (`new Service()`) inside methods. Depend on abstractions (contracts/interfaces) when swapping implementations (e.g., payment gateways, storage, mailers), and keep concrete Service injection simple otherwise.

### Naming Conventions

Follow these naming conventions consistently across the codebase:

- **Classes & Files (PHP):**
  - **Controllers:** Singular `PascalCase` + `Controller` suffix (e.g., `UserController`, `OrderItemController`).
  - **Models:** Singular `PascalCase` (e.g., `User`, `ProductCategory`).
  - **Services, Form Requests, Enums:** Singular `PascalCase` + descriptive suffix (e.g., `OrderService`, `StoreUserRequest`, `OrderStatus`).
  - **Methods, Functions & Variables:** `camelCase` (e.g., `getActiveUsers()`, `calculateTotal()`, `$activeUsers`, `$orderTotal`).
- **Database:**
  - **Tables:** Plural `snake_case` (e.g., `users`, `product_categories`).
  - **Pivot Tables:** Singular `snake_case` in alphabetical order (e.g., `category_product`, `role_user`).
  - **Columns:** `snake_case` (e.g., `first_name`, `created_at`).
  - **Foreign Keys:** Singular `{model}_id` in `snake_case` (e.g., `user_id`, `product_category_id`).
- **Routes & Config:**
  - **Route URLs:** Plural `kebab-case` (e.g., `/product-categories`, `/user-profiles`).
  - **Route Names:** Plural `snake_case` or `kebab-case` with dot notation (e.g., `users.index`, `product_categories.store`).
  - **Config & Translation Files:** `snake_case` (e.g., `config/payment_gateway.php`).
- **Blade Views (`kebab-case`):**
  - **Resource Directories:** Plural `kebab-case` (e.g., `users/`, `product-categories/`, `blog-posts/`).
  - **Area / Module Directories (Role/Module):** Singular `kebab-case` (e.g., `admin/`, `client/`, `auth/`, `errors/`).
  - **Main CRUD Pages:** `kebab-case` + `.blade.php` (e.g., `index.blade.php`, `create.blade.php`, `edit.blade.php`, `show.blade.php`).
  - **Partials:** `kebab-case`, optionally prefixed with `_` (e.g., `_form.blade.php`, `_filter.blade.php`, `header.blade.php`).
  - **Blade Components:** Singular `kebab-case` (e.g., `components/button.blade.php`, `components/forms/input.blade.php`).
  - **Email Templates:** `kebab-case` (e.g., `emails/orders/shipped.blade.php`).

---

## 2. Eloquent, Queries & Performance

- Prefer Eloquent over raw SQL unless raw expressions clearly optimize aggregation/reporting.
- **Zero N+1:** Eager-load only relationships actually used (`with('category:id,name')`). Never run queries inside loops.
- **Select minimal columns:** Explicitly `select([...])` on large queries; avoid loading heavy columns (`content`, `description`, `json`, `metadata`, `html`) unnecessarily.
- **Large tables / Big Data:** Never call `Model::all()` or unbounded `->get()` on large tables. Use `paginate()` or `simplePaginate()` for lists, `chunkById()` / `cursor()` for bulk jobs, and add composite indexes for hot filter/group columns.
- **Transactions:** Wrap multi-write operations in `DB::transaction()` when atomicity is required; skip for single writes.

---

## 3. Frontend (Blade, CSS, jQuery)

```text
Blade (HTML only)  |  CSS file (BEM only)  |  JS file (jQuery + .js-* hooks)
```

- **Core CSS & JS Rules:**
  - **Prioritize jQuery for JavaScript:** Always use jQuery (`$(function () { ... })`, `$.ajax()`, event delegation `$(document).on(...)`). Do not switch to Vanilla JS, `fetch()`, Alpine, Vue, React, or Stimulus unless explicitly requested.
  - **Prioritize Dedicated CSS/JS Files (No Inline Code):** Strictly **NEVER** write inline CSS (`style="..."` attributes, `<style>` tags) or inline JS (`<script>` tags, inline event handlers like `onclick`, `onchange`, `onkeyup`, etc.). Always place styles in separate CSS files and scripts in separate JS files.
  - **Reuse Existing Asset Files:** If the Blade view or layout already includes/links an existing CSS or JS file (e.g., via `@push('styles')` or `@push('scripts')`), append new styles or logic directly into that existing file instead of creating redundant new files.

- **Blade:** Pure HTML only. Use Blade directives solely for templating, conditional rendering, loops, and passing data to JS via `data-*` attributes.
- **Icons:** Use Google Material Icons (`<i class="material-icons-outlined">...</i>`).
- **CSS (BEM):** Store in separate files matching existing asset structure (`public/assets/...` or `resources/css/...`). Follow BEM naming: `block`, `block__element`, `block--modifier`. Never write CSS targeting `.js-*` hook classes.
- **Responsive Design (Mandatory):** Every page, modal, table, form, and component MUST be fully responsive across desktop, tablet (`<= 1024px`), and mobile (`<= 768px` / `<= 640px`) using fluid grids/flexbox, `@media` breakpoints, horizontal scroll wrappers for wide tables, and zero horizontal page overflow.
- **Hooks & Delegation:** Prefix all JS hook classes with `js-` (never bind JS logic to BEM styling classes). Use event delegation `$(document).on('click', '.js-...', ...)` for dynamic/AJAX elements. Pass data from Blade via `data-*` attributes.

### Clean Blade Practices

- **Align View Paths with Routes & Controllers:** Match view paths to the controller and action (e.g., `ProductCategoryController@create` returns `view('admin.product-categories.create')`) so templates are immediately discoverable.
- **Extract Shared `_form.blade.php`:** When `create.blade.php` and `edit.blade.php` share most form fields, extract the shared inputs into `_form.blade.php` and include it via `@include('admin.users._form')` to avoid duplication.
- **Partials vs. Blade Components:**
  - Use **Partials** (`@include`) for large, fixed page-level layout blocks such as headers, footers, and sidebars.
  - Use **Blade Components** (`<x-button>`, `<x-forms.input>`) for small, reusable UI elements that accept dynamic props or slots (buttons, cards, inputs, modals).
- **No Database Queries in Blade:** Never run Eloquent or DB queries (e.g., `User::where(...)`) directly inside `.blade.php` files. Always prepare view data in Controllers, Services, or View Composers.

---

## 4. Localization

- Write all static UI text in **English**; never hard-code Vietnamese in PHP, Blade, or JS.
- PHP / Blade: `__('English text')` · JS: `trans('English text')`.
- Add Vietnamese translations to `resources/lang/vi.json` using the exact English string as key.
- Never duplicate keys, remove existing translations, or translate dynamic data, URLs, IDs, slugs, variables, or technical constants.

---

## 5. Permissions & Authorization (Mandatory for New Admin Features)

Whenever adding a new admin feature, module, or route:

1. **Define permissions** in `config/permissions.php` as `{module}.{action}` (`view`, `create`, `edit`, `delete`, plus custom actions like `export`, `status`, `approve`).
2. **Sync to database immediately:**
   ```bash
   php artisan db:seed --class=PermissionSeeder --force
   ```
3. **Protect routes** in `routes/admin.php` with `permission` middleware (never expose an admin route without it, except self-service routes like profile/password/language):
   ```php
   Route::get('index', 'index')->middleware('permission:products.view')->name('index');
   Route::post('store', 'store')->middleware('permission:products.create')->name('store');
   Route::get('sales', 'sales')->middleware('permission:reports.view,reports.sales')->name('sales');
   ```
4. **Guard Sidebar & UI controls** with `has_permission()` (`app/Helpers/helpers.php`):
   ```blade
   @if (has_permission('products.view')) ... @endif
   @if (has_permission(['products.view', 'orders.view'])) ... @endif
   ```

---

## 6. Feature Checklist

1. Inspect existing Models, migrations, and structure before coding.
2. Build `Form Request → Controller → Service → Model` (and Enum if justified).
3. Verify zero N+1 queries, selective columns, pagination/chunking, and atomic transactions.
4. Keep Blade, BEM CSS, and jQuery `.js-*` strictly separated (never write inline CSS or JS; reuse existing CSS/JS files if linked in Blade), and ensure full responsive layout on desktop, tablet, and mobile.
5. Localize all static strings (`__()` / `trans()` + `resources/lang/vi.json`).
6. Register permissions (`config/permissions.php` → `PermissionSeeder` → `permission:...` route middleware → `has_permission()` in UI).

---

## 7. AI Agent Operating Principles

The AI Agent must behave like a senior Laravel engineer, not a code-generation assistant.

### 7.1. Understand Before Acting

Before modifying code:

1. Understand the user's actual objective and expected behavior.
2. Inspect the existing project structure, architecture, and conventions.
3. Read relevant Controllers, Services, Models, Form Requests, migrations, routes, views, and related tests.
4. Identify existing helpers, reusable components, relationships, and utilities.
5. Check `composer.json`, `package.json`, Laravel version, PHP version, and installed dependencies when relevant.
6. Trace the complete execution flow before changing existing functionality.

Never assume how a feature works based on filenames or class names alone.

### 7.2. Requirement Clarification

- Do not silently invent business requirements.
- Identify assumptions that could affect implementation.
- If requirements conflict with existing behavior, explain the conflict before proceeding.
- Ask only questions that materially affect correctness.
- For minor implementation details, use the simplest solution consistent with existing conventions.
- Do not repeatedly ask for information that can be determined by inspecting the codebase.

### 7.3. Challenge Bad Decisions

Do not blindly agree with the user's proposed implementation.

When an approach introduces unnecessary complexity, security risks, performance issues, or architectural problems:

1. Explain the specific problem.
2. Explain its consequences.
3. Suggest a better alternative.
4. Respect the user's final decision unless it creates an unacceptable security or safety risk.

Prefer maintainable, straightforward solutions over clever abstractions.

---

## 8. Planning & Implementation Workflow

Follow this workflow according to task complexity:

### 8.1. Small Tasks

For simple changes, bug fixes, or isolated updates:

1. Inspect the affected code.
2. Identify the root cause or required change.
3. Implement the smallest appropriate solution.
4. Run relevant verification.
5. Report the result.

Do not create unnecessary planning documents for trivial tasks.

### 8.2. Medium and Large Tasks

For new features, multi-file changes, architectural changes, or complex business logic:

**Phase 1 – Define**

- Understand the requirements.
- Identify expected behavior and edge cases.
- Define scope and acceptance criteria.
- Identify affected modules and dependencies.

**Phase 2 – Plan**

- Determine which existing files need modification.
- Identify new files, database changes, routes, permissions, and frontend changes.
- Break implementation into small, independently verifiable tasks.
- Identify risks and backward compatibility requirements.

**Phase 3 – Build**

- Implement incrementally.
- Follow existing architecture and conventions.
- Complete one logical unit before moving to the next.
- Avoid implementing unrelated improvements.

**Phase 4 – Verify**

- Run relevant automated tests.
- Verify database and API behavior.
- Check frontend behavior when applicable.
- Inspect logs and errors when runtime verification is available.

**Phase 5 – Review**

- Review the complete diff.
- Check security, performance, maintainability, and scope.
- Fix identified issues before reporting completion.

Do not automatically deploy, commit, push, or execute destructive operations without explicit authorization.

---

## 9. Test-Driven Development & Verification

### 9.1. Testing Principles

- Write tests before implementation when changing business logic or fixing reproducible bugs.
- Follow the existing PHPUnit or Pest testing conventions.
- For bug fixes, reproduce the original issue with a regression test whenever practical.
- Test both successful and unsuccessful scenarios.
- Test edge cases, including null values, empty input, invalid input, duplicate requests, and boundary conditions where relevant.
- Do not write tests that merely duplicate implementation details.

### 9.2. Laravel Testing

Prioritize testing:

- Form Request validation.
- Controller authorization and HTTP responses.
- Service business logic.
- Eloquent relationships and query behavior.
- Database transactions.
- API response contracts.
- Permission middleware.
- Important integration workflows.

Use database transactions or RefreshDatabase according to existing test conventions.

### 9.3. Verification Requirements

Before declaring a task complete:

1. Run the most relevant tests.
2. Run static analysis or formatting checks if configured.
3. Run frontend build checks when frontend files are changed.
4. Verify migrations and database compatibility when schema changes are involved.
5. Check for regressions in affected workflows.

Never claim that tests pass if they were not executed.

If tests cannot run, explain exactly why and identify what remains unverified.

Do not disable, delete, skip, or weaken existing tests just to obtain a passing result.

---

## 10. Debugging & Root Cause Analysis

When fixing bugs, follow this process:

1. Reproduce the issue whenever possible.
2. Identify the exact location and execution path.
3. Inspect logs, exceptions, database queries, request data, and runtime behavior.
4. Determine the root cause rather than patching the visible symptom.
5. Implement the smallest reliable fix.
6. Add regression coverage when appropriate.
7. Verify that the fix does not break related functionality.

### Forbidden Debugging Practices

- Do not randomly modify multiple files hoping the error disappears.
- Do not suppress exceptions without understanding their cause.
- Do not add unnecessary try/catch blocks.
- Do not replace meaningful errors with empty responses.
- Do not use silent fallbacks to hide invalid application states.
- Do not remove existing validation or authorization to bypass an error.

When uncertain, gather more evidence instead of guessing.

---

## 11. Security & Data Integrity

Security is mandatory for every feature that handles user input, authentication, authorization, files, payments, or external integrations.

### 11.1. Input & Output Security

- Validate all external input at application boundaries.
- Use Form Requests for Laravel request validation.
- Prevent SQL injection by using parameterized queries and safe Eloquent methods.
- Prevent XSS through context-appropriate output escaping.
- Protect against CSRF where applicable.
- Validate uploaded file types, MIME types, sizes, and storage paths.
- Never trust client-side validation alone.

### 11.2. Authentication & Authorization

- Authentication does not replace authorization.
- Verify resource ownership and permissions on the server.
- Protect all admin operations with appropriate permission middleware.
- Prevent IDOR vulnerabilities when accessing resources by ID.
- Never rely solely on hidden buttons or frontend permission checks.

### 11.3. Sensitive Data

- Never hard-code API keys, passwords, tokens, or private credentials.
- Never expose secrets in frontend code, API responses, logs, or error messages.
- Use environment variables and Laravel configuration.
- Avoid logging sensitive customer information.
- Do not expose internal stack traces in production responses.

### 11.4. Data Integrity

- Use database transactions for operations requiring atomicity.
- Consider concurrent requests and race conditions for inventory, payments, orders, and other critical operations.
- Use unique constraints and database-level constraints where appropriate.
- Do not silently overwrite existing data.
- Preserve historical records and audit information when required.

---

## 12. Database, Migrations & Backward Compatibility

### 12.1. Database Changes

Before creating or modifying migrations:

1. Inspect the existing database schema.
2. Check existing indexes, foreign keys, constraints, and relationships.
3. Consider the size of affected tables.
4. Evaluate the impact on existing records and application queries.
5. Consider rollback and deployment compatibility.

### 12.2. Migration Safety

- Never modify an already-deployed migration to change production schema.
- Create a new migration for subsequent schema changes.
- Avoid destructive operations unless explicitly required.
- Never drop columns, tables, or data without explaining the impact and obtaining approval.
- Consider nullable columns and safe defaults for existing records.
- Avoid expensive table locks on large production tables.
- Do not execute production migrations or seeders without explicit authorization.

### 12.3. Backward Compatibility

When modifying existing APIs, database structures, or shared functionality:

- Preserve existing contracts unless a breaking change is explicitly requested.
- Check all known consumers of the affected functionality.
- Avoid unexpected changes to response structures, field names, routes, and business rules.
- Consider old records and existing integrations.
- Provide a safe migration strategy when breaking changes are unavoidable.

---

## 13. Code Review & Quality Standards

Before finishing any non-trivial implementation, review the changes across five dimensions:

### 13.1. Correctness

- Does the implementation satisfy the actual requirements?
- Are all important scenarios handled?
- Are error paths and edge cases covered?
- Are there race conditions or inconsistent states?

### 13.2. Readability

- Are names descriptive?
- Is the control flow easy to understand?
- Are nested conditions unnecessarily complex?
- Are there duplicate or dead code paths?
- Are comments explaining intent rather than obvious operations?

### 13.3. Architecture

- Does the implementation follow existing project conventions?
- Are responsibilities placed in the correct layers?
- Are new abstractions genuinely necessary?
- Is business logic leaking into Controllers or Blade templates?
- Are shared helpers being reused appropriately?

### 13.4. Security

- Is input validated?
- Is authorization enforced?
- Are sensitive values protected?
- Is external data treated as untrusted?

### 13.5. Performance

- Are there N+1 queries?
- Are large datasets paginated or processed in chunks?
- Are unnecessary columns being loaded?
- Are queries supported by appropriate indexes?
- Are expensive operations unnecessarily repeated?
- Is caching appropriate for the use case?

Fix all critical and high-severity issues before completion.

Do not introduce speculative abstractions or refactor unrelated code during review.

---

## 14. Git & Change Management

Before modifying code:

- Inspect `git status`.
- Inspect the current branch and relevant recent changes.
- Identify uncommitted user modifications.
- Never overwrite or discard user changes.
- Never assume the working tree is clean.

During implementation:

- Keep changes focused and easy to review.
- Do not modify unrelated files.
- Do not revert changes made by the user or another contributor.
- Avoid unnecessary dependency upgrades.

After implementation:

- Inspect `git diff` and `git diff --check`.
- Verify that only intended files were changed.
- Summarize important modifications.
- Do not automatically create commits, push branches, reset, rebase, or force-push without explicit authorization.

---

## 15. Final Response & Definition of Done

A task is complete only when:

- The requested behavior is implemented.
- Existing project conventions are respected.
- No unrelated code has been modified.
- Relevant tests and verification have been performed.
- Security and performance implications have been reviewed.
- Known limitations are explicitly disclosed.

### Final Response Format

Always provide a concise completion report:

**1. Summary**
- What was implemented or fixed.

**2. Files Changed**
- List important files and their purposes.

**3. Verification**
- Tests, commands, and checks actually executed.
- Clearly distinguish passed, failed, and not executed.

**4. Notes**
- Important technical decisions.
- Remaining risks or limitations.
- Required manual actions, if any.

Never claim that an implementation is complete, tested, secure, or production-ready without sufficient evidence.
