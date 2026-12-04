# Servana by Citrus — Frontend Software Development Plan (Change Set of 14 November 2026)

**Status: plan only.** Nothing in the repository was changed or run. Requirement IDs (`SRV-CHG-nn.n`), decisions (`DEC-nn`) and backend work IDs (`SRV-BE-nn`) are defined once in `Servana_Backend_Software_Development_Plan.md`; this document references them and does not repeat the register. Frontend work IDs are `SRV-FE-nn`; frontend tests are `T-FE-nnn`.

**Corrective pass, 15 November 2026 (documentation only).** This file was amended in place. Added: the asset register with every design and landing image inspected (A.3.1); the host landing and entry matrix with the navigation effect of retiring Get Started (B.1); authenticator screen states and wording (C.5.1); all-branches behaviour by role (C.10.1); online payment states by role (C.18.1); feature availability by role and width (G.1); contracts for all 100 Guide lessons (I.1); field lists from the four document designs and two email designs (J.1, J.2); a card for every work ID (L.1.1); added tests (L.2.1). Existing IDs are unchanged.

**Corrective pass 2, 16 November 2026 (documentation only; owner directive OD16).** Amended in place with the Backend plan (F.15, F.17, F.18). The **Super Administrator** chooses, inside Servana, the gateway for Servana subscription payments (paid to Citrus Labs Limited) and, separately, for customer payments to merchants (paid to each merchant), from Wallet-published eligible choices only; merchant staff choose a payment **method**, never a provider. A merchant's sales-settlement frequency is a request the provider confirms; a separate **payout period** exists only for money Citrus itself owes a merchant under an enabled programme (none exists yet). Changed or added: B and B.1 (one new Super Administrator page: 152 → 153), C.17, C.18, C.18.1, C.21, C.22 (canonical payment surface map), C.23 (Payment gateways — new SRV-FE-21), C.24 (Payout preferences and Citrus payables — new SRV-FE-22), D (journeys 13–16), G, G.1, H, I.1 (G-SA-06, G-SA-07, G-MA-12, G-MA-14, G-FI-04, G-FI-14, G-FO-13 updated; no new lesson or engine), L.1, L.1.1, L.2.2 (T-FE-230…T-FE-251), L.3, L.4, L.6. No role, host, permanent Get Started entry or second Guide engine is added.

---

## A. UX baseline

### A.1 Current frontend (VERIFIED_REPOSITORY, `main` / `b3e7537`, inspected 14 Nov 2026)

Vue `^3.5` + TypeScript `^5.6`, Pinia, vue-router `^4.4`, Tailwind `^4.3`, Heroicons, Vite `^8`, Vitest, Playwright with axe. Source in `resources/spa/src`: 272 `.vue` files, 155 spec files. One application serves eight account hosts (`CLAUDE.md` §3A).

| Area | Files (existing) |
|---|---|
| Layouts | `layouts/{PublicLandingLayout, AuthLayout, PlatformAdminLayout, MerchantLayout, BranchLayout, HumanResourceLayout, FinanceLayout, FrontOfficeLayout, PersonnelLayout, AuditLayout}.vue` |
| Shell | `components/layout/{AppShell, RoleShell, RoleLandingScaffold}.vue`; `components/navigation/{HeaderGroupNavigation, RoleNavigation, GatedNavigationEntry}.vue` |
| Shared UI | `components/ui/Sv*.vue` incl. `SvLogo`, `SvFixedFooter`, `SvButton`, `SvMoney`, `SvTonalPageHeader` |
| Public | `pages/public/{PublicLandingPage, PublicFaqPage, PublicLegalPage, PublicNotFound}.vue`; `components/landing/*`; `content/landing/*` |
| Access | `pages/auth/{Login, CheckEmail, Verify, MfaSetup, MfaChallenge, RegisterMerchant, AccessDenied}.vue`; `pages/get-started/RoleGetStarted.vue`; `pages/onboarding/FirstTimeSetup.vue`; `components/onboarding/GetStartedChecklist.vue` |
| Documents | `pages/invoicing/{InvoiceDetail, InvoiceList, InvoiceCreate}.vue`; `pages/finance/{ReceiptDetail, ReceiptList, RefundDetail, RefundList}.vue`; `pages/payments/*` |
| Navigation contract | `docs/frontend/navigation/servana-user-account-navigation-map.yaml` (handwritten authority, 160 pages) → generated `navigation/navigationRegistry.generated.ts` |

### A.2 Owner-reported defects versus inspected evidence

| Owner statement | Inspected evidence |
|---|---|
| Landing page too long | Contract lists up to 16 regions; page renders hero, problem, solution, features, how-it-works, benefits, testimonials, pricing, FAQ (`landingContract.ts`, `PublicLandingPage.vue`) — consistent |
| Logo small, brand name duplicated | `AuthLayout.vue` renders a 32 px logo; `SvLogo` sizes 24/32/48; duplication in `LandingHeader.vue` not confirmed line-by-line (`VERIFY_DURING_IMPLEMENTATION`) |
| Get Started appears after login | Eight `{account}.get-started` routes and nav entries exist — confirmed |
| Legal/FAQ links after login | `AppShell.vue:430` passes `legalRole`, so three legal links show when signed in; FAQ is already absent there — partly confirmed |
| Redundant dashboard buttons | Not located by search; each `*Dashboard.vue` to be checked (`VERIFY_DURING_IMPLEMENTATION`) |
| Mobile cluttered | Not assessed (no browser run); treated as owner-reported |

### A.3 Visual authority

1. Servana Brand Identity (colours, type, tone). 2. Six inspiration images, layout and interaction only: `Landing page`, `Login page`, `Dashboard page`, `Notifications page`, `Billings page`, `Profile page` (`…\Products\Template\UI-UX Design Inspiration\Servana`, all inspected). 3. Four document designs in `public/assets/invoice_and_receipt_designs/` (traced-path SVGs; all four inspected — A.3.1). 4. Existing component conventions.

#### A.3.1 Asset register and approval state (inspected 15 November 2026)

States: `APPROVED` (owner has confirmed as final — none yet in the sources); `REFERENCE_INSPECTED_PENDING_OWNER_APPROVAL`; `AVAILABLE_UNINSPECTED`; `MISSING`; `RETIRED`. Everything below was opened and viewed in this pass unless marked. No asset is treated as final until the owner approves it.

| Asset | File | Format, size | Used on | Theme | State | Notes |
|---|---|---|---|---|---|---|
| Logo icon + name | `public/assets/brand/Logo_icon_and_brand_name.svg` | SVG | header, access layout, landing, documents, emails | light | REFERENCE_INSPECTED_PENDING_OWNER_APPROVAL | untracked in the working tree on 14 Nov |
| Logo icon only | `public/assets/brand/Logo_icon_only.svg` | SVG 1254 × 1254, titled "Servana logo icon" | collapsed navigation, favicon source, mobile header | light | REFERENCE_INSPECTED_PENDING_OWNER_APPROVAL | — |
| Former raster logo | `public/assets/brand/Logo.png` | — | `SvLogo.vue:42` still points to it | — | RETIRED in the working tree (deleted, uncommitted) | `SvLogo` and the logo contract specs must move to the SVGs (FE-01, DEC-13) |
| Dark or reversed logo | — | — | dark theme header | dark | MISSING | until supplied: light lock-up on a light plate |
| Favicons, manifest | `brand/favicon*.png`, `favicon.ico`, `android-chrome-*.png`, `apple-touch-icon.png`, `site.webmanifest` | PNG/ICO | browser | — | AVAILABLE_UNINSPECTED (listed, not opened) | regenerate from the icon SVG if the mark changed |
| Invoice on screen | `invoice_and_receipt_designs/invoice_platform.svg` | traced SVG | C.12 | light | REFERENCE_INSPECTED_PENDING_OWNER_APPROVAL | inspected earlier |
| Invoice PDF | `…/invoice_pdf.svg` | traced SVG, A4 portrait (render 1000 × 1414) | invoice download | light | REFERENCE_INSPECTED_PENDING_OWNER_APPROVAL | field list in J.1 |
| Receipt on screen | `…/receipt_platform.svg` | traced SVG (render 1000 × 1250) | C.13 | light | REFERENCE_INSPECTED_PENDING_OWNER_APPROVAL | field list in J.1; uses an M-PESA wordmark |
| Receipt PDF | `…/receipt_pdf.svg` | traced SVG, A4 | receipt download | light | REFERENCE_INSPECTED_PENDING_OWNER_APPROVAL | inspected earlier |
| Transactional email | `…/servana_transactional_email_design.png` | PNG 948 × 1659 | invoice and payment update email | light | REFERENCE_INSPECTED_PENDING_OWNER_APPROVAL | not listed in the earlier draft of this plan; J.2 |
| General email | `…/servana_general_email_design.png` | PNG 948 × 1659 | product and onboarding emails | light | REFERENCE_INSPECTED_PENDING_OWNER_APPROVAL | footer shows placeholder contacts (`support@servana.com`, a sample phone number, `www.servana.com`) and the line "Manage. Serve. Grow." — none is an approved value |
| Landing images | `landing_page_images/{role}/n.png` with generated `-w640`, `-w1024`, `-w1440` in AVIF and WebP | 16:9 and 4:3 mixed | landing sections per host (B.1) | light only | per image, below | four selected per role have generated variants |
| Third-party marks (M-PESA, authenticator app names, store badges) | none in the repository | — | receipt, payment method, authenticator setup | — | MISSING | text labels until licensed marks are supplied |

**Landing images by host — the four with generated variants** (sections: 1 hero, 2 the problem, 3 how it works, 4 trust and security).

| Role folder | Hero | Problem | How it works | Trust | Finding |
|---|---|---|---|---|---|
| `merchant_administrator` | 1 | 3 | 6 (four numbered steps) | 5 (product collage) | 5 shows a "$250.00" figure |
| `merchant_audit` | 1 | 3 | 6 | 8 | 8 contains a "Magic Link — Secure access" tile |
| `merchant_branch` | 1 | 3 | 6 | 9 | none |
| `merchant_finance` | 1 | 3 | 4 (five steps) | 5 | none seen at inspection size |
| `merchant_front_office` | 1 | 2 | 5 | 6 | 1 and 6 show "$" amounts |
| `merchant_human_resource` | 1 | 3 | 5 | 8 | 8 contains an "Access with Magic Link" card |
| `merchant_personnel` | 1 | 2 | 5 (step 2 reads "Magic Link & Login … no passwords to remember") | 4 | 5 contradicts change 02; 1 and 4 show "$" amounts |
| `super_administrator` | 1 | 3 | 6 (five steps) | 9 | 1 shows "$" amounts in a dashboard mock |

Consequences: images whose baked-in text describes Magic Link login (`merchant_audit/8`, `merchant_human_resource/8`, `merchant_personnel/5`) are `RETIRED` for the sections they were chosen for once authenticator login ships, and need replacement artwork (DEC-28). Images that show dollar amounts conflict with regional currency presentation (change 12) and are flagged for the same replacement round; until then the accompanying copy must not refer to the figures. Alt text for each image is written from what the image shows (people, setting, the Servana screen), never from the baked-in words. No dark-theme variants exist; in dark theme the images sit on a neutral plate.

### A.4 Preservation

All routes, legal and FAQ pages, role dashboards, theme rules (light default, explicit dark), fixed footer behaviour, left navigation for merchant accounts and header navigation for the Super Administrator stay as built unless a row in chapter C changes them.

---

## B. Actor, host and route map (target)

Hosts are routing context only; the server authorises every request. Paths are host-relative.

| Actor | Host | Public entry | Get Started (public) | Sign-in | After sign-in | Profile menu |
|---|---|---|---|---|---|---|
| Merchant Administrator | `servana.ke` | `/` landing | `/get-started` → merchant registration | `/login` | `/setup` if incomplete, else `/dashboard` | My profile (direct) unless Branch Profile permitted |
| Super Administrator | `citrus.servana.ke` | `/` | explains internal approval; no self-registration | `/login` (domain + approval gated) | `/dashboard` | My profile |
| Branch Manager | `branch.` | `/` | activation guidance | `/login` | `/dashboard` | dropdown: Branch profile, My profile |
| HR | `hr.` | `/` | activation guidance | `/login` | `/dashboard` (All branches) | My profile |
| Finance | `finance.` | `/` | activation guidance | `/login` | `/dashboard` (All branches) | My profile |
| Front Office | `office.` | `/` | activation guidance | `/login` | `/dashboard` | My profile |
| Personnel | `staff.` | `/` | activation guidance | `/login` | `/dashboard` | My profile |
| Audit | `audit.` | `/` | activation guidance | `/login` | `/dashboard` (All branches) | My profile |

Common public routes on every host: `/`, `/get-started`, `/login`, `/login/code`, `/activate/:token` (PROPOSED path; existing `Verify` route may be reused), `/setup/authenticator` (enrolment-only session), `/faq`, `/legal/{data-policy|privacy-policy|terms-of-service}`. Guards: `requiresAuth`, `requiresSetupComplete`, permission meta from the navigation registry, new `deviceAvailability` meta (chapter G). Retired: authenticated `/get-started` and `/{account}/get-started` → redirect to `/dashboard`. Which accounts get the Branch Profile item is decided by `auth/me.profile_destinations.branch_profile` (SRV-BE-08), not by host. **OD16 authenticated routes (PROPOSED; keys verified against the navigation YAML in FE-09's first task, `TO_VERIFY_IN_REPOSITORY`):** on `citrus.servana.ke`, Settings → Payments → **Payment gateways** `/settings/payments/gateways` (one new navigation entry; the change wizard is a step parameter of the same page, `?purpose=…&step=…`); on `servana.ke`, a **Payout preferences** tab inside the existing Payment settings (`/settings/payments?tab=payout-preferences`) and a **Citrus payables** tab inside the existing settlement views (C.21) — tabs, not new navigation entries.

### B.1 Host landing and entry matrix

One row per host. "Section source" is the role's copy file and the four generated images of A.3.1. The primary action on every landing is **Log in**; the secondary is **Get Started** (public). After sign-in nobody is sent to a Get Started page.

| Host | Section source | Primary action → target | Secondary action | Public Get Started content | After sign-in | Required setup redirect | Retired authenticated route | Mobile differences | Future E2E |
|---|---|---|---|---|---|---|---|---|---|
| `servana.ke` (Merchant Administrator) | `merchant_administrator` copy; images 1, 3, 6, 5 | Log in → `/login` | Get Started → `/get-started` | short introduction and the existing merchant registration form | `/dashboard` | authenticator not enrolled → `/setup/authenticator`; business setup incomplete → `/setup` | `merchant_admin.get-started` | hero image above text; one action per row | T-FE-210 |
| `citrus.servana.ke` (Super Administrator) | `super_administrator`; 1, 3, 6, 9 | Log in → `/login` | Get Started → `/get-started` | explains that access is granted internally; no form | `/dashboard` | authenticator → `/setup/authenticator` | `super_admin.get-started` | as above | T-FE-211 |
| `branch.` (Branch Manager) | `merchant_branch`; 1, 3, 6, 9 | Log in | Get Started | "your administrator creates your account" guidance and activation help | `/dashboard` | authenticator | `branch_manager.get-started` | as above | T-FE-212 |
| `hr.` (HR) | `merchant_human_resource`; 1, 3, 5, (8 retired → replacement) | Log in | Get Started | activation guidance | `/dashboard` with All branches selected | authenticator | `hr.get-started` | as above | T-FE-213 |
| `finance.` (Finance) | `merchant_finance`; 1, 3, 4, 5 | Log in | Get Started | activation guidance | `/dashboard`, All branches | authenticator | `finance.get-started` | as above | T-FE-214 |
| `office.` (Front Office) | `merchant_front_office`; 1, 2, 5, 6 | Log in | Get Started | activation guidance | `/dashboard` | authenticator | `front_office.get-started` | as above | T-FE-215 |
| `staff.` (Personnel) | `merchant_personnel`; 1, 2, (5 retired → replacement), 4 | Log in | Get Started | activation guidance | `/dashboard` | authenticator | `personnel.get-started` | as above | T-FE-216 |
| `audit.` (Audit) | `merchant_audit`; 1, 3, 6, (8 retired → replacement) | Log in | Get Started | activation guidance | `/dashboard`, All branches | authenticator | `audit.get-started` | as above | T-FE-217 |

**Navigation registry effect (one mapping, no second register).** The navigation map holds 160 pages today, eight of which are the authenticated `{account}.get-started` entries (A.2, confirmed earlier). Change 05 retires exactly those eight: the map goes to **152** pages. Each retired route keeps a redirect to `/dashboard` (or to the first incomplete setup step). No other page is added, removed or renamed by the 15 November pass: the Guide is a panel opened from an icon, not a page; setup steps are reached by guards and have no navigation entry. **OD16 adds exactly one page** — the Super Administrator's Payment gateways (C.23) — so the map goes from 152 to **153**; the merchant payout preferences and Citrus payables are tabs of existing pages (C.24, C.21). The exact route keys are taken from the YAML in the first task of FE-09, and the generated registry and its contract tests are regenerated from the amended YAML, never edited by hand.

---

## C. Screen-by-screen specifications

Each block: role/route · current → proposed · content · controls · backend contract · states · responsive/theme · accessibility · reuse · tests · phase.

### C.1 Public landing (all eight hosts) — FE-02, FE-01
- **Route:** `/`, public. **Current → proposed:** nine rendered regions → five sections.
- **Content hierarchy:** header (full logo → `/`, links to sections, "Log in", primary "Get started") · 1 Hero (`h1`, one sentence, two CTAs, image) · 2 Why Servana (merged problem/solution/benefits; three outcome points; image) · 3 What you can do (merged features/showcase/use cases; up to six items; one image) · 4 Trust and security (approved evidence only; no image required) · 5 Get started (three steps, plan-access line with link, primary CTA, link to full FAQ) · fixed public footer.
- **Section decision criteria:** named in reference 2 of the change file or needed to reach the CTA; unique information; approved source content exists for the role; fits one viewport of copy.
- **Controls:** anchor links, CTAs (router links), theme toggle in footer, mobile menu button.
- **Backend contract:** none at runtime (generated content and image manifest; SRV-BE-02).
- **States:** section without source content is omitted; image failure shows alt text in a reserved box.
- **Responsive:** two columns ≥1025 px; stacked ≤1024 px; feature grid 3×2 → 2×3 → 1 column with "Show all" after four items on mobile. **Theme:** both; images must have neutral backgrounds or a surface frame in dark.
- **Accessibility:** one `h1`; `h2` per section; informative images with alt from the manifest, decorative `alt=""`; hero image eager, others `loading="lazy"` with width/height.
- **Reuse:** `LandingHeader`, `LandingHero`, `LandingItemGrid`, `LandingPicture`, `LandingTrustEvidence`, `LandingPlanAccess`, `LandingFinalCta` (merged into section 5), `SvFixedFooter`.
- **Tests:** T-FE-020…023. **Phase:** P02.

### C.2 Access layout (Log in, Get Started, activation, authenticator setup) — FE-03
- **Current → proposed:** header bar with left 32 px logo → centred full-logo link to `/` (pointer cursor, hover opacity, focus ring), "← Back" control top-left of content (uses history when the previous entry is in-app, else `/`), two-panel card after `Login page.webp` (brand panel + form column ≤360 px wide) on desktop; form-only card ≤1024 px; public footer.
- **Controls:** logo link, Back, page form. **States:** n/a. **Accessibility:** tab order logo → Back → form; Back has visible text, not icon-only.
- **Reuse:** `AuthLayout` (modified), `SvLogo`, new `SvBackLink`, new `AccessCard`. **Tests:** T-FE-030…033. **Phase:** P01.

### C.3 Log in — email step — FE-04
- **Route:** `/login`. **Current → proposed:** email → "check your email" → email only, then code step.
- **Content:** title "Log in"; field "Work email" (`type=email`, `autocomplete=username`); primary "Continue"; help line "Having trouble logging in? Please contact your Human Resource (HR) administrator for assistance with your Servana account."; link "New here? Get started".
- **Backend:** `POST auth/login/start` (SRV-BE-03); always advances to the code step on 202.
- **States:** submitting (button busy, field read-only); 422 → inline "Enter a valid email address."; 429 → "Too many attempts. Try again in N minutes."; network → inline retry banner. Never shows whether the email exists.
- **Tests:** T-FE-040, 041. **Phase:** P04.

### C.4 Log in — code step — FE-04
- **Route:** `/login/code` (guard: pending challenge in session; otherwise redirect to `/login`).
- **Content:** entered email with "Change" link; instruction "Open Google Authenticator or 1Password and enter the six-digit code displayed for your Servana account."; `SvOtpInput` (six boxes, `inputmode=numeric`, `autocomplete=one-time-code`, paste fills all, auto-submit on sixth digit, Backspace moves back); primary "Log in"; link "Use a recovery code"; help line as C.3.
- **Backend:** `POST auth/login/verify`; success → `redirect` from response.
- **States:** verifying; 422 → "That code is not correct or has expired. Enter the newest code from your app." (input cleared, focus first box); 423 → "This account is temporarily locked. Contact your HR administrator." with no input; unenrolled or ineligible accounts see the same screen and always get the 422 message (plus, if eligible, an activation email) — the screen states "If your authenticator is not set up yet, check your email for a setup link."
- **Tests:** T-FE-042…046. **Phase:** P04.

### C.5 Authenticator setup — FE-05
- **Route:** `/setup/authenticator`, enrolment-only session (after activation link) or signed-in user without confirmed authenticator.
- **Content:** progress "Step n of 3". Step 1 *Get an authenticator app*: instructional text from change file L593; two cards — Google Authenticator, 1Password — each with name, one-line description, "App Store" and "Google Play" links (official marks only when supplied, DEC-03); caption "You only need one." Step 2 *Connect it*: QR rendered locally from the provisioning URI; disclosure "Can't scan? Enter this key instead" with key in groups of four and Copy. Step 3 *Confirm*: `SvOtpInput`; on success "Your authenticator is set up", recovery codes shown once (Download, Copy, checkbox "I have saved these codes"), then "Go to dashboard".
- **Backend:** existing `auth/mfa/enroll`, `auth/mfa/confirm` (SRV-BE-04).
- **States:** expired/used activation link → "This setup link has expired. Ask your HR administrator for a new one." + "Back to log in"; wrong confirm code → inline error, secret not regenerated; network failure → retry without new secret; leaving and returning resumes at step 2 while the session lives.
- **Responsive:** single column; on a phone the manual key is expanded by default (user cannot scan own screen).
- **Tests:** T-FE-050…055. **Phase:** P04.

#### C.5.1 Authenticator screens — every state and its wording

No screen says "password", "multi-factor" or "two-factor". Messages never reveal whether an email has an account.

| Screen · state | What the user sees | Controls | Next |
|---|---|---|---|
| Log in · email · idle | "Enter your work email" | email field (type email, autocomplete username); Continue | submitting |
| Log in · email · submitting | button shows progress; field locked | — | code step, always |
| Log in · code · idle | "Enter the 6-digit code from your authenticator app" · "If this email has a Servana account, the code will sign you in." | six-digit input (numeric keypad, `autocomplete="one-time-code"`, paste allowed); Sign in; "Use a recovery code"; Back | submitting |
| Log in · code · wrong or expired | "That code didn't work. Check the code in your app and try again." (same text for every failure cause) | input cleared and focused; error announced | idle |
| Log in · code · too many attempts | "Too many attempts. Try again in {minutes} minutes." | Back | — |
| Log in · account choice | "Choose the account to open" — list of the user's account contexts | one choice | dashboard of that context |
| Activation · link valid | "Set up your authenticator" introduction: what an authenticator app is, that a phone is needed | Continue | setup |
| Activation · link expired or used | "This link is no longer valid." · "Ask your HR or administrator to send a new one." (Merchant Administrator: "Request a new link") | request action where allowed | — |
| Setup · show secret | QR code and the manual key in groups of four with Copy; "Scan this with your app, or type the key" | Continue | confirm |
| Setup · confirm | "Enter the code your app shows now" | six-digit input; Confirm | recovery codes |
| Setup · confirm · wrong | "That code didn't match. Wait for the next code and try again." | retry | confirm |
| Setup · already completed elsewhere | "Setup was finished in another window. Please log in." | Log in | login |
| Setup · recovery codes | "Save these codes. Each works once if you lose your phone." Codes shown once | Copy, Download, Print; checkbox "I have saved these codes"; Finish (disabled until ticked) | dashboard or setup |
| Recovery · enter code | "Enter one of your recovery codes" | field; Continue | forced new setup |
| HR reset · dialog | "Reset {name}'s authenticator? They will be signed out everywhere and must set it up again." | reason (required); own 6-digit code; Reset | success toast; row shows "Reset pending" |
| HR reset · not allowed | action absent for self, for other merchants and for roles HR may not reset | — | — |
| Super Administrator · authority unavailable | "Sign-in is temporarily unavailable. Try again later." (no detail) | — | — |
| Any · offline | "You're offline. Check your connection and try again." | Retry | — |

Keyboard and assistive behaviour: the code input is one labelled field (not six unlabeled boxes to a screen reader); errors are tied to the field and announced; focus moves to the first field of each step and returns to the trigger when a dialog closes; the secret is never placed in the page title, URL or analytics. Mobile: single column; QR sized to fit 360 px with the manual key directly below; the "open authenticator app" hint is text only until licensed marks exist. Tests: T-FE-040…046, T-FE-050…055, T-FE-218 (state table snapshot per row).

### C.6 Get Started (public) — FE-03, FE-09
- **Route:** `/get-started`, public only. Merchant host: short intro + existing `RegisterMerchant` form. Staff hosts: "Your account is created by your business's HR or administrator", three steps (receive email → set up authenticator → log in), buttons "I have a setup email" (explains to open the link) and "Log in". Super Administrator host: "Access is approved internally by Citrus Labs" + "Log in".
- **Signed-in visit:** redirect to `/dashboard` (or outstanding setup step). **Tests:** T-FE-090…093. **Phase:** P03.

### C.7 Merchant first-time setup — FE-09
- **Route:** `/setup` (existing `FirstTimeSetup.vue`). Change: reached only through the setup guard using `auth/me.setup`; no "Get Started" label anywhere; completion → `/dashboard`. Guide welcome (C.16) appears after first dashboard load, not during setup. **Tests:** T-FE-094. **Phase:** P03.

### C.8 Authenticated shell: header, footer, navigation — FE-08, FE-09, FE-10
- **Footer:** `AppShell` passes `legalRole=null`; no legal/FAQ links; row collapses. Public and access layouts unchanged.
- **Header right:** notifications (bell, unread dot) → existing notifications surface; preferences (cog) → account preferences page; profile (avatar) → menu or direct link per `profile_destinations`. Menu: button `aria-haspopup="menu"`, items "Branch profile" (building icon) and "My profile" (user icon); arrow keys, Enter, Escape, outside click; right-aligned, flips to stay in viewport; bottom sheet ≤767 px.
- **Navigation:** Get Started entries removed from the registry (YAML `removed_by_authority`); "Guide" entry added for all accounts in P09.
- **States:** notifications fetch error → dot hidden, panel shows retry. **Tests:** T-FE-080…082, T-FE-100…104. **Phase:** P01 (footer), P03.

### C.9 Dashboards (all eight) — FE-10, FE-11, FE-14
- Remove in-content shortcuts to Notifications, Account Preferences, Branch Profile; grid reflows. HR, Finance, Audit dashboards gain the branch selector (C.10) and per-branch breakdown cards. Mobile variant per chapter G. **Tests:** T-FE-100, T-FE-110. **Phase:** P03, P05, P08.

### C.10 Branch selector (HR, Finance, Audit) — FE-11
- **Placement:** top of content, left of page actions; persistent across the account's pages.
- **Control:** listbox button showing "All branches" or branch name; options: All branches, then active branches A–Z, then inactive branches under a divider with status tag. Search field when more than eight branches.
- **Behaviour:** selection stored in the account store and sent as the branch context on every request (SRV-BE-09); lists add a "Branch" column when All is selected; create forms show a required "Branch" field when All is selected, prefilled when a branch is selected.
- **States:** loading skeleton; "No active branches"; fetch error keeps previous selection with banner; selected branch later suspended → falls back to All with notice.
- **Tests:** T-FE-110…114. **Phase:** P05.

#### C.10.1 All-branches behaviour by role

| Role | Branch control in the header | Default | Lists and dashboards | Create or decide actions | Empty and error states |
|---|---|---|---|---|---|
| HR | selector: All branches + each branch of the merchant | All branches | branch column shown when All is selected; totals per currency | the form requires a specific branch; when All is selected the form asks for the branch first | "No staff in this branch yet"; a branch deactivated meanwhile shows "This branch is no longer active" and blocks writes |
| Finance | same | All branches | pending validations and cash-ups grouped by branch; filters keep their place | validate, reject, refund act on a record that already has its branch; no branch is ever inferred from the selector | "Nothing waiting in {branch}" |
| Audit | same | All branches | read-only tables with branch column | only flagged-event metadata | "No events match" |
| Merchant Administrator | existing all-branch views | unchanged | unchanged | unchanged | unchanged |
| Branch Manager, Front Office | no selector unless assigned to more than one branch (existing behaviour) | assigned branch | unchanged | unchanged | unchanged |
| Personnel, Super Administrator | none | — | — | — | — |

The selector changes what is listed, never what a request is allowed to do; the server decides (Backend plan D.5). The chosen filter is remembered per user. Switching branch keeps the current page and resets pagination. On mobile the selector is a full-width sheet opened from the header chip. Tests: T-FE-110…115, T-FE-219.

### C.11 HR staff detail — authenticator reset and roles — FE-06, FE-11
- **Action "Reset authenticator":** confirmation dialog — title, consequence text ("Signs this person out everywhere and emails them a new setup link."), required "Reason" textarea, HR's own six-digit code (step-up), buttons Cancel / Reset. Success toast; activity entry. Hidden for the HR user's own record.
- **Roles panel:** primary role plus "Additional roles" checklist; incompatible roles disabled with explanatory hint; server 422 `incompatible_roles` shown inline.
- **Tests:** T-FE-060…062, T-FE-115. **Phase:** P04, P05.

### C.12 Invoice detail and document — FE-12, FE-17
- **Route:** existing invoice detail per account. **Proposed layout** after `invoice_platform.svg`: action bar (Back, title, invoice number, status pill, "Download PDF", "Print"; "Request online payment" when branch is ready and balance > 0) → document sheet: banner (logo, "INVOICE", illustration asset) · reference row (invoice no., created, due, status) · parties (merchant: name, branch, address, phone, email; customer: name, phone, email — each line only if present) · service date and reference · line table (Service, Description, Qty, Unit price, Line total) · payment information (status, method, amount received, reference, outstanding) · totals (Subtotal, Discount, Tax if modelled, Service charge if applied, Invoice total, Amount paid, Outstanding balance) · thank-you and footer strip.
- **Backend:** invoice view-model (SRV-BE-12); PDF link endpoints; online payment endpoints (SRV-BE-18).
- **States:** loading skeleton; not found/denied (existing pages); PDF preparing (button busy → download; failure "Could not prepare the PDF. Try again.").
- **Responsive:** sheet max width 880 px; ≤767 px single column, table becomes stacked rows, action bar collapses into a "More" menu keeping the primary action visible. **Theme:** sheet stays light in dark mode with a dark surround.
- **Tests:** T-FE-120…125. **Phase:** P06 (+P10c for payment action).

### C.13 Receipt detail and document — FE-12
- Layout after `receipt_platform.svg` (inspected 15 Nov 2026; fields in J.1): confirmation band with amount, receipt number, related invoice, payment date/time with zone label, merchant, customer, payment details (method as text; provider mark only if licensed), services summary, payment breakdown (covered by this receipt, invoice total, cumulative paid, remaining). Actions: Download PDF, Print. **Tests:** T-FE-126, 127. **Phase:** P06.

### C.14 Regional settings — FE-13
- **Routes:** Merchant Administrator → Settings → "Region and currency"; per-branch override inside branch settings.
- **Fields:** Country (searchable select), Time zone (searchable IANA list filtered by country first), Currency (select from registry), Date format (three radio options with live example), Time format (12/24 with example), Number format (locale select with example amount). Branch form: "Use business settings" toggle per field.
- **Controls:** Save (disabled until change), Reset. Preview panel shows a sample invoice total and timestamp.
- **States:** 409 `currency_change_blocked` → panel "You have N unpaid invoices and M open cash-ups in KES. Close them before changing currency." with links; read-only for other roles; saved toast.
- **Tests:** T-FE-130…134. **Phase:** P07.

### C.15 Desktop-only notice and mobile shell — FE-14
- Specified in chapter G. **Tests:** T-FE-140…145. **Phase:** P08.

### C.16 Servana Guide — FE-15
- Specified in chapter I. **Phase:** P09.

### C.17 Branch payment settings (Merchant Administrator) — FE-16
- **Entry:** branch create form gains required radio "Accept online customer payments": On / Off with one-line explanations and the price impact line (from the impact endpoint). Existing branches: Settings → Payments.
- **Page content per branch:** status chip (Off, Setup required, Pending provider verification, Ready to accept payments, Unavailable); connected provider name and masked account; settlement destination (masked); settlement timing — text "Provider-managed (not editable)" or a select limited to `editable_frequencies` with "Requested / Confirmed" state (OD16: the options are exactly the cadences the provider offers for this merchant's account under the gateway Servana's Super Administrator chose; the page shows **Requested** and **Confirmed by provider** side by side; "instant payouts" never appears unless the provider offers it; after a gateway change a previous request the new provider does not offer reads "Not offered by {provider}"); the gateway itself is shown read-only as "Chosen by Servana" with no control; "Apply to all branches" action opening a review list with per-branch outcome.
- **Controls:** toggle with confirmation dialog showing cost impact and requiring the administrator's current code; "View transactions".
- **States:** Wallet unavailable → banner, toggle disabled; partial bulk result table.
- **Tests:** T-FE-160…165. **Phase:** P10a, P10e, P10f.

### C.18 Online payment on an invoice (Front Office, Branch Manager) — FE-17
- **Trigger:** "Request online payment" on invoice. Dialog: amount due, service-charge line and total, method choice from the methods Servana's gateway policy allows for this merchant (for example "M-Pesa", "Card" — never a provider name or provider choice), customer phone when the method needs it, one line "Paid to {merchant name}"; "Send payment request".
- **After submit:** inline status panel on the invoice: "Waiting for customer" → "Checking payment…" → "Payment confirmed" (receipt link) | "Payment failed — you can try again" | "We could not confirm this payment yet. Do not ask the customer to pay again until this updates." Status comes only from the server; a browser return never shows success by itself.
- **States:** 409 in-progress → shows existing request; 503 → "This payment method is temporarily unavailable. Please try again later or choose another available payment option." OD16: gateway unavailable (`GATEWAY_UNAVAILABLE`) → "Online payment is temporarily unavailable. You can record a payment the usual way."; no eligible gateway (`NO_ELIGIBLE_ROUTE`) → "Online payment isn't set up for this payment type."; settings changed (`policy_stale`) → "Payment settings changed. Please send the request again." — none of them shows success or creates a receipt.
- **Tests:** T-FE-170…175. **Phase:** P10c.

#### C.18.1 Online payment screens — states by role

Every payment surface uses the same seven states. "Awaiting external confirmation" is the state after the request left Servana and before Wallet reports a verified result.

| State | Front Office, Branch Manager (invoice payment panel) | Finance (payment and refund views) | Merchant Administrator (branch payment settings, settlement) | Audit |
|---|---|---|---|---|
| `loading` | skeleton of the panel | skeleton rows | skeleton cards | skeleton rows |
| `empty` | "No online payment has been requested for this invoice." + Request payment | "No online payments in this period." | "Online payments are off for this branch." + Turn on | "No records match." |
| `ready` | amount (default = balance due, editable down), method, phone where needed; Request payment | list with status, channel (online or recorded), amount, currency | mode switch with price impact, eligibility, settlement schedule label | read-only list |
| `submitting` | button locked; "Sending request…" | — | "Saving…" | — |
| `awaiting_external_confirmation` | "Waiting for the customer to pay" with elapsed time; then "Checking with the payment provider…" — no success tick, no receipt | status chip "Checking" | "Verification in progress" | chip "Checking" |
| `failed/unknown` | failed: "The payment did not go through." + Try again. Unknown: "We can't confirm this payment yet. Don't ask the customer to pay again." — retry disabled | failed and unknown shown as different chips with different icons | "Could not save. Nothing changed." | as Finance |
| `unsupported_capability` | panel replaced by "Online payment isn't available for this branch" with the reason in plain words (not set up, being verified, not available in {currency}, temporarily paused) | refund action hidden with "Refunds for online payments aren't available yet" | setup checklist showing what is missing | — |

Rules: success is shown only from a verified status; the receipt link appears only then. A double click sends one request. Leaving and returning to the page shows the current state from the server. Amounts show the ISO code. If a Citrus service charge is disclosed to the customer (owner decision DEC-19), it is a separate labelled line and never merged into the service total. Offline (recorded) and online payments on one invoice are listed together and labelled by channel. Personnel see no payment controls. Tests: T-FE-170…175, T-FE-180…184, T-FE-220. OD16: no payment surface offers a provider choice; the method list comes from the server (Backend F.17) and a method outside it cannot be submitted (T-FE-242).

### C.19 Refund dialog and status (Finance, Merchant Administrator) — FE-18
- Dialog on a confirmed online payment: read-only payment summary; choice Full / Partial (partial only if supported); amount (≤ refundable, shown); required reason; review step; confirm with code. Status chips: Requested, Processing, Completed, Failed, Needs attention. Copy on submit: "Refund submitted. We will update this when the payment provider confirms it." **Tests:** T-FE-180…184. **Phase:** P10d.

### C.20 Super Administrator: service charges and payment-mode pricing — FE-19
- List of rules (scope, mode, value, effective from/to, status); create form (mode radio; value in currency or percent with two decimals converted to basis points; effective date ≥ today; scope); activation needs code; overlapping rule error inline. Pricing table per plan: price with payments on / off, effective date. **Tests:** T-FE-190…192. **Phase:** P10b, P10f.

### C.21 Merchant payment, settlement and charge views — FE-20
- Three lists with shared filters (branch, date range, status, currency): Online payments; Settlements ("Payment confirmed", "Settlement pending", "Settled", "Requires attention"); Service charges (per branch, billed/unbilled, linked Citrus invoice). Totals row per currency only. Export via existing export flow. **Tests:** T-FE-200…202. **Phase:** P10g.
- **OD16:** Settlements has two tabs with distinct labels and totals — **Provider settlements** (sales settled to the merchant by the payment provider; the four labels above) and **Citrus payables** (money Citrus owes the merchant under a programme; statuses of C.24). The second tab is visible to Merchant Administrator, Finance and Audit only when a programme is enabled for the merchant; otherwise the Merchant Administrator sees the C.24 message and Finance and Audit see no tab. The two are never summed, exported together or shown with Citrus charges. **Tests:** T-FE-247, T-FE-248.

### C.22 Canonical payment surface map (OD16)

One map for every payment surface; each row is one canonical screen (existing screens extended, no duplicate destination).

| Surface | Actor | Route and home | Required functions | Backend truth | Critical states |
|---|---|---|---|---|---|
| Platform gateway settings | Servana Super Administrator | `citrus.servana.ke` Settings → Payments → Payment gateways (C.23) | two independent preferences (subscription; customer to merchant); eligible choices; primary and fallback; review; confirm with code; version history; pause and resume | Servana policy (Backend F.17) + Wallet catalogue and acknowledgement | not configured · unavailable · awaiting acknowledgement · scheduled · active · rejected · conflict · route suspended |
| Merchant payment settings | Merchant Administrator | `servana.ke` Settings → Payments (C.17) | payment mode per branch; settlement-frequency request; legal merchant destination status; subscription payment status | Servana billing + Wallet merchant eligibility and settlement profile | provider supports the cadence · fixed cadence · on hold · wrong merchant |
| Merchant payout preferences | Merchant Administrator | Settings → Payments → Payout preferences tab (C.24) | allowed cadence for a **real Citrus payable** only; verified recipient; next due dates; schedule history | Servana payable rules (Backend F.18) + Wallet distribution status | no programme · saved · pending funds · paid · unknown · cancelled |
| Invoice and checkout | Front Office, Branch Manager, customer | invoice detail (C.18) | supported methods; "Paid to {merchant}"; initiate; verify; record; receipt | Wallet signed confirmed status | waiting for phone · pending · unknown · failed · confirmed — never a false success |
| Refunds | Finance, Merchant Administrator | refund dialog (C.19) | who refunds; request; reason; track | Wallet provider evidence + Servana ledger | unverified · in review · processing · paid · failed · unknown |
| Settlements | Finance, Merchant Administrator; Audit read-only | settlement views (C.21) | provider settlements and Citrus payables in distinct tabs and labels | verified provider and Wallet events | expected · reported · reconciled · missing evidence |
| Guide | every affected role | Guide panel (C.16, I.1) | updated lessons on the real screens; per-user progress | existing Guide service | anchor unavailable · skipped · resumes |

### C.23 Super Administrator: Payment gateways — FE-21 (OD16)

- **Route and access:** `citrus.servana.ke` `/settings/payments/gateways` (PROPOSED); `platform.payment_gateway_preferences.view` to open, `…manage` to change (Backend D.6); a Super Administrator without them sees the existing Access Denied page. Merchant hosts have no route to it.
- **Layout:** two cards. **"Servana subscription payments"** — "Paid to: Citrus Labs Limited". **"Customer payments to merchants"** — "Paid to: each merchant's own account. The provider settles directly to the merchant where supported." Each card: current primary (provider name with a type badge "Aggregator" or "Direct" — Pay Hero Kenya and Safaricom Daraja are never merged even though both collect M-Pesa), fallback ("No fallback" when none), payment methods, currency and country, status chip, health ("Working", "Using fallback", "Suspended by Wallet — {reason}"), date verified (Wallet evidence date), account context (masked provider account reference), last activation (version, who, when). Actions: "Change gateway", "Pause new payments" / "Resume", "View history".
- **Empty state:** "No verified payment gateway is available for this payment type. Wallet configuration or provider onboarding is required." No suggestion to integrate a provider directly.
- **Change gateway wizard (one purpose at a time):**
  1. *Payment type* — the purpose (preselected) and scope "All merchants" (merchant or branch exceptions appear only after Backend DEC-31).
  2. *Available gateways* — every Wallet entry for the currency and country: provider, type, methods, where the money goes, evidence date, limits. Entries that cannot be chosen are disabled with the reason in words: Not verified · Unavailable now · Not set up for Servana · Paused by Wallet · Pays the wrong recipient · Not for this payment type. For customer payments, "{n} of {m} merchants are set up on this gateway (as of {time})".
  3. *Choose* — primary (radio group), fallback (optional select of the other eligible entries; default "No fallback"), methods (checkboxes limited to what both offer), effective date and time ("Now" by default; never in the past; shown in your time zone), note (required, 10–500 characters).
  4. *Review* — before → after for each field; a sentence "Money for {purpose} will be collected by {provider} and paid to {beneficiary}"; for customer payments, the branches that would stop offering online payment until their merchant is set up; warnings in words.
  5. *Confirm* — authenticator code (`SvOtpInput`); "Save new version". The server re-checks your approval; if it has expired: "Your administrator approval has expired. Ask for it to be renewed, then try again."
  6. *Status* — "Saved — waiting for Wallet to confirm" → "Active from {time}" or "Scheduled for {time}"; or "Rejected by Wallet: {reasons}. Your previous setting is still in use."; or "Could not save. Nothing changed." The save button locks after the first press and the request carries one idempotency key per wizard, so a second press never makes a second version.
- **Conflicts (shown at the step where they occur, with what to do):** no merchant set up on the chosen gateway; pays the wrong recipient; bank only while customers need M-Pesa; currency not supported; verification expired; fallback same as primary; gateway paused by Wallet; someone else changed this setting (`409` — "Review the latest version and start again"); scope mismatch; approval expired; your role cannot change gateways. None of them is presented as a success.
- **History:** table — version, payment type, scope, primary, fallback, methods, effective from, changed by, note, evidence date, outcome (active, scheduled, rejected with reason, superseded, withdrawn). Read-only; filter by payment type.
- **Pause and resume:** "Pause new payments for {purpose}" asks for a reason (and code); payments already started continue and receipts, refunds and settlements stay visible. "Resume" saves a new version with your code.
- **Dashboard:** one widget "Payment gateways" (two lines: payment type, provider, status) linking here, and one alert when a version is rejected, a route is suspended or Wallet asks for attention. No other shortcut.
- **States:** loading (skeleton cards), empty (above), Wallet unavailable ("Gateway choices can't be loaded right now. Nothing has changed."), denied, disabled entries, awaiting acknowledgement, scheduled, active, rejected, conflict, suspended.
- **Keyboard and screen readers:** the wizard is a list of steps with `aria-current="step"`; focus moves to each step heading; radio groups and checkboxes have legends; an error summary at the top links to each field; status changes are announced in a polite live region; the code field uses the numeric keypad.
- **Light and dark:** Servana brand tokens; status always has text and an icon.
- **Mobile:** cards, status and history are readable (`SIMPLIFIED`); the change wizard is `DESKTOP_PREFERRED` and shows the "Available on Desktop" notice with an explain-only summary — the server never uses screen width to authorise.
- **Tests:** T-FE-230…T-FE-241, T-FE-250, T-FE-251. **Phase:** P10h.

### C.24 Merchant Administrator: Payout preferences and Citrus payables — FE-22 (OD16; shown only when a programme exists)

- **Route and access:** Settings → Payments → "Payout preferences" tab (`/settings/payments?tab=payout-preferences`, PROPOSED); `merchant.payout_preferences.manage` to change; Finance and Audit read the Citrus payables tab of C.21 (`merchant.payables.view`); Branch Manager, Front Office and Personnel have no access.
- **No programme (today):** the tab shows **"No payout program is enabled for your account"** and one line: "Citrus pays merchants only under a published programme. Payments from your customers are settled to you by the payment provider — see Settlements." No form, no disabled controls.
- **With a programme:** programme name and a link to its terms; cadence (radio group of the programme's allowed cadences only — for example Weekly, Monthly); cut-off day and time in the merchant's time zone; preview of the next three due dates; a line on provider timing ("After the due date Citrus's payout provider sends the money; arrival time depends on the provider"); the destination card (masked account, owner name, "Verified" or "Pending verification") with "Change destination" (a new version entered with your code, verified by Wallet before use — never edited in place; another person's or company's account is refused); "Save" with your code.
- **Upcoming and past payables:** estimates of amounts accrued but not yet frozen (labelled "Estimate"); occurrences with the statuses Scheduled · Waiting for funds · Waiting for the payout provider · Being paid · Paid · Not paid · Outcome not confirmed — it will not be sent again · Paid and reconciled · On hold · Cancelled; the payment reference appears only after "Paid".
- **Rules:** a change applies to future occurrences only (no backdating); a submitted transfer cannot be cancelled here; no "available balance" is ever shown; nothing on this tab can change Citrus's funding source or payout provider.
- **States:** loading, no programme, saving, saved, conflict (`409` — "This preference was changed on another device"), stale code, destination pending, held items, unknown.
- **Keyboard, theme, mobile:** as C.23; on a phone the tab is `SIMPLIFIED` (read, choose cadence; destination change stepped).
- **Tests:** T-FE-244…T-FE-248. **Phase:** P10i.

---

## D. Journeys

1. **First-time staff activation:** HR creates user → activation email → `/activate/:token` → `/setup/authenticator` steps 1–3 → recovery codes saved → `/dashboard` → Guide welcome (once).
2. **Returning login:** `/` or host root → Log in → email → code → dashboard. Two screens, no email.
3. **Existing user during migration:** email → code step → message to check email → activation link → setup → dashboard.
4. **Merchant registration:** landing → Get started → registration → activation → authenticator setup → `/setup` wizard (resumable) → dashboard.
5. **Incomplete setup:** login → guard reads `auth/me.setup` → `/setup` at saved step or `/setup/authenticator` → dashboard.
6. **Lost phone:** code step → "Use a recovery code" → replace authenticator; or contact HR → HR reset (C.11) → activation email → setup.
7. **Super Administrator:** login → email on approved domain and approved by authority → code → dashboard; otherwise same neutral failure message; authority outage → "Sign-in is temporarily unavailable. Try again shortly."
8. **Finance daily work across branches:** dashboard (All branches) → pending validations by branch → select branch → validate → back to All.
9. **Online payment:** Front Office opens invoice → request payment → customer pays on phone/checkout → status confirmed → receipt → later settlement status visible to Merchant Administrator.
10. **Refund:** Finance opens payment → Refund → reason → confirm → Processing → Completed.
11. **Access denied:** direct URL without permission → existing Access Denied page with "Back to dashboard"; desktop-only route on a phone → desktop notice (not an error).
12. **Guide:** Guide icon → topic → navigate → highlighted steps → user completes real task → "Well done" → next lesson or finish; exit and resume later.
13. **Super Administrator — subscription gateway (OD16):** log in as an approved Super Administrator → Settings → Payments → Payment gateways → "Servana subscription payments" → Change gateway → choose an eligible provider → review shows "paid to Citrus Labs Limited" → code → "Saved — waiting for Wallet to confirm" → "Active from {time}".
14. **Super Administrator — customer payments gateway:** the same page, the other card → merchant compatibility shown → review lists branches affected → code → active. Merchant Administrator and Front Office then see the permitted methods when requesting a payment, and no gateway control anywhere.
15. **Rejected change:** Wallet rejects the new version → "Rejected by Wallet: {reasons}. Your previous setting is still in use." → history shows both versions.
16. **Merchant payout period (only with a programme):** Merchant Account → Payment settings → Payout preferences → choose an allowed cadence → review next due dates and provider timing → check the verified destination → save with code → upcoming payables → statuses → reference after "Paid". Without a programme: "No payout program is enabled for your account".

---

## E. Design system

**Tokens (from Servana Brand Identity L407–466):** primary `#F97316`, amber `#FBBF24`, green `#3F7D20`, brown `#4A2208`, teal `#007C78`, cream `#FFF3C4`, red-orange `#D93414`, warm white `#FFF8E7`, charcoal `#1F2933`, light grey `#F3F4F6`; success `#2E7D32`, warning `#F59E0B`, error `#DC2626`, info `#0284C7`; text `#374151`, muted `#6B7280`, border `#E5E7EB`, app background `#F9FAFB`. Code token names in `styles/generated/` are `VERIFY_DURING_IMPLEMENTATION`; no new raw hex in components.

**Typography and icons:** Inter (interface), Manrope (titles), Heroicons; no emoji.

**Logo (FE-01):** `SvLogo` gains a variant map `{light, dark}` and sizes 56/64/72 px for public and access pages. Source: `public/assets/brand/Logo_icon_and_brand_name.svg` (square, stacked). Dark variant and a horizontal lock-up are unresolved (DEC-13); until supplied the dark theme shows the light logo on a light rounded plate only if the owner approves, otherwise the task's dark part stays open. Never pair the full logo with text "Servana".

**Semantic states:** status pills use colour + icon + text. Payment states: Pending (info), Checking (info, spinner), Confirmed (success), Failed (error), Needs attention (warning). Settlement: Pending (neutral), Settled (success), Requires attention (warning).

**Third-party marks:** Google Authenticator, 1Password, store badges, M-PESA — official unmodified assets only, otherwise text (DEC-03).

**Unresolved:** dark logo; document fonts intended by the designs; dark-theme document treatment (sheet stays light).

---

## F. Component plan

| Component | Status | Used by |
|---|---|---|
| `SvLogo` (variants, sizes) | modify | all |
| `SvFixedFooter` | reuse (props) | all |
| `AuthLayout` → access layout | modify | C.2–C.6 |
| `SvBackLink`, `AccessCard`, `SvOtpInput` | new, shared | access pages, step-up dialogs |
| `SvMenu` (menu button + list) | new if no primitive exists (`VERIFY_DURING_IMPLEMENTATION`) | profile menu, action overflow |
| `BranchSelector` + `useBranchContext` store | new | HR, Finance, Audit |
| `InvoiceDocument`, `ReceiptDocument`, `DocumentSheet` | new | C.12, C.13 |
| `useFormatters` (money, date, time, number from `auth/me.regional`) | new; replaces literals in 21 + 43 files | all |
| `DesktopOnlyBoundary`, `MobileDashboard` recipe | new | chapter G |
| `guide/` engine (`useGuide`, `GuidePanel`, `GuideOverlay`, lesson manifests) | new | chapter I |
| `PaymentStatusPanel`, `RefundDialog`, `SettlementStatusChip` | new | C.17–C.21 |
| Skeletons, toasts, dialogs, `PermissionGate`, tables | reuse | all |

State: Pinia stores `auth` (extended with `setup`, `profileDestinations`, `regional`, `roles`), `branchContext`, `guide`, `onlinePayments` (polling by request ID with backoff 2→5→10 s, stops on terminal status).

---

## G. Responsive and mobile

**Breakpoints:** ≤767 mobile, 768–1024 tablet, ≥1025 desktop, by CSS media queries only (Technical Details §11; `CLAUDE.md` §6.1). No user-agent checks; nothing here is a security control.

**Device availability registry (FE-14):** `navigation/deviceAvailability.ts` maps every authenticated route name to `full | simplified | desktop_only`; a Vitest contract fails if a route is unclassified. Mobile navigation lists `full` and `simplified` entries only. `desktop_only` routes render inside `DesktopOnlyBoundary`: the notice is visible ≤767 px and the page content is hidden at that width by CSS; ≥768 px the reverse. (Avoiding the hidden page's data fetch on phones would need a width observer in script — not used unless the owner amends the CSS-only rule, DEC-17.)

**Notice content:** heading "Available on Desktop"; body from change file L1513–1515; buttons "Back to dashboard", "Go back".

**Draft classification (needs owner approval per account page list):**

| Account | Full on mobile | Simplified | Desktop-only candidates |
|---|---|---|---|
| Super Administrator | dashboard summary, notifications, merchant status lookup, own account | merchant list, payment exceptions, report summaries, payment gateway status and history (OD16) | plan/billing/charge configuration, platform settings, payment gateway change wizard (OD16), audit exploration |
| Merchant Administrator | dashboard, notifications, subscription status and payment, branch list, payments on/off view | revenue and staff summaries, settlements list | branch configuration, setup wizard, detailed reports |
| Branch Manager | dashboard, queue, open/close day | catalogue edits, report summary | calendar setup, bulk catalogue changes |
| HR | dashboard, staff lookup, availability, authenticator reset | add staff (stepped) | compensation and commission configuration |
| Finance | dashboard, pending validations, validate/reject, refunds | receipts/invoices lookup, cash-up review | reports, exports, period locks, payout runs |
| Front Office | entire daily flow incl. online payment request | — | none |
| Personnel | all own-scope pages | earnings statements | none |
| Audit | dashboard, flagged events | record lookup | log search, reports |

**Mobile dashboard recipe:** greeting; ≤3 metric tiles; "Do next" ≤4 actions; latest 5 notifications; "More" disclosure. Tables → record cards; long forms → steps. Touch targets ≥44 px. Desktop layouts must show zero visual-regression diffs at 1280 px.

### G.1 Feature availability by role and screen width

`FULL` = same capability as desktop in a mobile layout. `SIMPLIFIED` = the task is possible with a reduced, stepped or card layout. `DESKTOP_PREFERRED` = the page shows the "Available on Desktop" notice on a narrow screen with a way back; the server still authorises by permission only (Backend SRV-BE-16). `—` = the role has no such feature. This table replaces the draft classification above as the working proposal; the owner approves it per row (DEC-17).

| Feature | Super Admin | Merchant Admin | Branch Manager | HR | Finance | Front Office | Personnel | Audit |
|---|---|---|---|---|---|---|---|---|
| Dashboard | FULL | FULL | FULL | FULL | FULL | FULL | FULL | FULL |
| Queue | — | — | FULL (monitor) | — | — | FULL | FULL (own) | — |
| Appointments | — | — | SIMPLIFIED | — | — | FULL | FULL (own) | — |
| Client creation | — | — | — | — | — | FULL | — | — |
| Invoice and payment confirmation | — | SIMPLIFIED (view) | SIMPLIFIED (view, request online payment) | — | FULL (validate, reject) | FULL (create, record, request online payment) | — | SIMPLIFIED (view) |
| HR tasks | — | SIMPLIFIED (staff overview) | — | FULL (lookup, availability, authenticator reset); SIMPLIFIED (add staff, stepped); DESKTOP_PREFERRED (compensation and commission setup) | — | — | — | — |
| Finance validation | — | — | — | — | FULL | — | — | — |
| Refund controls | — | SIMPLIFIED | — | — | FULL | — | — | SIMPLIFIED (view) |
| Payment gateways (OD16) | SIMPLIFIED (status, history, pause); DESKTOP_PREFERRED (change wizard) | — (methods only, no gateway control) | — | — | — | — | — | — |
| Payout preferences and Citrus payables (OD16; only with a programme) | — | SIMPLIFIED (read, choose cadence; destination change stepped) | — | — | SIMPLIFIED (read) | — | — | SIMPLIFIED (read) |
| Audit review | — | — | — | — | — | — | — | FULL (flagged events); SIMPLIFIED (record lookup); DESKTOP_PREFERRED (log search) |
| Reporting | SIMPLIFIED (summaries); DESKTOP_PREFERRED (detail) | SIMPLIFIED; DESKTOP_PREFERRED (detail, exports) | SIMPLIFIED | SIMPLIFIED | SIMPLIFIED; DESKTOP_PREFERRED (exports, period locks, payout runs) | — | SIMPLIFIED (earnings statements) | SIMPLIFIED; DESKTOP_PREFERRED (reports) |
| Guide | FULL | FULL | FULL | FULL | FULL | FULL | FULL | FULL |
| Onboarding and setup | FULL (authenticator) | FULL (authenticator); DESKTOP_PREFERRED (business setup wizard) with resume on desktop | FULL | FULL | FULL | FULL | FULL | FULL |
| Account recovery | FULL | FULL | FULL | FULL | FULL | FULL | FULL | FULL |
| Configuration (plans, charges, platform settings; branch setup; calendar; catalogue bulk edits) | DESKTOP_PREFERRED | DESKTOP_PREFERRED (branch configuration); FULL (branch payment on/off view) | DESKTOP_PREFERRED (calendar setup, bulk catalogue); SIMPLIFIED (single catalogue edit) | DESKTOP_PREFERRED | DESKTOP_PREFERRED | — | — | — |

Checks that apply to every `FULL` and `SIMPLIFIED` cell at 360, 768 and 1280 px in both themes: no horizontal scrolling of the page; money never truncated; primary action reachable without hover; touch targets at least 44 px; dialogs fit the viewport and return focus. Tests: T-FE-140…145, T-FE-221 (registry matches this table).

---

## H. Frontend ↔ backend integration

| FE | Backend work | Contract (Backend plan chapter H) | Notes |
|---|---|---|---|
| FE-02 | SRV-BE-02 | generated content, image manifest | build-time |
| FE-04 | SRV-BE-03 | `auth/login/start`, `auth/login/verify` | uniform outcomes; never infer account existence |
| FE-05 | SRV-BE-04 | `auth/mfa/enroll`, `confirm` | secret held in memory only; never persisted client-side |
| FE-06 | SRV-BE-05 | `hr/staff/{user}/authenticator-reset` | step-up code in same request |
| FE-07 | SRV-BE-06 | login endpoints | same UI; distinct outage copy |
| FE-08–10 | SRV-BE-01, 07, 08 | `auth/me` (`setup`, `profile_destinations`) | footer and menus driven by session state |
| FE-11 | SRV-BE-09–11 | branch context header; `group_by=branch` | "Branch" required on writes in All mode |
| FE-12 | SRV-BE-12 | document view-model; PDF link endpoints | PDF via signed URL; no blob caching |
| FE-13 | SRV-BE-13, 14 | regional settings endpoints; `auth/me.regional` | amounts arrive as minor units + currency |
| FE-15 | SRV-BE-15 | `guide/lessons`, `guide/progress/{key}` | offline progress queued and synced |
| FE-16 | SRV-BE-17, 22, 23 | payment mode, impact token, payment settings, settlement profile | settlement fields read-only unless listed editable; requested and provider-confirmed cadence shown side by side (OD16) |
| FE-17 | SRV-BE-18, 19, 25 | `invoices/{id}/online-payments`, `online-payments/{id}` | poll; server status is the only truth; method list from the gateway policy; the request has no provider field (OD16) |
| FE-18 | SRV-BE-21 | `online-payments/{id}/refunds` | "submitted" ≠ "completed" |
| FE-19 | SRV-BE-20, 22 | platform rule and pricing endpoints | step-up |
| FE-20 | SRV-BE-24, 26 | list endpoints; `merchant/payables*` | per-currency totals; provider settlements and Citrus payables in separate tabs (OD16) |
| FE-21 | SRV-BE-25 | `platform/payment-gateways*` (Backend H.1) | step-up and approval re-check on save; no provider secret or account number ever reaches the browser; "active" only after Wallet acknowledgement |
| FE-22 | SRV-BE-26 | `merchant/payout-preferences*`, `merchant/payables*`; `platform/payout-programmes` | everything hidden behind "No payout program is enabled for your account" until a programme exists; destination forwarded to Wallet, masked echo only |

Error handling: one mapper from the API error envelope `code` to plain-language copy; unknown codes show a generic message with the correlation ID. Retries only for idempotent GETs and for POSTs that carry an `Idempotency-Key` generated once per user action.

---

## I. Onboarding and Guide

**Separation.** Onboarding = required setup, once: authenticator for everyone; business setup for the Merchant Administrator. It is reached only through guards and has no navigation entry. Guide = optional, permanent help, opened from a "Guide" icon (book) in every account's navigation.

**First-login welcome** (once per user, after setup completes): text from change file L1003–1005; buttons "Start learning" and "I'll learn later".

**Guide panel sections:** Continue learning · Learn something new · Help with this page · My completed lessons · Start again.

**Engine.** Lesson manifest (TypeScript data): `key`, `title`, `summary`, `role`, `requiredPermissions[]`, `catalogueVersion`, `steps[]`. Step types: `explain` (text + optional highlight; Next), `navigate` (router push to a named route the user is allowed to open), `highlight` (anchor `data-guide="…"`; "Show me"), `await` (completes only on a named application event such as `walkin.created`, emitted by existing stores after a successful API response — never on a click alone), `explain-error` (maps a real validation `code` to plain text; shown only when that code occurs). Controls: Next, Previous, Show me, Explain this, Try again, Pause, Exit guide, Resume, Start over. Overlay repositions to avoid covering the highlighted control; missing anchor → "This step is not available on this screen" with Skip. Guide never fills fields, submits forms or presses Approve/Validate.

**Lessons by account** (titles from change file L1073–1185). The earlier split into a first wave and a backlog is withdrawn: every lesson has a contract in I.1 and is in scope. The ★ marks below only show which lessons the change file works through as examples.

| Account | Lessons |
|---|---|
| Super Administrator | Platform Dashboard ★, Merchant Accounts, Subscription Plans, Billing Configuration, Free Trials and Promotions, M-Pesa Subscription Payments, Platform Settings, Reports, Security and Audit |
| Merchant Administrator | Merchant Dashboard ★, Business Profile, Subscription Plans, Subscription Payments, Branch Management (How to Create a New Branch ★), Initial Staff Setup, Staff Oversight, Revenue Reports, Personnel Performance, Compensation Reports, Account Management |
| Branch Manager | My Branch Dashboard ★, Branch Profile, Service Catalogue (How to Add a New Service ★), Service Pricing, Operating Calendar, Service Availability, Queue Monitoring, Personnel Visibility, Opening the Business Day, Closing the Business Day, Branch Reports |
| HR | HR Dashboard ★, Add Staff (How to Add a New Employee ★), Branch Assignments, Employee Roles, Staff Availability, Service Eligibility, Compensation Models, Commission Setup, Employee Status, Compensation Records, Payout Preparation |
| Finance | Finance Dashboard ★, Invoice Records, Payment Validation (How to Validate a Payment ★), Payment Methods, Partial and Split Payments, Receipts, Cash-Up, Refunds, Payment Disputes, Compensation Payouts, Financial Reports, Period Locks |
| Front Office | Front Office Dashboard ★, Client Registration, Walk-In Management (How to Register a Walk-In Client ★), Appointments, Queue Management, Personnel Assignment, Preferred Personnel, Service Sessions, Invoice Creation, Payment Recording, Receipts, Client Communication |
| Personnel | My Dashboard ★, My Appointments, My Queue, Service Sessions, My Clients, My Earnings, Earnings Statements, Payout History, Earnings Queries, Client Communication, My Profile |
| Audit | Audit Dashboard ★, Audit Logs, Branch Audit (merchant-wide with branch filter), Payment Audit, Invoice Audit, Cash-Up Audit, Staff Audit, Compensation Audit, Flagged Events, Reports, Data Masking |

Lessons whose pages change in this programme (login, payments, branch selector) are written after those phases. Handoffs to other roles are explained, not performed (for example Front Office lesson ends with "Finance validates this payment").

**Progress and versioning:** server record per user/role/lesson (`last_step`, status, language, catalogue version). If the catalogue version of a started lesson changed, resume restarts that lesson with a note. Role or branch change refreshes the lesson list immediately; completed history stays but grants nothing. **Language:** English; Kiswahili shown only for lessons with approved translation (DEC-12).

**Help with this page:** route name → lesson keys map; pages without a lesson show "No guide for this page yet" and link to the topic list.

### I.1 Lesson contracts — every lesson, all eight accounts

This replaces the "wave 1 and backlog" split: every lesson below has a contract and is in scope. Writing the final wording of each step is content work reviewed by the owner; the contract fixes what the lesson teaches, where, with which permission and what proves a step was done. Nothing in a lesson performs a financial or irreversible action for the user: where a lesson reaches such an action it explains it and stops, or the user performs it on real data with the page's own confirmations.

**Common to every lesson.**

| Field | Rule |
|---|---|
| Lesson ID | `G-{account}-{nn}`; stable; stored with progress |
| Prerequisite | signed in with setup complete; the lesson is listed only when the user holds the permission shown and the capability is active for their merchant and branch |
| Route | the page of the same name in the account's navigation map (keys read from the YAML in FE-15's first task; none invented here) |
| Anchor | `data-guide="{account}.{page}.{element}"` attributes added to existing elements (`PROPOSED_DESIGN`); a missing anchor skips the highlight and shows the text step |
| Step types | explain → navigate → highlight → do (the user acts) → confirm (the application reports the event) |
| Confirmation | "Viewed" lessons complete when the user reaches the last step. "Do" lessons complete when the server reports the real event for that user (the audit event recorded for the permission key), never on a button click alone |
| Errors and help | validation or permission errors are the page's own; the Guide adds "What this message means" and never hides or overrides them; "Help with this page" lists the page's lessons |
| Mobile | same lesson; highlights become a bottom sheet; a lesson whose page is `DESKTOP_PREFERRED` (G.1) says so and offers the explain-only version |
| Reset and resume | progress saved per step; "Start again" clears that lesson only; a changed catalogue version restarts the lesson with a note; role or branch change refreshes the list |
| Translation | English at launch; Kiswahili only when an approved translation exists for the whole lesson (DEC-12); no mixed-language lesson |
| Verification | T-FE-150…156 and T-FE-222 (manifest matches this table); each "do" lesson has one E2E run |

**All accounts.**

| ID | Topic | Page | Steps (summary) | User does | Confirmed by | Permission |
|---|---|---|---|---|---|---|
| G-ALL-01 | Signing in with your authenticator | Log in (explained from the Guide, not run on the login page) | what the code is; where to find it; what to do if it fails | reads | viewed | any |
| G-ALL-02 | If you lose your phone | Profile → Security | recovery codes; asking HR for a reset; what happens to sessions | views own security page | viewed | any |
| G-ALL-03 | Working across branches (HR, Finance, Audit only) | header branch selector | All branches versus one branch; why forms ask for a branch | switches the filter | filter change stored | role is HR, Finance or Audit |

**Super Administrator.**

| ID | Topic | Page | Steps | User does | Confirmed by | Permission |
|---|---|---|---|---|---|---|
| G-SA-01 | Platform Dashboard | Dashboard | tiles; alerts; where to act | reads | viewed | `platform.merchant.view` |
| G-SA-02 | Merchant Accounts | Merchants | find a merchant; read status; suspend and reactivate explained | opens one merchant | viewed | `platform.merchant.view` |
| G-SA-03 | Subscription Plans | Plans | plan list; price versions; effect on merchants | opens a plan | viewed | `platform.plan.view` |
| G-SA-04 | Billing Configuration | Billing settings | billing modes; effective dates | reads | viewed | `platform.billing_settings.view` |
| G-SA-05 | Free Trials and Promotions | Offers | offer types; eligibility | reads | viewed | `platform.free_period_offer.manage` or `platform.promotion.manage` |
| G-SA-06 | M-Pesa Subscription Payments | Billing → payments; Settings → Payments → Payment gateways | how merchants pay Citrus; the subscription gateway you choose and its one fallback (OD16); Pay Hero Kenya (aggregator) versus Safaricom Daraja (direct) for M-Pesa; statuses; what "checking" and "waiting for Wallet to confirm" mean | reads | viewed | `platform.billing_settings.view` or `platform.payment_gateway_preferences.view` (proposed) |
| G-SA-07 | Platform Settings | Settings; Settings → Payments → Payment gateways | sections; which changes need your code; the two independent gateway choices — only eligible gateways can be chosen, saving needs your code and a current approval, Wallet confirms before anything is active, pausing new payments (OD16) | reads; the save is explained, not pressed | viewed | `platform.settings.view` |
| G-SA-08 | Reports | Reports | available summaries; filters; currency grouping | applies a filter | viewed | `platform.registration_monitor.view` |
| G-SA-09 | Security and Audit | Audit | audit trail; internal access list | opens an entry | viewed | `platform.audit.view` |
| G-SA-10 | Service charges and payment-mode prices | Charge rules | fixed versus percentage; effective dates; nothing is active until you activate it | reads; activation explained only | viewed | `platform.service_charge.configure` (proposed) |

**Merchant Administrator.**

| ID | Topic | Page | Steps | User does | Confirmed by | Permission |
|---|---|---|---|---|---|---|
| G-MA-01 | Merchant Dashboard | Dashboard | tiles; branch comparison | reads | viewed | `merchant.profile.view` |
| G-MA-02 | Business Profile | Business profile | fields; what customers see on documents | edits one field | profile update event | `merchant.profile.update` |
| G-MA-03 | Subscription Plans | Subscription | current plan; change flow explained | reads | viewed | `merchant.subscription.view` |
| G-MA-04 | Subscription Payments | Subscription → invoices | invoice list; download; paying explained | downloads an invoice | invoice download event | `merchant.subscription.invoice.view` |
| G-MA-05 | How to Create a New Branch | Branches | open form; required fields; save | creates a branch | branch created event | `branches.create` |
| G-MA-06 | Initial Staff Setup | Staff | who creates whom; activation emails | reads | viewed | `branches.manage_users_lifecycle` |
| G-MA-07 | Staff Oversight | Staff | statuses; suspension explained | opens a staff record | viewed | `branches.manage_users_lifecycle` |
| G-MA-08 | Revenue Reports | Reports | period; branch; currency grouping | applies a filter | viewed | `reports.view` |
| G-MA-09 | Personnel Performance | Reports | measures; reading the table | reads | viewed | `reports.view` |
| G-MA-10 | Compensation Reports | Compensation summary | totals; who prepares and who approves | reads | viewed | `merchant.compensation_summary.view` |
| G-MA-11 | Account Management | Profile and security | own details; sessions; recovery codes | reads | viewed | any |
| G-MA-12 | Online payments for a branch | Branch payment settings | what turning it on means; price impact; setup states; settlement is by the provider; the gateway is chosen by Servana's Super Administrator; a settlement frequency is a request the provider confirms (OD16) | reads; the switch is explained, not pressed | viewed | `branch.payments.configure` (proposed) |
| G-MA-13 | Country, currency and time zone | Regional settings | what changes for new records; existing records keep theirs | reads | viewed | `merchant.regional.manage` (proposed) |
| G-MA-14 | Settlements and service charges | Payments → settlements; Payout preferences tab | pending versus confirmed; provider fee; Citrus charge billed separately; provider settlements versus Citrus payables; payout preferences only when a payout programme is enabled (OD16) | opens one payment | viewed | `merchant.settlement.view` (proposed) |

**Branch Manager.**

| ID | Topic | Page | Steps | User does | Confirmed by | Permission |
|---|---|---|---|---|---|---|
| G-BM-01 | My Branch Dashboard | Dashboard | today's numbers; queue; alerts | reads | viewed | `branch.dashboard.view` |
| G-BM-02 | Branch Profile | Branch profile | details; hours | edits one field | branch profile update event | `branch.profile.manage` |
| G-BM-03 | How to Add a New Service | Service catalogue | open form; name, duration, price; save | creates a service | service created event | `service.create` |
| G-BM-04 | Service Pricing | Service catalogue | edit a price; effect on new invoices only | edits a price | service updated event | `service.update` |
| G-BM-05 | Operating Calendar | Calendar | open days; closures | reads on mobile; edits on desktop | calendar update event | `branch.calendar.manage` |
| G-BM-06 | Service Availability | Service catalogue | archive and restore | archives a test service or reads | service archived event or viewed | `service.archive` |
| G-BM-07 | Queue Monitoring | Queue | states; waiting time | reads | viewed | `branch.dashboard.view` |
| G-BM-08 | Personnel Visibility | Team | who is on today; preferred-personnel rule | reads | viewed | `preferred_personnel_fee.view_branch_rule` |
| G-BM-09 | Opening the Business Day | Day control | checks; open | opens the day | day opened event | `day.open_close` |
| G-BM-10 | Closing the Business Day | Day control and cash-up | close; submit cash-up; Finance decides | submits cash-up | cash-up submitted event | `branch.cash_up.submit` |
| G-BM-11 | Branch Reports | Reports | summaries; filters | applies a filter | viewed | `reports.view` |
| G-BM-12 | Requesting an online payment | Invoice | when the action appears; waiting and checking; never ask twice while checking | reads; the request is explained | viewed | `payments.online.initiate` (proposed) |

**HR.**

| ID | Topic | Page | Steps | User does | Confirmed by | Permission |
|---|---|---|---|---|---|---|
| G-HR-01 | HR Dashboard | Dashboard | staff counts by branch; pending items | reads | viewed | `staff.view` |
| G-HR-02 | How to Add a New Employee | Staff → add | choose branch; details; role; send invitation | invites a staff member | staff invited event | `staff.invite` |
| G-HR-03 | Branch Assignments | Staff record | assign or move branch | changes an assignment | assignment event | `staff.branch.assign` (planned key) |
| G-HR-04 | Employee Roles | Staff record → roles | one or several roles; pairs that are not allowed | adds a role | role assignment event | `staff.role.assign` (planned key) |
| G-HR-05 | Staff Availability | Availability | set working times | edits availability | availability event | `personnel.availability.manage` |
| G-HR-06 | Service Eligibility | Eligibility | who can perform which service | edits eligibility | eligibility event | `personnel.eligibility.manage` |
| G-HR-07 | Compensation Models | Compensation plans | plan types; draft | creates a draft | plan created event | `compensation.plan.create` |
| G-HR-08 | Commission Setup | Compensation plans | commission terms; submit; a different person approves | submits a plan | plan submitted event | `compensation.plan.submit` |
| G-HR-09 | Employee Status | Staff record | suspend; what the person loses | reads; suspension explained | viewed | `staff.suspend` |
| G-HR-10 | Compensation Records | Compensation history | reading history | reads | viewed | `compensation.history.view` |
| G-HR-11 | Payout Preparation | Payout runs | create a draft; submit; Finance verifies | creates a draft run | payout-run created event | `payout_run.create` |
| G-HR-12 | Resetting a colleague's authenticator | Staff record → security | when to use it; reason; your own code; what the colleague must do next | reads; reset explained | viewed | `staff.authenticator.reset` (proposed) |

**Finance.**

| ID | Topic | Page | Steps | User does | Confirmed by | Permission |
|---|---|---|---|---|---|---|
| G-FI-01 | Finance Dashboard | Dashboard | waiting items by branch | reads | viewed | `customer_payment.view` |
| G-FI-02 | Invoice Records | Invoices | search; statuses; balance | opens an invoice | viewed | `invoice.view` |
| G-FI-03 | How to Validate a Payment | Payments to validate | open a recorded payment; check the reference; validate or reject | validates a real pending payment | payment validated event | `customer_payment.validate` |
| G-FI-04 | Payment Methods | Payments | recorded methods versus online; online methods come from the gateway Servana's Super Administrator chose; what "temporarily unavailable" and "not set up for this payment type" mean (OD16); what each status means | reads | viewed | `customer_payment.view` |
| G-FI-05 | Partial and Split Payments | Invoice | several payments on one invoice; remaining balance | reads | viewed | `customer_payment.view` |
| G-FI-06 | Receipts | Receipts | when a receipt exists; reissue | opens a receipt | viewed | `receipt.view` |
| G-FI-07 | Cash-Up | Cash-ups | review; approve, reject or ask for a correction | decides a real cash-up | cash-up decision event | `cash_up.approve` |
| G-FI-08 | Refunds | Refunds | create; limits; who approves | reads; creation explained | viewed | `refund.create` |
| G-FI-09 | Payment Disputes | Disputes | open; evidence; outcome | reads | viewed | `finance_dispute.manage` |
| G-FI-10 | Compensation Payouts | Payout runs | verify; approve; mark paid | reads; decisions explained | viewed | `payout_run.verify` |
| G-FI-11 | Financial Reports | Reports and exports | filters; currency grouping; exports | applies a filter | viewed | `reports.view` |
| G-FI-12 | Period Locks | Period locks | what a lock stops; reopening needs approval | reads | viewed | `period_lock.create` |
| G-FI-13 | Refunding an online payment | Refunds | only when available; amount limit; "checking" state; do not repeat | reads | viewed | `payments.online.refund` (proposed) |
| G-FI-14 | Settlements and service charges | Payments → settlements | pending versus confirmed; provider fee; Citrus charge on the Citrus invoice; the Citrus payables tab is separate and read-only (OD16) | opens one payment | viewed | `merchant.settlement.view` (proposed) |

**Front Office.**

| ID | Topic | Page | Steps | User does | Confirmed by | Permission |
|---|---|---|---|---|---|---|
| G-FO-01 | Front Office Dashboard | Dashboard | today; queue; next actions | reads | viewed | `queue.view` |
| G-FO-02 | Client Registration | Clients → add | name; phone; save | creates a client | client created event | `client.create` |
| G-FO-03 | How to Register a Walk-In Client | Queue → walk-in | find or add the client; choose service; add to queue | adds a walk-in | queue entry created event | `queue.create` |
| G-FO-04 | Appointments | Appointments | book; reschedule; cancel | books an appointment | appointment created event | `appointment.create` |
| G-FO-05 | Queue Management | Queue | reorder; transfer | reorders the queue | queue reordered event | `queue.reorder` |
| G-FO-06 | Personnel Assignment | Queue or appointment | assign who serves | assigns personnel | assignment event | `queue.assign` |
| G-FO-07 | Preferred Personnel | Appointment | choosing a preferred person; fee rule | selects a preferred person | selection event | `preferred_personnel.select` |
| G-FO-08 | Service Sessions | Sessions | start; complete | starts and completes a session | session events | `service_session.start` |
| G-FO-09 | Invoice Creation | Invoices → new | lines; totals; save | creates an invoice | invoice created event | `invoice.create` |
| G-FO-10 | Payment Recording | Invoice → record payment | method; amount; reference; Finance validates this payment | records a payment | payment recorded event | `customer_payment.record` |
| G-FO-11 | Receipts | Receipts | find; print; share | opens a receipt | viewed | `receipt.view` |
| G-FO-12 | Client Communication | Client record | contact options | reads | viewed | permission key to be confirmed from the navigation map |
| G-FO-13 | Requesting an online payment | Invoice | request; you choose a method, not a provider; waiting; checking; receipt appears only when confirmed; what "payment settings changed" and "temporarily unavailable" mean (OD16) | requests a real payment where the branch is active, otherwise reads | payment request created event | `payments.online.initiate` (proposed) |

**Personnel.**

| ID | Topic | Page | Steps | User does | Confirmed by | Permission |
|---|---|---|---|---|---|---|
| G-PE-01 | My Dashboard | Dashboard | today; next client | reads | viewed | `personnel.my_queue.view` |
| G-PE-02 | My Appointments | My appointments | list; details | reads | viewed | `personnel.my_appointments.view` |
| G-PE-03 | My Queue | My queue | order; start | reads | viewed | `personnel.my_queue.view` |
| G-PE-04 | Service Sessions | My sessions | what Front Office starts and completes | reads | viewed | `personnel.my_sessions.view` |
| G-PE-05 | My Clients | Served clients | history | reads | viewed | `personnel.my_served_clients.view` |
| G-PE-06 | My Earnings | Earnings | how earnings are calculated and shown | reads | viewed | `personnel.my_earnings.view` |
| G-PE-07 | Earnings Statements | Statements | download | downloads a statement | statement download event | `personnel.my_statements.download` |
| G-PE-08 | Payout History | Payouts | statuses | reads | viewed | `personnel.my_payouts.view` |
| G-PE-09 | Earnings Queries | Queries | raise a query | raises a query | query created event | `personnel.my_earnings_query.create` |
| G-PE-10 | Client Communication | Messages | sending an SMS; limits | reads; sending explained | viewed | `personnel.my_sms.send` |
| G-PE-11 | My Profile | Profile | details; security | reads | viewed | any |

**Audit.**

| ID | Topic | Page | Steps | User does | Confirmed by | Permission |
|---|---|---|---|---|---|---|
| G-AU-01 | Audit Dashboard | Dashboard | signals by branch | reads | viewed | `audit.branch_events.view` |
| G-AU-02 | Audit Logs | Logs | search; filters; reading an entry | opens an entry | viewed | `audit.branch_events.view` |
| G-AU-03 | Branch Audit | Logs with branch filter | All branches versus one | applies a filter | viewed | `audit.branch_events.view` |
| G-AU-04 | Payment Audit | Finance events | recorded versus online; validation trail | reads | viewed | `audit.finance.view` |
| G-AU-05 | Invoice Audit | Finance events | adjustments; voids | reads | viewed | `audit.finance.view` |
| G-AU-06 | Cash-Up Audit | Finance events | submissions and decisions | reads | viewed | `audit.finance.view` |
| G-AU-07 | Staff Audit | Branch events | staff changes; resets | reads | viewed | `audit.branch_events.view` |
| G-AU-08 | Compensation Audit | Compensation events | plans; payouts | reads | viewed | `audit.compensation.view` |
| G-AU-09 | Flagged Events | Flagged events | create a flag; update its status | flags an event | flag created event | `audit.flagged_event.create` |
| G-AU-10 | Reports | Reports and export | summaries; export needs your code | applies a filter | viewed | `reports.view` |
| G-AU-11 | Data Masking | any record | why some values are hidden | reads | viewed | any |

Count: 3 shared + 10 + 14 + 12 + 12 + 14 + 13 + 11 + 11 = **100 lessons**. Content deferral: none is proposed. If the owner later chooses to launch with fewer written lessons, that is an owner-approved content decision recorded against the lesson IDs, and the unlisted lessons are hidden, not half-written.

---

## J. Document presentation

Four distinct templates, one data source (SRV-BE-12 view-model):

| Design | Use | Implementation |
|---|---|---|
| `invoice_platform.svg` | invoice on screen | `InvoiceDocument.vue` (C.12) |
| `invoice_pdf.svg` | invoice download | server PDF template, A4 portrait (inspected; fields in J.1) |
| `receipt_platform.svg` | receipt on screen | `ReceiptDocument.vue` (C.13) (inspected; fields in J.1) |
| `receipt_pdf.svg` | receipt download | server PDF template, A4 portrait (inspected) |

Rules: designs are visual references rebuilt in HTML/CSS; decorative artwork (savannah banner, footers) is extracted once as optimised static assets; all text is live. Sample values in the art (names, "KES", "EAT", "M-PESA") are placeholders — currency, zone label and method come from data. Long names wrap to two lines on screen, fully in PDF; line items paginate with repeated header and totals on the last page; a document without discount/tax/service charge omits those rows. Browser print uses a print stylesheet of the on-screen document; "Download PDF" always fetches the server PDF. Accessibility: real table markup, headings in order, status as text. Filenames set by the server.

### J.1 Field lists from the four designs (all inspected)

The frontend renders the server's view model (Backend F.7.1) and computes nothing.

| Region | Invoice — screen and PDF | Receipt — screen and PDF |
|---|---|---|
| Header | Servana by Citrus lock-up; savannah artwork; title "INVOICE"; on screen a Back link and actions | lock-up; title "Payment Receipt"; on screen Back, **Download PDF**, **Print** |
| Identity strip | Invoice No., Issue Date, Due Date; Branch; status pill | Receipt Number, Related Invoice, Payment Status, Receipt Issue Date |
| Highlight | — | "Payment Confirmed · Payment of {amount}"; confirmation date and time with zone label |
| Parties | Bill From: merchant logo if any, name, address, phone, email. Bill To: customer name, phone, email | Merchant: name, branch, address, phone, email. Customer: name, phone |
| Lines | Service, Description, Qty, Unit Price, Total | Services with amounts (heading per DEC-25) |
| Payment block | Payment Status, Recorded Payment Method, Recorded Amount, Payment Reference, Outstanding | Receipt Number, Related Invoice Number, Payment Date & Time, Payment Method, Payment Transaction Reference, Validated Amount, Currency |
| Totals | Subtotal, Discount, Tax (only when present), Grand Total, Amount Paid, Balance Due | Amount Received, Total Cumulative Payments, Remaining Invoice Balance |
| Footer | thank-you line with merchant name; merchant contact; Document Reference; "Generated using Servana by Citrus" | same |

Differences between screen and PDF: the screen versions carry navigation and actions and reflow to one column under 768 px; the PDF versions are A4 portrait, repeat the table header on continuation pages and keep totals together. Sample values in the art (names, amounts, "KES", "EAT", the M-PESA mark) are placeholders. Print styles hide navigation and actions.

### J.2 Email designs (two, inspected)

| Design | Regions | Rules |
|---|---|---|
| Transactional (`servana_transactional_email_design.png`) | header with lock-up and title "Invoice & Payment Update"; merchant; Invoice Number, Payment Reference, Customer; status pill, Due Date, Amount Paid, Remaining Balance; Invoice Total; Service Summary; actions **View Invoice**, **Download Receipt**; merchant contact; "Generated using Servana by Citrus" | sent only for verified facts; payment reference masked; links are signed and expiring; plain-text alternative; no authenticator codes or secrets ever |
| General (`servana_general_email_design.png`) | header; headline; three feature cards; actions **Open Dashboard**, **Explore Features**; help block; footer | the footer's sample email, phone and web address are placeholders and are replaced by owner-approved values or omitted; activation emails use this layout with one action and the link's expiry stated |

Both are rebuilt as table-based HTML with inline styles, tested in Gmail and Outlook, with alt text on images and a dark-mode-safe palette. State: `REFERENCE_INSPECTED_PENDING_OWNER_APPROVAL`.

---

## K. Usability and accessibility

Target WCAG 2.2 AA: contrast ≥4.5:1 text, ≥3:1 large text and control boundaries, both themes; full keyboard operation; visible focus; labels programmatically tied to inputs; errors announced via `aria-live` and linked with `aria-describedby`; no information by colour alone; zoom to 200 % without loss; no clipped content at 320 px wide; `prefers-reduced-motion` disables non-essential transitions (Guide highlight pulse, panel slides); OTP input announces "Digit n of 6"; menus follow the ARIA menu-button pattern; dialogs trap focus and restore it. Low bandwidth: route-level code splitting (existing), lazy images, Guide and document components loaded on demand, polling with backoff. Copy: short sentences, no jargon ("authenticator app", not "TOTP").

---

## L. Work phases, tests and handoff

### L.1 Frontend work packages

Estimates in engineer-days for one experienced Vue engineer; same assumptions as the Backend plan.

| ID | Scope (requirement IDs) | Depends on | Phase | Est. |
|---|---|---|---|---|
| FE-01 | `SvLogo` variants and sizes; remove duplicate brand text; update logo contract specs and scripts that pin `Logo.png` (08.1–3) | DEC-13 | P01 | 1.5–3 |
| FE-03 | Access layout, Back link, public Get Started variants (09.1–5, 05.2) | FE-01 | P01 | 2–3 |
| FE-08 | Footer by session state (10.1–4) | BE-01 | P01 | 0.5 |
| FE-02 | Landing five sections, eight copy sources, image selection, generators (01.1–5) | FE-01, BE-02 | P02 | 3–6 |
| FE-09 | Navigation YAML amendment and regeneration; redirects; setup guard (05.1–4) | BE-07 | P03 | 2–3 |
| FE-10 | Header utilities, profile menu, dashboard shortcut removal (11.1–3) | BE-08 | P03 | 2–4 |
| FE-04 | Login email and code steps, `SvOtpInput` (02.1–3, 02.9) | BE-03, FE-03 | P04 | 2–3 |
| FE-05 | Authenticator setup, activation states (02.4–5, 02.8) | BE-04 | P04 | 2–4 |
| FE-06 | HR reset dialog (02.7) | BE-05 | P04 | 1 |
| FE-07 | Super Administrator sign-in states (07.1–3) | BE-06 | P04 | 0.5 |
| FE-11 | Branch selector, All-branches lists and dashboards, roles panel (04.1–5) | BE-09–11 | P05 | 6–10 |
| FE-12 | Invoice and receipt documents, print styles, download (03.1–6, 14.4) | BE-12 | P06 | 5–8 |
| FE-13 | Regional settings pages; `useFormatters`; literal removal (12.1–7) | BE-13, 14 | P07 | 5–8 |
| FE-14 | Device registry, mobile nav, `DesktopOnlyBoundary`, eight mobile dashboards, cards/steps for simplified set (13.1–8); classification of the OD16 page and tabs (G.1) | FE-10, DEC-17 | P08 | 10–16 |
| FE-15 | Guide engine, panel, anchors and all lessons of I.1 (06.1–6); OD16 updates to seven existing lessons, no new lesson | BE-15, FE-09, FE-11, FE-14 | P09; lesson updates with P10h/P10i | engine 6–9; lesson manifests and anchors for 100 lessons 15–25; OD16 updates 1–1.5; owner review of wording not included |
| FE-16 | Branch payment mode, payment settings, settlement display, bulk apply; requested versus provider-confirmed cadence (14.1, 14.7–9, OD.5) | BE-17, 22, 23 | P10a/e/f | 4.5–6.5 |
| FE-17 | Online payment request and status panel; method-only choice and gateway states (14.2, 14.4, OD.3, OD.4) | BE-18, 19, 25 | P10c, P10h | 3.5–4.5 |
| FE-18 | Refund dialog and statuses (14.6) | BE-21 | P10d | 2–3 |
| FE-19 | Charge rules and pricing admin (14.3, 14.7) | BE-20, 22 | P10b/f | 3–4 |
| FE-20 | Payment, settlement, charge views; provider-settlement and Citrus-payable tabs (14.5, 14.10–11, OD.6) | BE-24, 26 | P10g, P10i | 3.5–5.5 |
| FE-21 | Super Administrator Payment gateways page, wizard, history, pause, dashboard widget (OD.1, OD.2, OD.4, OD.7) | BE-25 | P10h | 5–7 |
| FE-22 | Merchant payout preferences tab and Citrus payables views (OD.6, OD.7) | BE-26 | P10i (only when a programme exists) | 4–6 |

### L.1.1 Work-package cards (every frontend work ID)

Stated once: each card's **API** is the Backend plan's contract for the named `SRV-BE` IDs; the frontend holds no business rule, calculates no money and decides no permission. **States** always include loading, empty, validation error, blocked (no permission or capability), success, failure and offline; payment surfaces add awaiting-confirmation and unknown (C.18.1). **Breakpoints** 360, 768, 1280 in light and dark. **Accessibility:** keyboard reachable, visible focus, labelled fields, errors tied to fields and announced, dialogs trap and return focus, contrast AA, 200 % zoom, reduced motion. **Content and assets:** only assets and wording in the state recorded in A.3.1; a missing approval is shown as missing, not guessed. **Tests** are future tests; none was run.

| ID | Screens and components | Entry → goal → exit | Controls and messages | Data and permission | Specific states and rules | Tests · accept |
|---|---|---|---|---|---|---|
| FE-01 | `SvLogo` (icon, lock-up; sizes), header, access layout | every page shows one correct logo | logo links to the public landing when signed out and to the dashboard when signed in | none | SVG assets; no duplicate brand text beside the lock-up; dark theme uses the light plate until a reversed mark exists | T-FE-010; logo contract specs updated |
| FE-02 | `PublicLandingPage`, role copy, image picker | visitor reads four or five sections and chooses Log in | Log in (primary), Get Started (secondary) | SRV-BE-02 | B.1 per host; retired images not used; responsive `<picture>` with AVIF, WebP and sizes; alt text per A.3.1 | T-FE-020…023, T-FE-210…217 |
| FE-03 | `AuthLayout`, Back link, public Get Started variants | anonymous user reaches login or guidance and can go back | Back returns to the landing; no dead ends | SRV-BE-01 | merchant host shows registration; staff hosts show activation guidance; never shown after sign-in | T-FE-030…033 |
| FE-04 | Login email and code steps, `SvOtpInput` | sign in with email and code | C.5.1 rows "Log in" | SRV-BE-03 | uniform wording; attempt limit message; account choice | T-FE-040…046, T-FE-218 |
| FE-05 | Activation, authenticator setup, recovery codes | new or reset user finishes setup | C.5.1 rows "Activation", "Setup", "Recovery" | SRV-BE-04 | secret shown once; finish locked until codes are acknowledged; second-tab message | T-FE-050…055 |
| FE-06 | HR reset dialog | HR resets a colleague's authenticator | C.5.1 "HR reset" | SRV-BE-05; `staff.authenticator.reset` | hidden for self and out-of-scope members | T-FE-060…062 |
| FE-07 | Super Administrator sign-in states | internal user signs in or sees a neutral refusal | C.5.1 "authority unavailable" | SRV-BE-06 | no detail about approval status | T-FE-218 |
| FE-08 | `SvFixedFooter` by session state | correct legal and FAQ links before and after sign-in | — | SRV-BE-01 | public footer when signed out; role footer when signed in | T-FE-080…082 |
| FE-09 | navigation YAML, generated registry, redirects, setup guard | signed-in user never lands on Get Started | — | SRV-BE-07 | 160 → 152 pages (B.1); redirects for eight retired routes; no redirect loop when a setup step is not available to the role | T-FE-090…094 |
| FE-10 | header utilities, profile menu | user reaches profile, notifications, theme and log out | profile opens directly unless Branch Profile is permitted, then a two-item menu | SRV-BE-08 | dashboard shortcut removed; authorization-version change refreshes the menu | T-FE-100…104 |
| FE-11 | branch selector, merchant-wide lists, roles panel | HR, Finance, Audit work across branches | C.10.1 | SRV-BE-09…11 | selector never sent as a write branch; roles panel shows flagged pairs as unavailable | T-FE-110…115, T-FE-219 |
| FE-12 | `InvoiceDocument`, `ReceiptDocument`, print styles, download | view, print and download documents | Download PDF, Print | SRV-BE-12 view model | J.1; branded PDF behind the template flag (Backend DEC-26); part-payment wording per DEC-25 | T-FE-120…127 |
| FE-13 | regional settings, `useFormatters` | merchant sets country, currency, time zone | confirmation dialog stating that existing records keep their currency | SRV-BE-13, 14; `merchant.regional.manage` | all amounts through one formatter with ISO code; no hard-coded "KES" or zone | T-FE-130…134 |
| FE-14 | device registry, mobile navigation, `DesktopOnlyBoundary`, mobile dashboards | each role completes its mobile tasks | notice "Available on Desktop" with Back to dashboard | none (presentation) | G.1 | T-FE-140…145, T-FE-221 |
| FE-15 | Guide engine, panel, anchors, lessons | user learns a task on the real page | Start, Next, Back, Skip, Exit, Start again | SRV-BE-15 | I.1 contracts for every lesson; a step completes on the real event | T-FE-150…156, T-FE-222 |
| FE-16 | branch payment mode and settings | Merchant Administrator turns online payment on or off per branch | switch with price-impact confirmation; setup checklist | SRV-BE-17, 22, 23; `branch.payments.configure` | lifecycle labels of Backend F.11.1; no editable frequency unless offered; requested and provider-confirmed cadence side by side; gateway shown read-only (OD16) | T-FE-160…165, T-FE-243 |
| FE-17 | online payment panel on the invoice | staff request payment and see the verified result | C.18.1; method list only (OD16) | SRV-BE-18, 19, 25; `payments.online.initiate` | no success before verification; unknown blocks retry; no provider choice; gateway-unavailable, not-set-up and settings-changed wording of C.18 | T-FE-170…175, T-FE-220, T-FE-242 |
| FE-18 | refund dialog and status | Finance refunds an online payment | amount ≤ refundable, reason required, confirmation | SRV-BE-21; `payments.online.refund` | hidden until Wallet supports refunds; unknown state wording | T-FE-180…184 |
| FE-19 | charge rules and payment-mode pricing | Super Administrator configures rules | effective dates, fixed or percentage, activation with own code | SRV-BE-20, 22 | no default rate; overlap refusal message; worked preview uses the rule's own values | T-FE-190…192 |
| FE-20 | payment, settlement and charge views | merchant roles see what was collected, settled and charged | filters by branch, period, channel, currency | SRV-BE-23, 24, 26; `merchant.settlement.view`, `merchant.payables.view` | pending versus confirmed with evidence time; online, recorded and Citrus charges never summed together; provider settlements and Citrus payables in separate tabs (OD16) | T-FE-200…202, T-FE-247, T-FE-248 |
| FE-21 | Payment gateways page: two cards, six-step wizard, history, pause and resume, dashboard widget | Super Administrator sets the two gateways → Wallet confirms → page shows the effective version | C.23 | SRV-BE-25; `platform.payment_gateway_preferences.view` / `.manage`; code and approval on save | only eligible entries selectable, with reasons; "active" only after acknowledgement; rejected keeps the previous version; one idempotency key per wizard | T-FE-230…T-FE-241, T-FE-250, T-FE-251 |
| FE-22 | Payout preferences tab; Citrus payables views | Merchant Administrator chooses an allowed cadence and sees payables → statuses → reference after payment | C.24, C.21 | SRV-BE-26; `merchant.payout_preferences.manage`, `merchant.payables.view` | "No payout program is enabled for your account" until a programme exists; no balance; no backdating; destination never edited in place | T-FE-244…T-FE-248 |

### L.2 Frontend test specifications (not executed)

| ID | Task | Initial state | Action | Expected | Level |
|---|---|---|---|---|---|
| T-FE-010 | 01 | theme light → dark | toggle | logo source swaps without reload; one logo, no text brand | component |
| T-FE-020 | 02 | amended contract | compose each role | exactly five sections, no placeholder | unit |
| T-FE-021 | 02 | eight hosts | load `/` at 360/768/1280 | five sections, one `h1`, no horizontal scroll | E2E + axe |
| T-FE-022 | 02 | page | inspect images | none repeated, none in footer, alt present, below-fold lazy | E2E |
| T-FE-023 | 02 | page | CTAs and nav | Get started and Log in routes resolve | E2E |
| T-FE-030 | 03 | cold load `/login` | Back | goes to `/` | E2E |
| T-FE-031 | 03 | landing → login | Back | returns to landing | E2E |
| T-FE-032 | 03 | access pages | click logo; keyboard order | `/`; logo → Back → form | component + E2E |
| T-FE-033 | 03 | 360 px, dark | view | brand panel hidden, form usable, contrast passes | visual + axe |
| T-FE-040 | 04 | any email | Continue | always reaches code step; no existence hint | component |
| T-FE-041 | 04 | 429 | Continue | wait message; button disabled | component |
| T-FE-042 | 04 | code step | paste 6 digits | fills boxes, submits once | component |
| T-FE-043 | 04 | wrong code | submit | error text, boxes cleared, focus first box | component |
| T-FE-044 | 04 | 423 | submit | lock message, input removed | component |
| T-FE-045 | 04 | code step | "Change" | back to email with value kept | component |
| T-FE-046 | 04 | each of 8 hosts with test TOTP | full login | correct dashboard | E2E |
| T-FE-050 | 05 | valid activation | complete 3 steps with generated TOTP | recovery codes shown once; dashboard | E2E |
| T-FE-051 | 05 | expired token | open link | expiry message, link to login | component |
| T-FE-052 | 05 | step 3 wrong code | submit | error; QR/key unchanged | component |
| T-FE-053 | 05 | phone width | step 2 | manual key expanded, copy works | component |
| T-FE-054 | 05 | after setup | inspect storage | no secret in local/session storage | E2E |
| T-FE-055 | 05 | enrolment-only session | open `/dashboard` | redirected to setup | router |
| T-FE-060 | 06 | HR on other staff | reset without reason / with | blocked / success toast and activity row | component |
| T-FE-061 | 06 | HR on own record | view | action absent | component |
| T-FE-062 | 06 | server 403/404 | submit | plain error, dialog stays | component |
| T-FE-080 | 08 | signed in | view footer on 3 widths | no legal/FAQ links, no gap | component + visual |
| T-FE-081 | 08 | log out | view | links return without reload | E2E |
| T-FE-082 | 08 | signed in | open legal URL directly | page renders | E2E |
| T-FE-090 | 09 | registry | search "Get Started" | absent from authenticated nav for all accounts | contract |
| T-FE-091 | 09 | signed in | visit `/get-started` and legacy path | `/dashboard` | router |
| T-FE-092 | 09 | signed out, each host | `/get-started` | correct variant | E2E |
| T-FE-093 | 09 | `nav:check` | run in CI | generated artefacts current | contract |
| T-FE-094 | 09 | `setup.step=merchant_setup` | any route | `/setup` at saved step; after completion never again | router + E2E |
| T-FE-100 | 10 | each dashboard | render | no shortcut to the three destinations; no empty card | component |
| T-FE-101 | 10 | every layout family | click bell, cog | correct surfaces open | E2E |
| T-FE-102 | 10 | `branch_profile=true/false` | click profile | menu with two items / direct navigation | component |
| T-FE-103 | 10 | menu open | arrows, Enter, Escape, outside click | ARIA menu behaviour; focus restored | component + axe |
| T-FE-104 | 10 | 360 px | open profile menu | bottom sheet inside viewport | visual |
| T-FE-110 | 11 | HR, 3 branches | switch All ↔ branch | lists refetch with context; Branch column toggles | component |
| T-FE-111 | 11 | All selected | open create form | Branch required | component |
| T-FE-112 | 11 | 12 branches | open selector | search present; inactive grouped | component |
| T-FE-113 | 11 | selected branch suspended | refetch | falls back to All with notice | component |
| T-FE-114 | 11 | three hosts | E2E switch | totals match per-branch sums | E2E |
| T-FE-115 | 11 | roles panel | tick incompatible role | disabled with hint; server error shown if forced | component |
| T-FE-120 | 12 | invoice with all fields | render | zones and fields per C.12 | component |
| T-FE-121 | 12 | invoice without discount/tax/customer email | render | rows omitted, no blanks | component |
| T-FE-122 | 12 | 60 lines, long names | render 360/1280 | no overflow; stacked rows on mobile | visual |
| T-FE-123 | 12 | click Download PDF | download | `Servana_Invoice_[No].pdf`, PDF MIME | E2E |
| T-FE-124 | 12 | dark theme | view | light sheet, AA contrast | visual + axe |
| T-FE-125 | 12 | print | print preview snapshot | single-column sheet, no app chrome | visual |
| T-FE-126 | 12 | receipt | render and download | fields per C.13; `Servana_Receipt_[No].pdf` | component + E2E |
| T-FE-127 | 12 | UGX and KES documents | render | correct decimals and code | component |
| T-FE-130 | 13 | settings form | change formats | live preview updates | component |
| T-FE-131 | 13 | 409 blocked | save currency | explanatory panel with counts | component |
| T-FE-132 | 13 | non-admin | open page | read-only | component |
| T-FE-133 | 13 | `regional` 12h / `MM/DD/YYYY` / USD | render money and dates across sample pages | formatted accordingly | unit |
| T-FE-134 | 13 | source scan | literals `KES`, `Africa/Nairobi` outside tests/defaults | none | static |
| T-FE-140 | 14 | registry | compare with route table | every route classified | contract |
| T-FE-141 | 14 | essential tasks list per role | run at 360 px | each completes | E2E |
| T-FE-142 | 14 | desktop-only URL at 360 px | open | notice with two actions; at 1280 px the page | E2E |
| T-FE-143 | 14 | mobile nav | open | only full/simplified entries | component |
| T-FE-144 | 14 | 1280 px | visual regression suite | no diffs | visual |
| T-FE-145 | 14 | source scan | `navigator.userAgent` use | none | lint |
| T-FE-150 | 15 | lesson with `await` step | click elsewhere | does not advance; advances on event | unit |
| T-FE-151 | 15 | mid-lesson | exit, reload, resume | continues at saved step | E2E |
| T-FE-152 | 15 | manifests | CI check | every route and `data-guide` anchor exists | contract |
| T-FE-153 | 15 | page with/without lesson | Help with this page | lesson / fallback | component |
| T-FE-154 | 15 | walk-in lesson | run end to end | Guide never submits; completes on real creation | E2E |
| T-FE-155 | 15 | role removed | open Guide | lesson gone; history retained | component |
| T-FE-156 | 15 | reduced motion | run | no pulse animation | component |
| T-FE-160 | 16 | create branch | submit without choice | validation error | component |
| T-FE-161 | 16 | provider-managed profile | view | "Provider-managed (not editable)", no select | component |
| T-FE-162 | 16 | editable [daily, weekly] | choose weekly | "Requested" then "Confirmed" | component |
| T-FE-163 | 16 | toggle | confirm | cost impact shown; code required | component |
| T-FE-164 | 16 | bulk apply partial failure | submit | per-branch result table | component |
| T-FE-165 | 16 | destination | view | masked | component |
| T-FE-170 | 17 | ready branch | request payment | dialog shows charge line and total | component |
| T-FE-171 | 17 | pending request | browser return page | "Checking payment…", not success | E2E |
| T-FE-172 | 17 | server confirmed | poll | confirmed + receipt link once | component |
| T-FE-173 | 17 | unknown | poll | "could not confirm yet" copy; no retry button | component |
| T-FE-174 | 17 | 503 | submit | unavailable copy | component |
| T-FE-175 | 17 | payments-off branch | invoice | no online action; offline recording present | component |
| T-FE-180 | 18 | refundable 4,000 | enter 5,000 | blocked client-side and server error mapped | component |
| T-FE-181 | 18 | partial unsupported | open | only Full | component |
| T-FE-182 | 18 | submit | view | "Refund submitted", status Processing | component |
| T-FE-183 | 18 | no reason | submit | validation | component |
| T-FE-184 | 18 | double click confirm | submit | one request (same idempotency key) | component |
| T-FE-190 | 19 | percentage 2.00 | save | sends 200 bps; preview on 1,000 shows 20 | component |
| T-FE-191 | 19 | overlap | activate | inline conflict | component |
| T-FE-192 | 19 | pricing table | edit | effective date required | component |
| T-FE-200 | 20 | data in two currencies | view lists | separate totals | component |
| T-FE-201 | 20 | filters | apply | query params; results scoped | component |
| T-FE-202 | 20 | settlement statuses | render | four labels with icon and text | component |

### L.2.1 Tests added by the corrective pass (future; none executed)

| ID | Work | State | Action | Expected | Level |
|---|---|---|---|---|---|
| T-FE-210…217 | FE-02, FE-09 | each of the eight hosts, signed out then signed in | open `/`; follow both actions; sign in; open the retired get-started path | sections and images per B.1; Log in primary; after sign-in the retired path redirects to the dashboard or the first incomplete setup step | E2E |
| T-FE-218 | FE-04, 05, 06, 07 | each row of C.5.1 | render the state | wording, controls and focus match the table; no text reveals account existence | component |
| T-FE-219 | FE-11 | HR, Finance, Audit with All branches selected | open a create or decision form | a specific branch is required before submit; request carries that branch id | component + E2E |
| T-FE-220 | FE-17 | each state of C.18.1 per role | drive the panel through the states | no success or receipt before verified status; unknown disables retry; unsupported shows the reason | component |
| T-FE-221 | FE-14 | device registry | compare with G.1 | every authenticated route is classified and matches the table | contract |
| T-FE-222 | FE-15 | lesson manifest | compare with I.1 | every lesson ID has route, anchors, steps, permission and success event; no lesson targets a page the role cannot open | contract |

### L.2.2 Tests added by the 16 Nov 2026 directive (future; none executed; commands Daybreak-free per Backend N.3)

| ID | Work | State | Action | Expected | Level |
|---|---|---|---|---|---|
| T-FE-230 | FE-21 | Super Administrator with the keys; merchant-host users | open Payment gateways | two cards with "Paid to" lines; merchant hosts have no route; users without the key see Access Denied | component + router |
| T-FE-231 | FE-21 | catalogue with entries in every state | step 2 | only eligible entries selectable; each disabled entry shows its reason in words | component |
| T-FE-232 | FE-21 | Pay Hero Kenya and Safaricom Daraja both offering M-Pesa | step 2 and cards | separate rows with "Aggregator" and "Direct" badges | component |
| T-FE-233 | FE-21 | customer-payments purpose with partial merchant coverage | review | before → after; "paid to" sentence; affected branches listed | component |
| T-FE-234 | FE-21 | stale code; approval expired | confirm | code requested again; approval-expired message; nothing saved | component |
| T-FE-235 | FE-21 | save accepted by Servana | status step | "Saved — waiting for Wallet to confirm"; never "Active" before acknowledgement; double press makes one request | component |
| T-FE-236 | FE-21 | Wallet rejects the version | status and card | "Rejected by Wallet: {reasons}. Your previous setting is still in use."; card shows the previous version | component |
| T-FE-237 | FE-21 | another administrator saved first | confirm | `409` message; wizard restarts from the latest version | component |
| T-FE-238 | FE-21 | no eligible entry | open card | the exact empty-state sentence; no direct-integration suggestion | component |
| T-FE-239 | FE-21 | three versions with one rejection | history | every column filled; rejection reason shown | component |
| T-FE-240 | FE-21 | Super Administrator dashboard | render | one "Payment gateways" widget and at most one alert; no other shortcut | component |
| T-FE-241 | FE-21, FE-14 | 360 px, both themes, keyboard only | open page; start wizard | cards and history readable; wizard shows the desktop notice; focus order and live-region announcements correct; axe clean | visual + accessibility |
| T-FE-242 | FE-17 | invoice on an active branch | open the payment dialog | methods only (no provider control); each gateway error shows its C.18 wording; no receipt | component |
| T-FE-243 | FE-16 | provider offers daily and weekly; later a provider offering monthly only | open payment settings | Requested and Confirmed shown; no "instant payouts"; old request "Not offered by {provider}" | component |
| T-FE-244 | FE-22 | no programme | open Payout preferences | the exact "No payout program is enabled for your account" message; no form | component |
| T-FE-245 | FE-22 | programme with weekly and monthly | choose a cadence; save with code | only allowed cadences; next three due dates in the merchant's zone; code required | component |
| T-FE-246 | FE-22 | destination change | submit | new version "Pending verification"; old destination still shown as current; another company's account refused | component |
| T-FE-247 | FE-20, FE-22 | each payable status | render | wording of C.24; "Paid" only on confirmed; reference only then; never summed with provider settlements | component |
| T-FE-248 | FE-20, FE-22 | Branch Manager, Front Office, Personnel, Finance, Audit | open payables and payout tabs | first three see nothing; Finance and Audit read-only | component + router |
| T-FE-249 | FE-15 | updated manifests of G-SA-06, G-SA-07, G-MA-12, G-MA-14, G-FI-04, G-FI-14, G-FO-13 | run lessons | anchors exist on the new screens; no step presses Save, Pause, Resume or a payment action; lesson count stays 100 | contract + E2E |
| T-FE-250 | FE-09, FE-14 | navigation registry and device registry | compare with B.1 and G.1 | 153 pages; the new page classified; tabs not registered as pages | contract |
| T-FE-251 | FE-16, FE-17, FE-21 | any merchant role | search the DOM and call the platform endpoints | no gateway control anywhere; platform endpoints answer 403 | component + API |

### L.3 Unresolved inputs for frontend work
Dark and horizontal logo; licensed third-party marks; approval of the five-section structure for all eight roles and shortened copy; approved testimonials per role; fonts for documents; replacement artwork for three landing images that show Magic Link wording and for images showing dollar amounts (A.3.1); approved contact values for emails; owner approval of each inspected design; mobile classification approval; Kiswahili translations; which roles may request online payments and refunds (DEC-04, DEC-21). OD16 (Backend N.1): merchant or branch gateway exceptions (DEC-31); whether a second Super Administrator confirms gateway changes (DEC-32); any Citrus payable programme, fee bearer and tax (DEC-30, DEC-33) — the payout screens show "No payout program is enabled for your account" until then.

### L.4 Handoff
Each FE package starts when its BE dependency exposes the contract in a test environment (FE-21 needs SRV-BE-25 against a Wallet sandbox that publishes the catalogue and gateway-policy operations; FE-22 needs SRV-BE-26 and an enabled programme). Acceptance per package = its tests green + axe clean on changed pages in both themes + screenshot set (360/768/1280 × light/dark) stored under the repository's proof convention.

### L.5 Corrective review record (15 November 2026)

Review checks and where each is answered. They are not work packages.

| Check | Result | Where |
|---|---|---|
| QA-010 asset-by-asset inspection | CLOSED; every asset awaits owner approval; three landing images need replacement | A.3.1, J.1, J.2 |
| QA-014 route, lesson and permission matrix; full Guide content scope | CLOSED; final step wording is reviewed content | I.1 |
| QA-015 one navigation mapping for Get Started removal | CLOSED | B.1 |
| QA-019 brand asset register | CLOSED; dark logo and third-party marks missing | A.3.1 |
| QA-021 every changed screen specified | CLOSED | B.1, C.5.1, C.10.1, C.18.1, G.1, L.1.1 |
| QA-012 role scope presentation | CLOSED | C.10.1 (server rules in the Backend plan D.5) |

No test, build or browser automation was run to produce this file.

### L.6 Corrective review record (16 November 2026, OD16)

| Check (OD16 §6, §9) | Result | Where |
|---|---|---|
| Super Administrator page with two independent preferences, eligible choices only, six-step wizard, conflicts, history, one widget | CLOSED | C.23, T-FE-230…T-FE-241 |
| Merchants and staff choose methods only; no gateway control on any merchant surface | CLOSED | C.18, C.22, T-FE-242, T-FE-251 |
| Provider-confirmed settlement frequency kept apart from the Citrus-payable payout period | CLOSED | C.17, C.24, T-FE-243, T-FE-244 |
| Settlements and Citrus payables in separate tabs and totals | CLOSED | C.21, T-FE-247 |
| Guide: seven existing lessons updated; no new engine or lesson | CLOSED | I.1, T-FE-249 |
| One new page; registry 152 → 153; device classification | CLOSED | B, B.1, G.1, T-FE-250 |

No test, build, browser automation, provider call or Git command was run to produce this revision.
