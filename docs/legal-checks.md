# EASM lookup seed: legal checks (v1.5.0, #258)

Prepared 23/11/2026 for APES CIC. **Not legal advice.** Every point below **needs checking** by the director before it is relied on; APHA, the local authority or a solicitor have the final say. The CSV values are guidance with a "checked on" date of 23/11/2026, not legal status. Assumes APES operates in **England** (not verified). Scotland and Northern Ireland differ.

## 1. CITES and the GB Wildlife Trade Regulations (Annexes A–D)
- **What the seed holds:** `cites_appendix` (from Species+) and `gb_wtr_annex` (read from the GB text of retained Reg (EC) 338/97 Annex, as amended to SI 2026/132, in force 6/3/2026).
- **Counts:** CITES I 26, II 131, III 13, none 162, rule 15. GB annex A 36, B 119, C 13, D 4, none 158, rule 17.
- **Annexes are not 1:1 with Appendices.** Examples in the list: Hermann's, spur-thighed and marginated tortoises, several owls, kestrel, buzzard, Eurasian lynx and grey wolf are CITES II but **Annex A**; painted turtle is not CITES but Annex B (live only); crested, gargoyle and leachie geckos and red-eyed crocodile skink are Annex D.
- **GB differs from the EU:** western diamondback and timber rattlesnakes are EU Annex D but not in the GB annex.
- **Split listings** are stored as rule text, e.g. Boa constrictor "II; I for B. c. occidentalis" / "B; A for B. c. occidentalis". **Needs checking:** COTES 2018 reg 5 presumes a split-listed specimen is Annex A when its subspecies or population cannot reasonably be determined (handled by #286).
- **Hybrids:** CITES Res. Conf. 10.17 (Rev. CoP14) and GB Annex note 11 treat a hybrid with an Annex A/B species in its previous four generations as that species. The CSV holds only the rule; the generation is a per-animal fact (#286).
- **Domesticated forms:** pet chinchillas and *Felis catus* are outside the listing ("specimens of the domesticated form are not subject").
- **Refresh:** re-check after every GB amendment SI to the 338/97 Annex.
- **Spot-check on 23/11/2026:** 12 species re-queried on Species+ (royal python, Hermann's tortoise, grey parrot, crested gecko, grey wolf, bearded dragon, axolotl, green iguana, Mexican red-knee tarantula, red-eared slider, leopard gecko, veiled chameleon). All matched the CSV.

## 2. Article 10 certificates (Annex A)
- Reg 338/97 Art 8(1) bans buying, selling, commercial display and use for commercial gain of Annex A specimens; Art 8(3) allows exemption by certificate (the Article 10 certificate). Annex B needs proof of lawful acquisition (Art 8(5)).
- GOV.UK guidance says you do not need a certificate to own or give away an Annex A specimen.
- Bambie decided on #134 (22/11/2026) that fee-paid rehoming of an Annex A animal needs an Article 10 certificate first; EASM already flags this.
- Captive-born and bred Annex X species (Reg 865/2006 Annex X, Art 62), e.g. *Testudo graeca*, *T. hermanni*, *T. marginata* and kakariki, have an exemption (#122).
- **Needs checking:** which certificate type (specimen-specific or transaction-specific) APHA would issue to a rescue; decided case by case.

## 3. Dangerous Wild Animals Act 1976
- `dwa_listed` follows the Schedule as substituted by the Dangerous Wild Animals Act 1976 (Modification) (No. 2) Order 2007 (SI 2007/2465), England and Wales. Counts: yes 49, no 295, rule 3 (Savannah, Bengal, wolfdog, by generation).
- A DWA licence is issued by the **local authority** where the animal is kept.
- **Needs checking:** whether a rescue holding a listed animal temporarily needs its own licence or any exemption applies; licence conditions (insurance, vet inspection); Scotland uses its own schedule (SSI 2008/302).

## 4. Animal Welfare Act 2006
- Applies to every animal in the list: s.4 (unnecessary suffering) and s.9 (duty of a person responsible to meet the animal's needs: environment, diet, behaviour, housing with or apart from others, protection from pain, injury and disease).
- The seed carries welfare notes on some morphs (e.g. spider, champagne, HGW, woma, jaguar ball python "wobble"; enigma leopard gecko; lemon frost; silkback; lilly white super). **Needs checking:** these come from keeper knowledge, not one authority.

## 5. Local-authority licensing
- **Animal Welfare (Licensing of Activities Involving Animals) (England) Regulations 2018 (SI 2018/486):** Schedule 1 Part 2 makes "selling animals as pets ... in the course of a business" licensable. **Needs checking:** whether fee-based rehoming by APES counts as being "in the course of a business" (the Schedule's guidance factors include selling with a view to profit or earning a fee).
- **Zoo Licensing Act 1981:** **needs checking** whether any public opening or display of wild animals at APES premises could bring the site within the Act.
- **Primate licensing (England):** the notes flag a primate licensing regime from 6 April 2026 on 16 primate rows. **Unverified:** not fetched this session.

## 6. Other notes carried in `species.csv`
- **Invasive alien species** (12 rows, e.g. red-eared, yellow-bellied and Cumberland sliders, raccoon, raccoon dog, American bullfrog, signal and marbled crayfish): keeping, breeding, sale and release are restricted. **Unverified:** written from knowledge; check GOV.UK invasive species rules and permits.
- **Wildlife and Countryside Act 1981** Schedule 4 registration for certain birds of prey: **needs checking** for the raptor rows.
- 31 species rows have "check" in `notes` (not in the CITES, annex or DWA columns). These are prompts for staff, not seed errors.

## Sources (accessed 23/11/2026 unless marked)
- Species+ / CITES Checklist: https://speciesplus.net/ · https://checklist.cites.org/
- CITES Appendices: https://cites.org/eng/app/appendices.php
- CITES Res. Conf. 10.17 (Rev. CoP14): https://cites.org/sites/default/files/documents/COP/19/resolution/E-Res-10-17-R14.pdf
- Reg (EC) 338/97 (GB text): Annex https://www.legislation.gov.uk/eur/1997/338/annex · Art 3 /article/3 · Art 8 /article/8
- SI 2026/132: https://www.legislation.gov.uk/uksi/2026/132/made
- Reg (EC) 865/2006 Annex X: https://www.legislation.gov.uk/eur/2006/865/annex/X
- COTES 2018 reg 5: https://www.legislation.gov.uk/uksi/2018/703/regulation/5
- GOV.UK Article 10 guidance: https://www.gov.uk/guidance/endangered-species-certificates-for-commercial-use
- DWA 1976: https://www.legislation.gov.uk/ukpga/1976/38 · SI 2007/2465 Schedule: https://www.legislation.gov.uk/uksi/2007/2465/schedule/made
- Animal Welfare Act 2006: https://www.legislation.gov.uk/ukpga/2006/45 (not re-fetched this session)
- SI 2018/486 Schedule 1: https://www.legislation.gov.uk/uksi/2018/486/schedule/1
- Zoo Licensing Act 1981: https://www.legislation.gov.uk/ukpga/1981/37 (not fetched this session)
- Invasive species rules: https://www.gov.uk/guidance/invasive-non-native-alien-animal-species-rules-in-england-and-wales (not fetched this session)

## UK GDPR and data protection

Staff procedures: [data-protection.md](data-protection.md). **Not legal advice.** Recheck ICO pages before each release that changes erasure or SAR behaviour.

| Topic | Source |
| --- | --- |
| Right to erasure (Art 17) | https://ico.org.uk/for-organisations/uk-gdpr-guidance-and-resources/individual-rights/right-to-erasure/ |
| Right of access (Art 15) | https://ico.org.uk/for-organisations/uk-gdpr-guidance-and-resources/individual-rights/right-of-access/ |
| Time limits / extensions | https://ico.org.uk/for-organisations/uk-gdpr-guidance-and-resources/individual-rights/right-of-access/how-long-do-we-have-to-respond/ |
| UK GDPR text | https://www.legislation.gov.uk/eur/2016/679/contents |
| Data Protection Act 2018 (exemptions Sch 2) | https://www.legislation.gov.uk/ukpga/2018/12/contents |
| England and Wales bank holidays | https://www.gov.uk/bank-holidays |
| Limitation Act 1980 (six-year claims) | https://www.legislation.gov.uk/ukpga/1980/58 |
| HMRC records retention | https://www.gov.uk/government/publications/hmrc-records-management-and-retention-and-disposal-policy |

CITES, WTR and DWA **name/address retention periods after erasure are APES policy**, not periods fixed in wildlife statute; see the table in [data-protection.md](data-protection.md).
