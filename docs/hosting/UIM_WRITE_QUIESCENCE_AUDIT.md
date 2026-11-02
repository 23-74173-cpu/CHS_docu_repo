# UIM — Write Quiescence Source Inventory

Generated: 2026-11-01

**Scope:** Static source inventory only. No runtime drain verified.

**Verdict:** PARTIAL — production backup not authorized.

## Queued jobs

- `app/Jobs/SendGuestAcknowledgement.php:10` — `use Illuminate\Contracts\Queue\ShouldQueue;`
- `app/Jobs/SendGuestAcknowledgement.php:17` — `class SendGuestAcknowledgement implements ShouldBeEncrypted, ShouldQueue`
- `app/Jobs/SendGuestAcknowledgement.php:34` — `DB::transaction(function (): void {`
- `app/Jobs/SendGuestAcknowledgement.php:44` — `$request->update(['ack_sent_at' => now(), 'delivered_at' => now()]);`
- `app/Jobs/SendGuestAcknowledgement.php:54` — `DB::transaction(function (): void {`
- `app/Jobs/SendGuestAcknowledgement.php:59` — `$request->update(['ack_token_hash' => null]);`
- `app/Jobs/SendGuestDelivery.php:11` — `use Illuminate\Contracts\Queue\ShouldQueue;`
- `app/Jobs/SendGuestDelivery.php:18` — `class SendGuestDelivery implements ShouldBeEncrypted, ShouldQueue`
- `app/Jobs/SendGuestDelivery.php:34` — `$claimed = DB::transaction(function (): bool {`
- `app/Jobs/SendGuestDelivery.php:39` — `$attempt->update(['status' => 'sending', 'started_at' => now()]);`
- `app/Jobs/SendGuestDelivery.php:53` — `$ackToken = DB::transaction(function () use ($deliveries, $grant): string {`
- `app/Jobs/SendGuestDelivery.php:61` — `DB::transaction(function () use ($attempt, $grant, $ackToken, $deliveries): void {`
- `app/Jobs/SendGuestDelivery.php:67` — `$attempt->update(['status' => 'sent', 'sent_at' => now()]);`
- `app/Jobs/SendGuestDelivery.php:68` — `$request->update(['delivered_at' => now(), 'ack_sent_at' => now()]);`
- `app/Jobs/SendGuestDelivery.php:78` — `DB::transaction(function (): void {`
- `app/Jobs/SendGuestDelivery.php:87` — `$attempt->update(['status' => 'failed', 'failed_at' => now(),`
- `app/Notifications/AdminSendReceived.php:7` — `use Illuminate\Contracts\Queue\ShouldQueue;`
- `app/Notifications/AdminSendReceived.php:11` — `class AdminSendReceived extends Notification implements ShouldQueue`
- `app/Notifications/CommitteeRequestUpdated.php:7` — `use Illuminate\Contracts\Queue\ShouldQueue;`
- `app/Notifications/CommitteeRequestUpdated.php:10` — `class CommitteeRequestUpdated extends Notification implements ShouldQueue`
- `app/Notifications/DocumentWorkflowUpdated.php:7` — `use Illuminate\Contracts\Queue\ShouldQueue;`
- `app/Notifications/DocumentWorkflowUpdated.php:10` — `class DocumentWorkflowUpdated extends Notification implements ShouldQueue`
- `app/Notifications/GuestRequestUpdated.php:6` — `use Illuminate\Contracts\Queue\ShouldQueue;`
- `app/Notifications/GuestRequestUpdated.php:9` — `class GuestRequestUpdated extends Notification implements ShouldQueue`
- `app/Notifications/OfferReceived.php:6` — `use Illuminate\Contracts\Queue\ShouldQueue;`
- `app/Notifications/OfferReceived.php:14` — `class OfferReceived extends Notification implements ShouldQueue`
- `app/Notifications/RequestDecided.php:6` — `use Illuminate\Contracts\Queue\ShouldQueue;`
- `app/Notifications/RequestDecided.php:13` — `class RequestDecided extends Notification implements ShouldQueue`
- `app/Notifications/RequestReceived.php:6` — `use Illuminate\Contracts\Queue\ShouldQueue;`
- `app/Notifications/RequestReceived.php:13` — `class RequestReceived extends Notification implements ShouldQueue`
- `app/Notifications/ShareExpiring.php:7` — `use Illuminate\Contracts\Queue\ShouldQueue;`
- `app/Notifications/ShareExpiring.php:14` — `class ShareExpiring extends Notification implements ShouldQueue`
- `app/Mail/CommitteeRequestDecisionMail.php:6` — `use Illuminate\Contracts\Queue\ShouldQueue;`
- `app/Mail/CommitteeRequestDecisionMail.php:13` — `class CommitteeRequestDecisionMail extends Mailable implements ShouldQueue`
- `app/Mail/ContactMessage.php:6` — `use Illuminate\Contracts\Queue\ShouldQueue;`
- `app/Mail/ContactMessage.php:14` — `class ContactMessage extends Mailable implements ShouldQueue`
- `app/Mail/GuestStatusMail.php:6` — `use Illuminate\Contracts\Queue\ShouldQueue;`
- `app/Mail/GuestStatusMail.php:13` — `class GuestStatusMail extends Mailable implements ShouldQueue`
- `app/Mail/GuestTrackingNumberAssignedMail.php:6` — `use Illuminate\Contracts\Queue\ShouldQueue;`
- `app/Mail/GuestTrackingNumberAssignedMail.php:13` — `class GuestTrackingNumberAssignedMail extends Mailable implements ShouldQueue`

## Scheduled tasks

- `routes/console.php:15` — `Schedule::command('shares:expire')->daily()->withoutOverlapping()->onOneServer();`
- `routes/console.php:16` — `Schedule::command('guest-deliveries:expire')->hourly()->withoutOverlapping()->onOneServer();`
- `app/Console/Commands/DemoRemove.php:60` — `DB::transaction(function () use ($manifest): void {`
- `app/Console/Commands/DemoRemove.php:65` — `$model = fn (string $class, string $table): int => $class::whereKey($ids($table))->delete();`
- `app/Console/Commands/DemoRemove.php:90` — `->delete();`
- `app/Console/Commands/DemoRemove.php:92` — `DB::table('notifications')->whereJsonContains('data->committee_request_id', $requestId)->delete();`
- `app/Console/Commands/DemoRemove.php:95` — `DB::table('notifications')->whereJsonContains('data->guest_request_id', $requestId)->delete();`
- `app/Console/Commands/DemoRemove.php:104` — `Storage::disk('documents')->delete($file);`
- `app/Console/Commands/ExpireGuestDeliveries.php:20` — `DB::transaction(function () use ($grant): void {`
- `app/Console/Commands/ExpireGuestDeliveries.php:26` — `$grant->update(['expired_at' => now()]);`
- `app/Console/Commands/ExpireGuestDeliveries.php:33` — `DB::transaction(function () use ($request): void {`
- `app/Console/Commands/ExpireGuestDeliveries.php:38` — `$request->update(['ack_token_hash' => null]);`
- `app/Console/Commands/ExpireShares.php:37` — `DB::transaction(function () use ($share, &$reminded): void {`
- `app/Console/Commands/ExpireShares.php:81` — `DB::transaction(function () use ($share, &$expired): void {`
- `app/Console/Commands/PruneDocumentOrphans.php:125` — `$disk->delete($path);`

## Filesystem mutations

- `app/Services/CommitteeContext.php:21` — `$request->session()->put(self::SESSION_KEY, $fallback);`
- `app/Services/CommitteeContext.php:29` — `$request->session()->put(self::SESSION_KEY, $committeeKey);`
- `app/Services/CommitteeImports.php:78` — `Storage::disk('documents')->delete($path);`
- `app/Services/CommitteeImports.php:136` — `if (! Storage::disk('documents')->put($path, $bytes)) {`
- `app/Services/CommitteeRequests.php:71` — `$path = $attachment->store('committee-requests', 'documents');`
- `app/Services/CommitteeRequests.php:103` — `Storage::disk('documents')->delete($storedPath);`
- `app/Services/DocumentVersions.php:102` — `$stored = $file->storeAs('', (string) Str::uuid().'.'.strtolower($file->getClientOriginalExtension()), 'documents');`
- `app/Services/DocumentVersions.php:168` — `Storage::disk('documents')->delete($stored);`
- `app/Services/DocumentVersions.php:291` — `$locked->delete();`
- `app/Services/DocumentWorkflow.php:57` — `$stored = $file->storeAs('', (string) Str::uuid().'.'.strtolower($file->getClientOriginalExtension()), 'documents');`
- `app/Services/DocumentWorkflow.php:71` — `Storage::disk('documents')->delete($stored);`
- `app/Services/FolderService.php:293` — `FolderPlacement::query()->whereKey($placements->pluck('id'))->delete();`
- `app/Services/FolderService.php:303` — `$folder->delete();`
- `app/Services/FolderService.php:453` — `$placement->delete();`
- `app/Services/FolderService.php:583` — `$grant->delete();`
- `app/Services/GuestImports.php:68` — `if (! Storage::disk('documents')->put($path, $bytes)) {`
- `app/Services/GuestImports.php:83` — `Storage::disk('documents')->delete($path);`
- `app/Services/PortraitCrop.php:119` — `Storage::disk('public')->delete($saved);`
- `app/Services/UimContent.php:515` — `Storage::disk('public')->delete($relative);`
- `app/Http/Controllers/Admin/DocumentController.php:415` — `$doc->shares()->where('committee_key', $committee)->firstOrFail()->delete();`
- `app/Http/Controllers/Admin/DocumentController.php:432` — `$doc->shares()->where('recipient_user_id', $user->id)->firstOrFail()->delete();`
- `app/Http/Controllers/Admin/ImageController.php:36` — `$request->file('image')->store(UimContent::IMAGE_DIR.'/originals', 'public');`
- `app/Http/Controllers/Admin/ImageController.php:44` — `$stored = $request->file('image')->store(UimContent::IMAGE_DIR, 'public');`
- `app/Http/Controllers/Admin/MemberAccountController.php:111` — `$stored = $request->file('photo')->store(UimContent::IMAGE_DIR.'/profiles', 'public');`
- `app/Http/Controllers/Admin/MemberAccountController.php:158` — `$stored = $request->file('photo')->store(UimContent::IMAGE_DIR.'/profiles', 'public');`
- `app/Http/Controllers/Admin/MemberAccountController.php:185` — `$member->folderPlacements()->delete();`
- `app/Http/Controllers/Admin/MemberAccountController.php:186` — `FolderActivity::query()->whereIn('folder_id', $personalFolderIds)->delete();`
- `app/Http/Controllers/Admin/MemberAccountController.php:187` — `FolderGrant::query()->whereIn('folder_id', $personalFolderIds)->delete();`
- `app/Http/Controllers/Admin/MemberAccountController.php:194` — `Folder::query()->whereKey($folderId)->delete();`
- `app/Http/Controllers/Admin/MemberAccountController.php:198` — `$member->delete();`
- `app/Http/Controllers/Admin/MemberAccountController.php:207` — `Storage::disk('public')->delete(UimContent::IMAGE_DIR.'/'.basename($member->photo_path));`
- `app/Http/Controllers/Auth/LoginController.php:28` — `$request->session()->put('url.intended', $redirect);`
- `app/Http/Controllers/FolderController.php:89` — `->delete();`
- `app/Http/Controllers/Member/ProfileController.php:57` — `$stored = $request->file('photo')->store(UimContent::IMAGE_DIR.'/profiles', 'public');`
- `app/Http/Controllers/Member/ProfileController.php:95` — `Storage::disk('public')->delete(UimContent::IMAGE_DIR.'/'.basename($user->photo_path));`

## Potential GET-side effects

- `app/Http/Controllers/Admin/AdministratorController.php:67` — `$administrator->update([`
- `app/Http/Controllers/Admin/DocumentController.php:247` — `$doc->update($request->only(['title', 'description']));`
- `app/Http/Controllers/Admin/DocumentController.php:251` — `$doc->save();`
- `app/Http/Controllers/Admin/DocumentController.php:280` — `DocumentActivity::create([`
- `app/Http/Controllers/Admin/DocumentController.php:363` — `$counts = DB::transaction(function () use ($doc, $targets, $executives, $request, $expiresAt): array {`
- `app/Http/Controllers/Admin/DocumentController.php:375` — `DocumentActivity::create([`
- `app/Http/Controllers/Admin/DocumentController.php:394` — `DocumentActivity::create([`
- `app/Http/Controllers/Admin/DocumentController.php:417` — `DocumentActivity::create([`
- `app/Http/Controllers/Admin/DocumentController.php:434` — `DocumentActivity::create([`
- `app/Http/Controllers/Admin/DocumentController.php:457` — `$share->save();`
- `app/Http/Controllers/Admin/MemberAccountController.php:100` — `$user = User::create([`
- `app/Http/Controllers/Admin/MemberAccountController.php:113` — `$user->save();`
- `app/Http/Controllers/Admin/MemberAccountController.php:164` — `DB::transaction(function () use ($member, $assignments, $request): void {`
- `app/Http/Controllers/Admin/MemberAccountController.php:165` — `$member->save();`
- `app/Http/Controllers/Admin/MemberAccountController.php:178` — `DB::transaction(function () use ($member): void {`
- `app/Http/Controllers/Admin/MemberAccountController.php:188` — `$member->personalFolders()->whereNull('parent_id')->update(['parent_id' => null]);`
- `app/Http/Controllers/Admin/MemberAccountController.php:252` — `$member->committeeAssignments()->update(['active' => false]);`
- `app/Http/Controllers/Auth/GoogleController.php:111` — `$user->save();`
- `app/Http/Controllers/FolderController.php:101` — `$folder = FolderService::create($request->user(), $parent, (string) $request->input('name'));`
- `app/Http/Controllers/GuestDownloadController.php:20` — `$record = DB::transaction(function () use ($request, $grant, $seed): GuestDeliveryGrant {`
- `app/Http/Controllers/Member/CommitteeRequestController.php:88` — `$created = CommitteeRequests::create($request->user(), $request);`
- `app/Http/Controllers/Member/DocumentController.php:470` — `$doc->update($request->only(['title', 'description']));`
- `app/Http/Controllers/Member/DocumentController.php:492` — `DocumentActivity::create([`
- `app/Http/Controllers/Member/ProfileController.php:43` — `$user->update($data);`
- `app/Http/Controllers/Member/ProfileController.php:59` — `$user->save();`
- `app/Http/Controllers/Member/ProfileController.php:70` — `$user->save();`
- `app/Http/Controllers/Member/ProfileController.php:87` — `$user->save();`

## Required operational controls

- Block new requests at the external entry point.
- Drain active web requests before backup.
- Stop scheduler and prevent new scheduled tasks.
- Allow active queue jobs to finish, then verify workers stopped.
- Exclude independent CLI processes and other writers.
- Preserve MySQL availability during the database export.
- Capture the database and persistent files under one verified write-free window.
- Record the original service states and restore them safely.
- Verify failure recovery before enabling live backups.

## Current limitations

- HTTP middleware blocks unsafe HTTP methods only.
- GET handlers and session activity may still write.
- Stopping a container does not prove application-level job completion.
- The existing production coordinator is dry-run only.
- No live UIM application consistency test has been completed.
