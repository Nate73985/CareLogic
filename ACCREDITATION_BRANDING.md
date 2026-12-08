# ACHC accreditation artwork and placement

Implemented December 7, 2026 at the client's request, using the supplied ACHC branding kit and the client-provided accreditation statement already on the About page.

## Source distinction

The supplied **Certified Consultant Brand Guidelines.pdf** is a two-page guide for ACHC Certified Consultant marks. It is not the accreditation-specific guide for the gold seal and Accredited logo. CareLogic is presented as an accredited home care agency; no Certified Consultant claim or consultant mark is used. The consultant page's CMS/ISO description is not copied into CareLogic's claims.

The supplied guide illustrates clear space using the letters AC, a 75 px screen minimum for its consultant logos, a mark positioned to the right of the company identity, and keeping ACHC branding subordinate to the company logo. Its consultant-specific link destination is not used for the different accreditation marks. This implementation applies those conservative visual principles while linking to ACHC's home care accreditation information.

ACHC's own accreditation presentation explicitly lists the gold seal and Accredited logo as branding elements and recommends a homepage or dedicated landing-page placement. Its Home Care Accreditation Process also limits accreditation claims to accredited programs, services and locations. The implementation does not add Medicare/CMS approval, certification dates, certificate numbers, survey results, or accreditation claims for every separate service.

## Artwork provenance

| Website asset | Supplied source | Treatment |
|---|---|---|
| `public/images/achc-accredited-white.png` | `ACHC Accredited Logos/ACHC Accredited Logo/Web/ACHC Accredited Logo White Background.png` | Original 300 × 301 PNG copied unchanged from the kit's web assets; corresponds to the supplied white-background PDF. |
| `public/images/achc-gold-seal.png` | `ACHC Accredited Logos/ACHC Gold Seal of Accreditation/ACHC Gold Seal of Accreditation_2018-CMYK.pdf` | Original PDF rendered at 900 × 900 pixels for browser display, with normal CMYK-to-RGB conversion; full artwork and surrounding white space retained. |

The requested PDFs were rendered and visually inspected. No AI recreation, tracing, recoloring, cropping, stretching, filters, shadows on the marks, overlays, animations, or removal of registration details were applied. The white-background artwork remains on white. The original documents in Downloads are unchanged; the branding kit and its other templates are not published.

## Placements and sizing

- Header and footer: the white-background Accredited logo is a separate link to the right of CareLogic's original logo. The two identities are not merged into a modified image. The mark renders at 80 CSS pixels wide and retains its native proportions.
- About Us: a dedicated accreditation section near the top displays the gold seal at 180 px and the white logo at 120 px on desktop; at smaller widths these become 160 px and 100 px, then stack with generous spacing. These widths remain below the company's rendered wordmark width.
- Header: native white space, 32 px horizontal separation on desktop, and header padding protect the logo's clear space. The compact mobile layout uses 20 px separation and wraps the group on narrow screens rather than compressing the ACHC mark below 80 px.
- About section: a white artwork panel has 30–40 px padding and 28–45 px separation, with the marks fully visible and no overlaid text. Stacked mobile spacing is 36 px.
- Every mark links to `https://achc.org/home-care/`, includes descriptive alternative text, and has visible keyboard focus. External links open in a new tab with `noopener noreferrer`.
- All artwork references and intrinsic dimensions live in `src/config/media.ts`; component and layout rules live in `src/components/accreditation.tsx` and `src/app/accreditation.css`.

The 75 px figure is explicitly a requirement in the provided **consultant** guide, not a claim that the complete accreditation-specific guide was supplied. A search-indexed copy of ACHC's accreditation guide discussed subordinate sizing and header/footer use, but its host was unavailable for full download. A future revision of ACHC's current accreditation guide from Customer Central should take precedence over these conservative implementation choices. Update the display if ACHC supplies more specific requirements.

## Additional examples researched

- **ACHC, After Accreditation presentation, slides 19–21:** identifies both branding assets and suggests website/homepage or dedicated-page use. Primary ACHC source: https://www.achc.org/wp-content/uploads/2022/04/2018-hh-after-accreditaiton-final-rebranded.pdf
- **Accessible Home Health Care, Houston:** displays the gold seal beside a distinct accreditation heading and explanatory copy. Used as a layout example only; none of that business's claims, contact details, reviews or other artwork were copied: https://www.accessiblehomehealthcare.com/houston-tx/
- **Advanced Home Care Services:** search-visible use of the gold seal and Accredited mark in company/contact branding. Used only as supplementary placement inspiration: https://www.advancedhealthcolorado.com/index.html
- **ACHC's own brand-guideline announcement:** directs accredited organizations to the supplied branding kit and Customer Central for approved marks: https://achc.wordpress.com/2015/01/12/achc-brand-guidelines-2015/
- **ACHC Home Care Accreditation Process, public-information section:** https://achcu.com/wp-content/uploads/2023/06/Home-Care-Accreditation-Process-2023.pdf

## Maintenance

The owner is responsible for keeping the displayed accreditation status and scope current. Remove the marks and update accreditation copy if accreditation expires, is terminated, or is revoked, as required by the supplied guide. Do not substitute Certified Consultant marks or treat accreditation as a blanket credential for unrelated programs. Request current accredited-provider artwork/guidance from ACHC if requirements change.
