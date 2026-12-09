# Design QA — MLT, 09.12.2026

Source visual truth: `docs/design-qa/mlt-selected-hybrid.png`.
Implementation: http://127.0.0.1:8088/ (local only).
Final browser screenshot: `docs/design-qa/mlt-hybrid-desktop-full.jpg`.
Mobile screenshot: `docs/design-qa/mlt-hybrid-mobile-full.jpg`.
Admin screenshot: `docs/design-qa/mlt-homepage-admin.png`.

## Evidence and normalization

The source is an 837 × 1880 generated desktop concept, with no stated CSS viewport or DPR. It specifies art direction and composition, not a pixel-exact browser layout. Desktop implementation was captured through Chrome's full-size screenshot UI at a 1440 CSS px viewport (auto height 1065 in the preview), DPR 2: 2880 × 6150 pixels. The delivered JPEG is normalized to 1440 × 3075. Mobile: 375 CSS px, DPR 2, original capture 750 × 8880; JPEG 375 × 4440. Responsive views at 320, 375 and 768 px were observed directly. A prior 1920 px view revealed the hero wrap issue.

Both source and implementation were opened together in the same comparison input: `docs/design-qa/design-comparison.png` (first captured comparison) and `docs/design-qa/design-comparison-final.png` (revised). Both columns are resized to 650 px width, with no stretching of aspect ratio. The different full-page heights are retained. The final focused hero comparison is `docs/design-qa/design-hero-comparison.png`, also opened and inspected. It resolves the heading, hero/photo balance, navigation and button surfaces more clearly than the full-page sheet.

The final desktop/mobile capture shows the video after the playback check, stopped at the end with its replay button. This is intentionally different from the source's illustrative poster. No UI was retouched in the deliverable captures. The first mobile capture had unloaded lazy images below the viewport; it was discarded and recaptured after scrolling through the actual page.

## Findings and iteration history

1. [P2, fixed] Hero heading wrapped into three lines at a wide desktop viewport. The panel's fixed max-width combined with the centered page gutter constrained the copy. Removed that cap, inserted a safe line break after the first sentence, and adjusted mobile font sizes. Revised 1440, 768, 375 and 320 px evidence shows the intended two-line heading without clipped words.
2. [P2, fixed] Initial desktop text looked too small against the chosen composition. The first full-view comparison records this density difference. Increased desktop section headings, product titles, body text and footer copy while retaining comfortable content width. The revised combined comparison confirms a stronger hierarchy. The generated source still has a larger relative type scale; the production version uses readable CSS sizes (17–24 px body, 50–54 px section headings at 1440) and a bounded 1360 px content shell. This remaining proportional difference is accepted as responsive adaptation, not a literal pixel clone.
3. [P2, fixed] Native video controls alone gave a weak start affordance. Added a centrally placed button with the official Tabler player-play icon, accessible name, native-control fallback and playback-error text. Clicking it in Chrome started the original movie; the overlay hid during playback and returned at the end. Added a stable 16:9 player box containing the unaltered 4:3 video, preventing aspect-ratio jumps.
4. [Capture issue, resolved] A full-size capture made while scrolled placed the sticky navigation inside the page. Recaptured after focusing the actual page and using Ctrl+Home. The final comparison contains a single header at the top.

## Required fidelity surfaces

- Fonts/typography: locally hosted Manrope, strong 750 display weight and restrained tracking; clear two-line hero. Real HTML text remains editable and accessible. The concept does not identify a font file, so Manrope is the implementation match, not a claimed exact font identification. Mobile headings, German compound words and navigation checked visually.
- Spacing/layout: panoramic hero and diagonal material panel, three equal desktop cards, service split, video split, contact band and compact footer preserve the chosen sequence. Tablet uses two product columns; mobile uses one and places the photo above the hero copy. Native controls and the extra video description are intentional functional additions.
- Colors/tokens: light silver material, black text, #565F64 secondary copy, #00A19B actions, white highlights. No black public-site background and no dark-mode override. Derived silver tints are used for depth. Buttons and links contain no arrows. Keyboard focus is retained; hover is not the sole indication of interactivity.
- Images/assets: independent generated production-line hero, generated raster silver material, authentic imported product/workshop photos, original MP4 and original video poster. No fabricated product imagery. Official locally vendored Tabler icons; no external runtime CDN. The 640 × 480 source movie is visibly lower-resolution than the concept and remains so to preserve authentic footage.
- Copy/content: correct machine titles and descriptions; no invented inventory guarantees. German public copy, Russian CMS. Original video placed on home and Trepko product page. Extra catalogue link and explanatory video copy support navigation and are accepted additions.

## Interaction and technical checks

- Homepage native video playback verified to completion (13.568 s), new overlay start verified separately; no console messages/errors in the checked public state.
- Mobile menu opens and closes; layout inspected at 320, 375 and 768 CSS px.
- Local admin sign-in and new homepage editor verified visually. Saving unchanged values returned “Главная страница обновлена.”. Selected machines/order, independent hero selector, limit and video settings present.
- 21 unit/security checks and 63 isolated HTTP workflow checks passed. HTTP coverage includes homepage selection/order/exclusions, catalogue independence, stale-save 409, video association/ranges/HEAD, private paths, CSRF, roles, uploads and backups.
- PHP syntax 48/48 files valid. Installed public pages, seeded media and video are checked by the final handoff crawl.
- No production deployment. SMTP and legal pages remain pre-launch work. No claim of independent penetration testing or complete WCAG media compliance; captions/transcripts are not supplied.

## Implementation checklist

- [x] Apply the selected hybrid in the existing CMS.
- [x] Independent banner; homepage product selection and order.
- [x] Preserve/import original video; connect to Trepko.
- [x] Fix heading, density and playback affordance; recapture and compare.
- [x] Inspect desktop/mobile and save usable full screenshots.
- [x] Preserve private rollback snapshot and create source-only ZIP.

Follow-up P3 polish: if MLT supplies original high-resolution factory photography/video, replace the illustrative hero and low-resolution movie using the same presentation. This is a content improvement, not a remaining implementation blocker.

final result: passed
