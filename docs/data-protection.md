# Data protection guide for APES (EASM)

Staff guide for handling UK GDPR requests in Exotic Animal Shelter Manager. **Not legal advice.** The director confirms the final text before each release. Primary sources are listed in [legal-checks.md](legal-checks.md#uk-gdpr-and-data-protection) and should be rechecked when ICO guidance changes.

## Right to erasure

Use **People → Erase or anonymise (UK GDPR)** (administrators only). EASM:

- Removes contact details, notes, flags, preferences and linked application / waiting-list personal copies.
- Keeps animal movement history linked to the system contact **Anonymised person**.
- Creates **legal holds** where UK GDPR Art 17(3) allows retention for a legal obligation or legal claims. Each hold keeps only **name, address and date**, with a reason and end date.

| Record | Keep until | Basis |
| --- | --- | --- |
| Finance (donations, fees, sales) | 6 years after the end of the financial year | HMRC retention ([GOV.UK](https://www.gov.uk/government/publications/hmrc-records-management-and-retention-and-disposal-policy)) |
| CITES / WTR proof of origin or transfer for an Annex A/B animal | While APES holds the animal, then 6 years after it leaves | **APES policy**, not a fixed statute period (aligned with the Limitation Act 1980 six-year claim window) |
| DWA licence and named keepers | Licence end + 6 years | **APES policy**, not a fixed statute period |
| Animal Welfare Licensing 2018 records (only if APES holds such a licence) | 3 years from creation | Licensing practice |
| Incidents (bite, escape, injury; animal-control cases in EASM) | 6 years after the incident | Legal claims (Limitation Act) |

When a hold’s end date passes, EASM anonymises the held name and address automatically (`easm:anonymise-expired-holds`, daily on Cloudron’s scheduler).

**Backups:** erased data may still exist in encrypted backups that are put beyond use and expire on the backup retention schedule ([ICO guidance on deleting personal data](https://ico.org.uk/for-organisations/uk-gdpr-guidance-and-resources/individual-rights/right-to-erasure/)).

Gift Aid does not apply to APES as a CIC that cannot be a charity (HMRC CTM40145).

## Subject access requests

Use **People → Subject access requests** (administrators only). EASM logs the request and builds an electronic ZIP (CSV/JSON plus an Article 15 cover sheet). EASM does **not** email the export.

### Deadlines

- **One month** from the latest of: date received, ID received, or fee paid (fees are exceptional).
- Count the same calendar day next month, or the last day of that month if there is no such date, then move to the next England and Wales working day (GOV.UK bank holidays).
- **Clarification** pauses the clock from the day asked to the day answered (UK GDPR Art 12A(5)).
- An extension of up to **two further months** is allowed only if the extension notice is logged **within the first month**. After that, EASM disables the extension fields.
- **No fee** in the normal case. A reasonable admin fee may apply only for manifestly unfounded or excessive requests or extra copies ([ICO](https://ico.org.uk/for-organisations/uk-gdpr-guidance-and-resources/individual-rights/right-of-access/)).

### Search and withholding

- Search must be **reasonable and proportionate** (Art 15(1A)).
- Admins may withhold or redact an inventory section and must record a reason: third-party data (DPA 2018 Sch 2 para 16), legal privilege (para 19), or manifestly unfounded or excessive. Withheld items appear in the SAR log and are **not** in the ZIP.

### Cover sheet

The export cover sheet summarises Art 15(1) information: purposes, recipients, retention, rights, source, and how to complain to APES and the ICO.

## Wildlife records after erasure

CITES, WTR and DWA-related holds keep a **name and address** after erasure so APES can show lawful acquisition, licence conditions and transfer history. Those retention periods for CITES, WTR and DWA are **APES policy**, not periods fixed in statute; they follow the six-year Limitation Act claim window as a practical guide. Confirm with APHA or the licensing authority when unsure.

## Where to click in EASM

- Erasure: person record → **Erase or anonymise (UK GDPR)**
- Subject access: person record → **Subject access requests**
- Activity log entries for erasure and SAR export intentionally avoid personal field values

## Sources (recheck before release)

See [legal-checks.md — UK GDPR and data protection](legal-checks.md#uk-gdpr-and-data-protection).
