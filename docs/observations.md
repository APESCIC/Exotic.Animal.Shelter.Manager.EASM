# Daily observations

Structured daily observations extend the animal **Log** tab (journal work from issue #16). Admins configure observation types; admin, staff and volunteers record values on single-animal forms or on the **daily observations sheet**. Read-only users can view the log but cannot add or change entries.

## Set-up (admin)

1. Sign in as admin at `https://easm.test` (Laravel Herd; see [local/demo-data.md](local/demo-data.md) for the demo password).
2. Open **Administration → Observation types**.
3. Add types with either **Value list** (linked to a lookup list under **Administration → Lookups**) or **Free text**.
4. Optional **Sheet values**: pipe-separated options such as `Seen|Not seen`. When set, the daily sheet shows a select for those options (stored as text). Leave blank for a free-text cell on the sheet.
5. Optional **Species filter**: one species per line, matched case-insensitively against the animal’s free-text species. Leave blank to show the type for every species.
6. **Sort order** controls the column order on the daily sheet (lower numbers first).
7. **Suppress blanks** (on by default): empty cells for that column are not saved. Untick it to save blank values for included animals.
8. **Concern column**: tick this so saving a value opens a diary task for that animal (one task per animal, type and day — editing the value updates the same task).
9. Retire a type by unticking **Active**; past log entries keep their type and value.

The installer and `DatabaseSeeder` include starter reptile and bird types when lookup lists are seeded.

## Daily observations sheet

Open **Care → Daily observations** (also from an animal **Log → Bulk entry**, or an enclosure’s **Bulk daily observations** link).

- **Whole shelter** by default: every animal in care appears. Choose an enclosure (for example Reptile house) or type a location to narrow the list. Pick a date (today or a past day) and load the sheet.
- One **row per animal**, one **column per active observation type**. Cells that do not apply to that animal’s species show as —.
- **Select all** ticks every animal; untick rows you are not recording.
- Fill values and save. Each filled cell creates or updates one observation for that animal, type and date (saving again the same day updates, it does not duplicate).
- With suppress blanks on, blank cells are skipped. Concern columns also raise a diary task (see set-up).

Phone layout: the grid scrolls horizontally; filters and Select all stay usable on a small screen.

## Daily use (single animal and mobile)

- **Single animal:** open the animal → **Log** → **Add observation**. Choose a type (or legacy free-text only), enter the value and optional notes, and set the date.
- **Mobile:** **Mobile tasks** → animal → add a log entry (legacy note or type when configured).

## Edit and delete (24-hour rule)

- The author may edit or delete their own entry within **24 hours** of when it was saved.
- **Admins** may edit or delete any entry at any time.
- Other roles receive 403 on edit/delete outside those rules.
- Creates, updates and deletes are written to **audit_logs** (visible on the animal **Audit** tab when used).

## Permissions

| Role | View log | Record | Edit own (24h) | Edit any |
| --- | --- | --- | --- | --- |
| Admin | Yes | Yes | Yes | Yes |
| Staff | Yes | Yes | Yes | No |
| Volunteer | Yes | Yes | Yes | No |
| Read only | Yes | No | No | No |

Volunteers can record observations (including concern values that open diary tasks). Creating diary tasks by hand remains admin/staff only.

## Log tab filters

Filter by observation type to see entries for that type from the **last 30 days** only. Clear the filter to see the full history.

## Herd test steps

1. Run the live preview (`scripts\preview.ps1`) so local additive migrations are applied when `APP_ENV=local`.
2. As admin, open **Observation types**, add a type with sheet values `Seen|Not seen`, and confirm it appears in the list.
3. As staff, open **Care → Daily observations**, confirm the whole shelter loads, then filter to one enclosure and confirm only its animals show.
4. Tick Select all, fill a few cells (including a past date), save, and confirm one log row per filled cell; save again the same day and confirm updates, not duplicates.
5. Add a concern type, enter a concern on the sheet, and confirm one diary task; edit the concern and confirm the same task updates.
6. As volunteer, add an observation; confirm success. As read-only, open **Add observation** and confirm 403.
7. Edit your own entry within 24 hours; travel time or adjust `created_at` in a test database to confirm edit is blocked after 24 hours for non-admins.
