# OpenCode Creative Brief — CHS SC · UIM Landing Page Design Challenge

## Mission

Create **TWO completely different, extraordinary, production-quality interactive landing-page prototypes** for the **CHS Student Council · Unified Internal Mechanism (UIM)**. Treat this as a premium digital-experience design challenge, not a routine dashboard facelift. Be bold, imaginative, editorial, cinematic, polished, and memorable. You have **full creative freedom over visual direction, layout, composition, typography, motion, interaction, and storytelling**. Do not simply restyle the current landing page or create two color variations of the same design.

**Prototype first. Do not integrate either concept into Laravel yet.** Deliver two independently runnable HTML experiences in the project root, plus a comparison/readme. Wait for my selection before implementing anything in the application.

## Context and content to discover

This is a real student council platform for the College of Health Sciences. Inspect the existing repository and current public landing page to understand the institution, council identity, committee structure, members, photo carousel, real imagery, and public request pathways. Read relevant `AGENTS.md` instructions and any existing design references. Discover the actual content and asset locations from the project; do not fabricate member names, photos, titles, committee identities, statistics, or contact information.

The current landing page includes, among other elements:
- Institutional/student council identity and UIM introduction.
- A **real photo carousel** featuring council/committee images (not a static hero logo).
- About UIM / how the platform works.
- Adviser, president, and vice-presidents / leadership.
- Committee profiles and **all actual committee member photographs**.
- Committee descriptions, officers, roster, and relevant contact links.
- Public request pathways (e.g. financial support, assistance, document tracking, as supported by existing routes).
- Contact information, navigation, and footer.

Preserve the **meaningful content and real functional destinations**, but feel free to completely reimagine their presentation, sequence, and information architecture. Every existing member must remain discoverable, and the actual photo carousel must remain a working carousel in both concepts. Use real project images wherever available. If a source image is missing, display a tasteful labeled placeholder and report it; never silently replace a member's photograph with a different person's image.

## Skill and tool mandate

Before designing, **discover and use all relevant available design, frontend, UI/UX, animation, accessibility, browser-testing, and codebase-analysis skills/tools** in your OpenCode environment. In particular, look for installed **Emil Kowalski** and **Pockoc** design skills if present, and use their actual instructions where applicable. You may use Graphify to understand existing components/assets and dependencies. Read the relevant skill files before implementation; do not merely name-drop them. If a named skill is unavailable, say so and continue using available alternatives. Do not install untrusted packages or run arbitrary setup scripts without approval.

## The two concepts

### Concept A — Immersive / expressive

Create a high-impact, art-directed experience with a compelling visual narrative. Think sophisticated editorial motion, daring but controlled composition, large typographic moments, purposeful imagery, layered depth, delightful transitions, and inventive ways to explore the council and its committees. Make it feel bespoke, not a template.

### Concept B — Radical alternative

Create a **genuinely different** design system and interaction model. It can be gallery-like, architectural, exhibition-inspired, futuristic, experimental, or another compelling direction you choose. Surprise me. It should be equally premium but unmistakably different in structure, hierarchy, visual language, and interaction patterns from Concept A.

These are creative prompts, **not stylistic constraints**. You may replace either direction if you can justify a more exciting concept. Do not constrain yourself to the current Quiet Elevation palette, card patterns, or header styles.

## Non-negotiable product truths (not aesthetic restrictions)

1. Both outputs must be **standalone, interactive, responsive HTML prototypes** viewable locally in a browser. Use CSS and JavaScript as needed; avoid reliance on paid services or remote-only assets. If local project images are referenced, ensure paths work from the project root; package any needed assets in a clear adjacent directory.
2. **Two distinct landing pages**, not one page with a theme toggle or small variations.
3. The hero contains a **functional multi-image photo carousel** with previous/next controls, slide indicators, keyboard support, and touch/swipe where feasible. Autoplay is optional and must pause on hover/focus and honor `prefers-reduced-motion`.
4. Display **all real leadership and committee member photos**, with names/roles and appropriate grouping. Use an intuitive way to browse a potentially long roster (tabs, filters, expandable sections, directories, etc.), without hiding people permanently or omitting anyone.
5. Include and clearly connect the existing council/committee information, request types, and contact pathways. Prototype links may show informative previews when live routing is unavailable, but must not falsely imply that a request was submitted or a user was authenticated.
6. Maintain professional legibility, sensible content hierarchy, accessible color contrast, semantic HTML, keyboard focus, meaningful alt text, and responsive behavior. Ambitious visuals should not sacrifice usability.
7. Design and test for desktop, tablet, and mobile. Avoid horizontal overflow, overlapping elements, broken carousels, and giant empty sections.
8. Use high-quality iconography such as **Lucide**, preferably with locally bundled or inline SVG assets. Avoid emoji as primary interface icons.
9. This is a **public landing page** exploration. Do not redesign or modify the internal Documents workspace or authentication/backend systems as part of this task.
10. Do not include demo login shortcut buttons or fake member records.

## Suggested workflow

**Step 1 — Discovery.** Inspect routes, Blade templates, existing landing-page sections, member data sources, committee assets, carousel assets, existing JS/CSS, and applicable skill instructions. Produce a concise inventory of the actual content and a plan for each concept.

**Step 2 — Creative direction.** Define two distinct art directions with a short design rationale, type scale, color strategy, interaction philosophy, and section map. Do not wait for approval unless blocked by missing essential information; proceed to prototype both.

**Step 3 — Build.** Create:
- `uim-landing-concept-a.html`
- `uim-landing-concept-b.html`
- `UIM_LANDING_CONCEPTS_REVIEW.md` (creative rationale, feature inventory, asset mapping, interactions, known limitations, and how to open each prototype)

You may add an `uim-landing-assets/` directory for images/icons/scripts/styles if useful. Keep prototypes isolated from Laravel production assets unless explicitly approved.

**Step 4 — Polish.** Add intentional motion and microinteractions; polished navigation, carousel, committee discovery, member profiles, CTA states, hover/focus behavior, and thoughtful mobile adaptations. Make the interactions actually work in the prototype, not just look clickable.

**Step 5 — Validate.** If browser automation is available, render both at approximately 1440px, 1024px, 768px, and 390px widths, inspect screenshots, click through interactive components, and fix issues. Check browser console and JavaScript syntax. If browser tooling is unavailable, run available static checks and state that visual testing was not performed. Avoid claiming checks that were not run.

## Quality bar

Aim for the visual craft of an exceptional creative agency launch: deliberate typography, beautifully paced sections, premium interaction details, distinctive composition, real content, and a cohesive narrative. **Extravagant should mean memorable and carefully art-directed, not cluttered, noisy, or inaccessible.** Make both concepts worthy of a portfolio case study.

## Repository safety

- Do not modify the existing Laravel landing page, routes, controllers, authentication, permissions, database, or existing user assets in this prototype phase.
- Do not run migrations, seeders, database resets, or guarded database-backed tests without explicit approval.
- Do not commit, push, deploy, or modify unrelated working-tree files.
- Reuse and reference existing assets read-only where possible. Do not overwrite or rename originals.
- Do not assume staging or production deployment is available.

## Final response

Provide direct relative paths to both HTML prototypes and the review file. Summarize how the concepts differ, which real assets/content were reused, how all member photographs are represented, interactions implemented, skills/tools actually used, validation performed, and any limitations. **Ask me to choose A or B before Laravel integration.**
