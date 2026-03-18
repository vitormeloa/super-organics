# Super Organics Engineering Problem

This repository contains a small Laravel 13 API for a B2B lead CRM. I implemented the requested lead notes feature, added a pragmatic lead schema so the endpoint is runnable, and documented the architecture decisions below.

## Stack

- PHP 8.5
- Laravel 13
- SQLite
- Pest 4

## How To Run

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

To run the automated checks:

```bash
./vendor/bin/pest
```

## Implemented API

### Create a note for a lead

`POST /api/leads/{lead}/notes`

Request body:

```json
{
  "note": "Buyer wants to review wholesale pricing."
}
```

Behavior:

- Validates that `note` is present and is a string.
- Uses `Auth::user()` to associate the note to the logged-in sales rep.
- Returns the created note with its related user and lead.

Note: I did not build authentication because the prompt explicitly said not to. The controller assumes authentication already exists and returns `401` if no user is resolved. The Pest feature test uses Laravel's `actingAs()` helper to simulate that.

## Part 1: Debug & Review

### What performance problem exists in this code?

The main issue is an N+1 query problem. The controller loads every lead in one query, then runs one extra query per lead to fetch the assigned user. If there are 500 leads, that becomes 501 queries. It also loads the full table into memory with no pagination, which gets expensive fast.

### How would you fix it in Laravel?

I would switch to Eloquent relationships and eager loading so Laravel fetches the users in one additional query instead of one query per lead. I would also paginate instead of returning the full table at once.

Example direction:

```php
$leads = Lead::query()
    ->with('assignedUser')
    ->paginate(50);
```

That approach is simpler to maintain, avoids the N+1 query pattern, and scales better for API responses.

### If the table grows to 1M leads, what database changes would you consider?

I would add indexes based on the way the CRM is used, especially on `assigned_user_id`, status fields, and timestamps used for sorting or filtering. I would avoid loading large result sets and move to paginated or cursor-based reads. If the workload keeps growing, I would also consider read replicas for reporting, archive strategies for stale leads, and possibly search infrastructure for fast filtering by company/contact fields.

## Part 2: Data Modeling

### Table structure

`leads`

- `id`
- `name`
- `assigned_user_id`
- `created_at`
- `updated_at`

`lead_notes`

- `id`
- `lead_id`
- `user_id`
- `note`
- `created_at`
- `updated_at`

### Indexes

- Foreign keys on `lead_id` and `user_id`
- Composite index on `lead_notes (lead_id, created_at, id)` to support "latest note per lead" queries
- Composite index on `lead_notes (user_id, created_at)` for rep activity/history queries

### Laravel migration

The migrations live in:

- `database/migrations/2026_03_18_010400_create_leads_table.php`
- `database/migrations/2026_03_18_010500_create_lead_notes_table.php`

### How would you query the latest note for each lead efficiently?

I would model a `latestNote()` relationship on `Lead` using Laravel's one-of-many support and back it with the composite index on `(lead_id, created_at, id)`. That lets the database find the newest note per lead without scanning all notes in application code.

In this project the relation is:

```php
public function latestNote(): HasOne
{
    return $this->hasOne(LeadNote::class)->latestOfMany(['created_at', 'id']);
}
```

Then the query becomes:

```php
Lead::query()->with('latestNote')->paginate(50);
```

## Part 3: Feature Implementation

### Added pieces

- `Lead` model
- `LeadNote` model
- `StoreLeadNoteRequest` for validation
- `LeadNoteController@store`
- `POST /api/leads/{lead}/notes` route
- Database migrations for `leads` and `lead_notes`
- Feature tests covering success, validation failure, and unauthenticated access

### Extra architecture improvement

I also added `GET /api/leads` with eager loading of the assigned user and latest note. That directly addresses the scaling issue described in Part 1 and shows the architecture I would move production toward.

## Part 4: Engineering Thinking

### If this CRM grows to 50 sales reps and 500k leads, what would you improve next?

My next priorities would be:

- Better filtering, pagination, and search so reps can find the right leads quickly
- Authorization rules so reps only access the accounts they should see
- Auditability around notes and lead assignment changes
- Background jobs for imports, enrichment, notifications, and heavy reporting
- Monitoring around slow queries, failed jobs, and API latency

### Where could AI automation help this CRM?

AI would be useful for summarizing long note histories, drafting follow-up emails, suggesting next actions, ranking leads by likelihood to convert, flagging stale opportunities, and extracting structured insights from free-text notes. I would use AI as an assistant to reps, not as an unreviewed decision-maker.
