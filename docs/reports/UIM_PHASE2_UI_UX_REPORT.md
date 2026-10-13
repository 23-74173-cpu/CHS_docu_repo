# UIM Phase 2 UI/UX Report

**Date:** 2026-10-13
**Scope:** Member administration, image-upload consistency, navigation clarity, public directory visibility, and responsive/accessibility verification.

## Changed Files

- `app/Http/Controllers/Admin/MemberAccountController.php`
- `config/committees.php`
- `config/landing.php`
- `public/js/pages/image-picker.js`
- `resources/views/admin/_assignment-row.blade.php`
- `resources/views/admin/member-modal.blade.php`
- `resources/views/components/image-picker.blade.php`
- `resources/views/layouts/admin.blade.php`
- `resources/views/layouts/base.blade.php`
- `resources/views/layouts/member.blade.php`
- `resources/views/uim-alternative.blade.php`
- `tests/Feature/LazyLoadingTest.php`
- `tests/Feature/MemberAccountsTest.php`
- `tests/Feature/ProfilePhotoTest.php`
- `tests/Feature/PublishingTest.php`
- `tests/Feature/SidebarShellTest.php`

## Before / After

### Member editor

Before:

- Name, email, assignments, photo, and password controls were presented as one loose form.
- Assignment positions used free-text inputs.
- Existing custom positions had no controlled “Other” representation.
- The photo used a separate raw file input from the shared image-picker experience.
- Delete was visually close to the normal save controls.

After:

- The modal is divided into Identity, Access scope, Profile, and Security sections.
- Assignment rows are consistent responsive cards with committee, position preset, custom position, and remove controls.
- Recognized positions are `Member`, `Officer`, `Auditor`, `Facilitating Officer`, `Secretary General`, and `Secretariat`, plus `Other`.
- Selecting `Other` reveals and enables a custom position field.
- Existing recognized values select their preset; existing custom values select `Other` and restore the custom text.
- Multiple active assignments remain supported and are normalized server-side.
- The shared progressive image-picker preview is embedded in the member form without nested forms.
- Save and Cancel remain together; Delete Account is isolated in a danger section.

Position text is display/workflow data only. No authorization rule derives administrative access from it.

### Image uploads

- The member editor now uses the shared picker preview, status, validation feedback, and clear-selection control.
- The native file input remains available without JavaScript.
- Existing CMS and member-profile picker behavior remains intact.
- Portrait previews retain the existing 3:4 treatment; square photos remain recommended for member/profile images.
- Existing server-side type, MIME, and size validation and storage behavior are unchanged.

### Navigation

- Member and admin sidebars now use the exact client label `Submissions`.
- Documents, Requests, and Submissions remain separate navigation destinations.
- Profile remains under the account/profile area; public-site access remains explicitly labeled `View public site`.
- No route or authorization behavior was changed.

### Public directory

- Added `config('landing.show_directory')`, defaulting to `false`.
- The `Discover other committees` section is hidden without deleting its Blade/JavaScript implementation or CMS data.
- Setting the flag to `true` restores the existing directory section.
- Operational committee behavior is unchanged.

## Tests

- Focused Phase 2 and Phase 1 relevant suites: 60 passed, 2 skipped, 399 assertions.
- Full PHPUnit suite: 257 passed, 2 skipped, 1,439 assertions.
- Added coverage for:
  - controlled position presets and custom `Other` persistence;
  - existing custom and recognized position restoration;
  - multiple assignments and non-admin privilege preservation;
  - invalid admin and member profile-photo uploads;
  - shared member image-picker markup;
  - exact `Submissions` navigation label;
  - reversible directory visibility.
- Laravel Pint: passed.
- Vite production build: passed.

The Vite build still reports the existing optional `fontaine` warning for optimized font fallbacks. It does not fail the build.

## Browser Verification

The guarded isolated browser harness passed at:

- `320px`
- `375px`
- `430px`
- `768px`
- `1024px`
- `1440px`

Verified behavior:

- Modal opens and scrolls on narrow screens.
- `Escape` closes the modal.
- Position `Other` reveals its custom input.
- Image selection produces a live preview.
- No uncontained horizontal overflow was detected.
- Existing off-canvas sidebar and contained table scrolling were treated as intentional overflow containers.
- `Submissions` is present in admin navigation.
- The directory toggle is absent when the feature flag is off.

## Unresolved Issues

- Browser verification covered client-side preview and interaction, while server-side upload persistence and validation are covered by PHPUnit; a full browser submit/remove flow would require additional fixture coordination.
- No new image dimensions rule was introduced because existing server validation and storage behavior were explicitly preserved.
- Existing navigation links intentionally open the public site in a new tab; no route behavior was changed.

## Security Considerations

- Member routes remain protected by existing authentication, role middleware, and active-session checks.
- Admin member editing remains protected by `manageMembers` authorization and continues to reject administrator accounts.
- Position labels cannot create admin roles or privileges.
- Assignment committee keys remain allowlisted by `UimContent::knownCommitteeIds()`.
- Uploads continue through existing server-side validation, generated storage paths, and existing storage disks.
- No database migrations, account types, public request forms, approval rules, or document visibility rules were introduced.
- The directory flag changes presentation only; it does not delete or expose additional data.
