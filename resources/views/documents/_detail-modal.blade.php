{{--
  Shared document detail dialog. Authorization decisions are supplied by the
  parent view; this partial only changes presentation and keeps route behavior.
  Opened via [data-open-modal="docModal-{id}"]; tabs keep data-doc-tab /
  data-doc-panel for the shared tab engine; closing uses [data-close-modal].
--}}
@php
  $currentFolder = $currentFolder ?? null;
  $folderScoped = $folderScoped ?? false;
  $documentMoveTargets = $documentMoveTargets ?? [];
  $canRevise = $canRevise ?? false;
  $canRestore = $canRestore ?? false;
  $personalMode = $personalMode ?? false;
  $personalPlacement = $personalPlacement ?? collect();
  $personalRoot = $personalRoot ?? null;
  $currentPersonalFolderId = $currentPersonalFolderId ?? null;
  $personalRootId = $personalRootId ?? $personalRoot?->id;
  $workflowReviewers = $workflowReviewers ?? collect();
  $committeeMemberReviewers = $committeeMemberReviewers ?? [];
  $workflowMeta = \App\Services\DocumentWorkflow::workflowContext($doc);
  $threeStageWorkflow = ($workflowMeta['workflow'] ?? null) === \App\Services\DocumentWorkflow::THREE_STAGE_WORKFLOW;
  $assignedReviewer = $threeStageWorkflow ? $workflowReviewers->get((int) ($workflowMeta['assigned_reviewer_id'] ?? 0)) : null;
  $simpleDetails = $prefix === 'member' && !auth()->user()->can('review', $doc) && !auth()->user()->can('decide', $doc);
@endphp
@php($friendlyType = match($doc->extension()) { 'pdf' => 'PDF document', 'doc','docx' => 'Word document', 'xls','xlsx','csv' => 'Spreadsheet', 'ppt','pptx' => 'Presentation', 'txt' => 'Text file', 'png','jpg','jpeg','webp' => 'Image', 'zip' => 'ZIP archive', default => 'File' })
<x-modal id="docModal-{{ $doc->id }}" size="large" :labelled-by="'docModal-'.$doc->id.'-title'" panel-class="document-modal-panel" body-class="document-modal-body" data-form-recovery-scope data-confirm-review="fields" data-confirm-record="{{ $doc->title }}">
    <div class="document-modal{{ $simpleDetails ? ' document-modal-simple' : '' }}" data-doc-tabs data-convenience-form>
      <header class="document-modal-head">
        <div class="document-file document-file-large" aria-hidden="true"><x-documents.file-icon :extension="$doc->extension()" /><span>{{ strtoupper($doc->extension()) }}</span></div>
        <div class="document-modal-titles">
          <h2 class="document-modal-title" id="docModal-{{ $doc->id }}-title">{{ $doc->title }}</h2>
          <p class="full-filename">{{ $doc->original_name }} · {{ $doc->formatted_size }}</p>
          <p><x-ui.status-badge :status="$doc->status ?? 'draft'" /></p>
        </div>
        <div class="document-modal-head-actions">
          <a class="btn btn-small btn-primary" href="{{ route($prefix.'.documents.download', $doc) }}"><x-icon name="download" />Download</a>
          <button type="button" class="uim-modal-close document-modal-close" data-close-modal aria-label="Close document details"><x-icon name="x" /></button>
        </div>
      </header>

      @if($doc->trashed())
        <div class="document-feedback-callout" role="status">
          <x-icon name="alert" />
          <div>
            <p><strong>Archived {{ $doc->deleted_at?->format('M j, Y') }}</strong></p>
            <p class="muted">{{ $doc->archive_reason ?: 'No archive reason was recorded.' }} File bytes, versions, shares, and history were retained.</p>
            @if($canRestore)
              <form method="POST" action="{{ route($prefix.'.documents.restore', $doc) }}" data-confirm
                data-confirm-title="Restore document?"
                data-confirm-message="The document becomes visible again. Revoked shares stay revoked; no access is recreated."
                data-confirm-action="Restore document">
                @csrf
                <button class="btn btn-small btn-outline" type="submit"><x-icon name="refresh" />Restore document</button>
              </form>
            @endif
          </div>
        </div>
      @endif

      @php($showSharing = ($prefix ?? null) === 'admin' || auth()->user()->can('share', $doc) || auth()->user()->can('revoke', $doc) || (auth()->user()->isMember() && auth()->user()->belongsToCommittee($doc->committee_key) && ! $doc->restricted))
      @unless($simpleDetails)
      <div class="document-modal-tabs" role="tablist" aria-label="Document information">
        <button type="button" role="tab" id="doc-{{ $doc->id }}-tab-details" aria-selected="true" aria-controls="doc-{{ $doc->id }}-details" data-doc-tab="details">Details</button>
        <button type="button" role="tab" id="doc-{{ $doc->id }}-tab-properties" aria-selected="false" aria-controls="doc-{{ $doc->id }}-properties" tabindex="-1" data-doc-tab="properties">Properties</button>
        @if($doc->versions->count() || $canRevise)
          <button type="button" role="tab" id="doc-{{ $doc->id }}-tab-versions" aria-selected="false" aria-controls="doc-{{ $doc->id }}-versions" tabindex="-1" data-doc-tab="versions">
            Versions
            @if($doc->versions->count())<span>{{ $doc->versions->count() }}</span>@endif
          </button>
        @endif
        @if($showSharing)
        <button type="button" role="tab" id="doc-{{ $doc->id }}-tab-sharing" aria-selected="false" aria-controls="doc-{{ $doc->id }}-sharing" tabindex="-1" data-doc-tab="sharing">
          Sharing
          @if($doc->shares->count())<span>{{ $doc->shares->count() }}</span>@endif
        </button>
        @endif
        @if($showActivity)
          <button type="button" role="tab" id="doc-{{ $doc->id }}-tab-activity" aria-selected="false" aria-controls="doc-{{ $doc->id }}-activity" tabindex="-1" data-doc-tab="activity">Activity</button>
        @endif
      </div>
      @endunless

      <x-document-info-section :document-id="$doc->id" name="details" title="Document details" :simple="$simpleDetails">
        <dl class="document-detail-grid">
          <div><dt>Committee</dt><dd><span class="document-committee">{{ $committeeAbbr[$doc->committee_key] ?? strtoupper($doc->committee_key) }}</span></dd></div>
          <div><dt>Folder</dt><dd>@if($doc->folder && auth()->user()->can('view', $doc->folder))<a href="{{ route($prefix.'.documents', ['folder' => $doc->folder_id]) }}">{{ $doc->folder->name }}</a>@elseif($doc->folder)<span class="muted">Restricted</span>@else<span class="muted">Unfiled legacy document</span>@endif</dd></div>
          <div><dt>Uploader</dt><dd class="document-detail-user">@if($doc->uploader)<x-avatar :user="$doc->uploader" size="sm" />@endif{{ $doc->uploaderName() }}</dd></div>
          <div><dt>Uploaded</dt><dd>{{ $doc->created_at->format('M j, Y') }} · {{ $doc->created_at->diffForHumans() }}</dd></div>
          <div><dt>File type</dt><dd>{{ $friendlyType }} · {{ strtoupper($doc->extension()) }}<br /><span class="muted document-mime" title="{{ $doc->mime_type }}">{{ $doc->mime_type }}</span></dd></div>
          <div><dt>Access</dt><dd>{{ $doc->restricted ? 'Restricted' : 'Standard committee access' }}</dd></div>
          <div><dt>Shared with</dt><dd>
            @php($activeShares = $doc->shares->filter->isActive())
            @if($activeShares->count())
              @foreach($activeShares as $activeShare)<button type="button" class="document-committee document-chip-jump" data-doc-goto="sharing" title="Show in Sharing tab">{{ $activeShare->recipient?->name ?? ($committeeAbbr[$activeShare->committee_key] ?? strtoupper((string) $activeShare->committee_key)) }}</button>@endforeach
            @else
              <span class="muted">Not shared</span>
            @endif
          </dd></div>
        </dl>
        <p class="document-workflow-note">Folder placement organizes this file; folder access does not grant access to the document. Document access is controlled separately in Sharing.</p>

        <details class="convenience-disclosure"><summary>Full filename and mobile download help</summary><p class="full-filename">{{ $doc->original_name }}</p><p>Download may open a preview. Some file types cannot preview in a browser; use Download to save the original file and open it with a compatible application. Keep private council files off shared devices.</p></details>

        @php($latestFeedback = $doc->relationLoaded('statusHistories') ? $doc->statusHistories->whereNotNull('feedback')->last() : null)
        @if($latestFeedback)
          <div class="document-feedback-callout"><x-icon name="info" /><div><p>“{{ $latestFeedback->feedback }}”</p><p class="muted">{{ $latestFeedback->actorName() }} · {{ $latestFeedback->created_at->diffForHumans() }}</p></div></div>
        @endif

        @php($me = auth()->user())
        @php($docStatus = $doc->status ?? 'draft')
        <div class="document-workflow">
          <h3>Approval workflow</h3>
          <p class="document-workflow-note">
            @if($prefix !== 'member')
              Administrative document actions remain available under the existing administrative workflow.
            @elseif(in_array($docStatus, ['draft', 'revision_required'], true))
              What happens next: an authorized Project Head submits the draft and assigns an active Committee Member to review it. A Facilitating Officer makes the final decision.
            @elseif($threeStageWorkflow)
              This document follows Project Head submission → assigned Committee Member review → Facilitating Officer decision.
            @else
              This existing or administrative record keeps its recorded Project Head review workflow.
            @endif
            Only approved documents can be shared.
          </p>
          @if($docStatus === 'draft' || $docStatus === 'revision_required')
            <p class="document-workflow-note">{{ $docStatus === 'draft' ? 'Current stage: draft. Members may upload drafts. The next responsible role is an authorized Project Head, who submits the document and chooses its Committee Member reviewer.' : 'Current stage: revision required. A reviewer asked for changes. The uploader can add a corrected version; an authorized Project Head then resubmits it and assigns an active Committee Member reviewer.' }}</p>
          @elseif($docStatus === 'pending_review')
            <p class="document-workflow-note">{{ $threeStageWorkflow ? 'Current stage: Committee Member review. Assigned reviewer: '.($assignedReviewer?->name ?? 'Unavailable').' — next responsible role: assigned Committee Member.' : 'Current stage: Project Head review for an existing or administrative workflow. The Project Head can forward it for approval or return it with feedback.' }}</p>
          @elseif($docStatus === 'pending_approval')
            <p class="document-workflow-note">Current stage: Facilitating Officer approval. The configured Facilitating Officer makes the final decision.</p>
          @elseif($docStatus === 'approved')
            <p class="document-workflow-note">Approved and shareable. Sharing never changes ownership.</p>
          @elseif($docStatus === 'rejected')
            <p class="document-workflow-note">Rejected and terminal. Create a new draft from this document to try again with fresh file bytes.</p>
          @endif
          @if($threeStageWorkflow)
            <p class="document-workflow-note">Assigned Committee Member reviewer: {{ $assignedReviewer?->name ?? 'No longer active or unavailable' }}.</p>
          @endif
          <div class="document-workflow-actions">
            @if($me->can('submit', $doc))
              @if($prefix === 'member' && empty($committeeMemberReviewers[$doc->id] ?? []))
                <p class="document-workflow-note" role="status">No eligible active Committee Member reviewer and separate Facilitating Officer are available. Ask the Adviser to review committee assignments.</p>
              @else
              <form method="POST" action="{{ route($prefix.'.documents.transitions', $doc) }}"
                data-confirm
                data-confirm-title="Submit for review?"
                data-confirm-message="The assigned Committee Member reviewer is notified. You can no longer edit the status until they act."
                data-confirm-action="Submit for review"
                data-confirm-variant="default">
                @csrf
                <input type="hidden" name="to_status" value="pending_review" />
                @if($prefix === 'member')
                  <div class="field">
                    <label for="reviewer-{{ $doc->id }}">Committee Member reviewer</label>
                    <select id="reviewer-{{ $doc->id }}" name="assigned_reviewer_id" required>
                      <option value="">Select an active Committee Member</option>
                      @foreach($committeeMemberReviewers[$doc->id] ?? [] as $reviewer)
                        <option value="{{ $reviewer['id'] }}">{{ $reviewer['name'] }}</option>
                      @endforeach
                    </select>
                  </div>
                  <button class="btn btn-small btn-primary" type="submit"><x-icon name="check" />{{ $docStatus === 'revision_required' ? 'Resubmit to Committee Member review' : 'Submit to Committee Member review' }}</button>
                @else
                  <button class="btn btn-small btn-primary" type="submit"><x-icon name="check" />{{ $docStatus === 'revision_required' ? 'Resubmit for review' : 'Submit for review' }}</button>
                @endif
              </form>
              @endif
            @endif
            @if($me->can('review', $doc))
              <form method="POST" action="{{ route($prefix.'.documents.transitions', $doc) }}"
                data-confirm
                data-confirm-title="Forward to Facilitating Officer?"
                data-confirm-message="A Facilitating Officer approver is notified."
                data-confirm-action="Forward for approval"
                data-confirm-variant="default">
                @csrf
                <input type="hidden" name="to_status" value="pending_approval" />
                <button class="btn btn-small btn-primary" type="submit"><x-icon name="check" />Forward for FO approval</button>
              </form>
              <form method="POST" action="{{ route($prefix.'.documents.transitions', $doc) }}" class="document-sharing-form"
                data-confirm
                data-confirm-title="Return for revision?"
                data-confirm-message="The uploader sees your feedback and can resubmit."
                data-confirm-action="Return for revision"
                data-confirm-variant="warning">
                @csrf
                <input type="hidden" name="to_status" value="revision_required" />
                <div class="field"><label for="ret-{{ $doc->id }}">Feedback (required)</label><textarea id="ret-{{ $doc->id }}" name="feedback" required minlength="3" maxlength="5000" placeholder="What must change before resubmission?"></textarea></div>
                <div class="document-form-actions"><button class="btn btn-small btn-outline" type="submit">Return for revision</button></div>
              </form>
            @endif
            @if($me->can('decide', $doc))
              <form method="POST" action="{{ route($prefix.'.documents.transitions', $doc) }}"
                data-confirm
                data-confirm-title="Approve document?"
                data-confirm-message="The document becomes shareable. The uploader is notified."
                data-confirm-action="Approve"
                data-confirm-variant="default">
                @csrf
                <input type="hidden" name="to_status" value="approved" />
                <button class="btn btn-small btn-primary" type="submit"><x-icon name="check" />Approve</button>
              </form>
              <form method="POST" action="{{ route($prefix.'.documents.transitions', $doc) }}" class="document-sharing-form"
                data-confirm
                data-confirm-title="Return to Committee Member review?"
                data-confirm-message="The document returns to the review stage with your feedback."
                data-confirm-action="Send back to review"
                data-confirm-variant="warning">
                @csrf
                <input type="hidden" name="to_status" value="pending_review" />
                <div class="field"><label for="back-{{ $doc->id }}">Feedback (required)</label><textarea id="back-{{ $doc->id }}" name="feedback" required minlength="3" maxlength="5000" placeholder="What should the reviewer reconsider?"></textarea></div>
                <div class="document-form-actions"><button class="btn btn-small btn-outline" type="submit">Return to Committee Member review</button></div>
              </form>
              <form method="POST" action="{{ route($prefix.'.documents.transitions', $doc) }}" class="document-sharing-form"
                data-confirm
                data-confirm-title="Reject document?"
                data-confirm-message="Rejection is terminal. The uploader can create a new draft from it."
                data-confirm-action="Reject document"
                data-confirm-variant="danger">
                @csrf
                <input type="hidden" name="to_status" value="rejected" />
                <div class="field"><label for="rej-{{ $doc->id }}">Reason (required)</label><textarea id="rej-{{ $doc->id }}" name="feedback" required minlength="3" maxlength="5000" placeholder="Why is this rejected?"></textarea></div>
                <div class="document-form-actions"><button class="btn btn-small btn-danger" type="submit">Reject</button></div>
              </form>
            @endif
            @if($me->can('copyFromRejected', $doc) && $prefix === 'member')
              <a class="btn btn-small btn-outline" href="{{ route('member.documents', ['tab' => 'draft', 'copy_from' => $doc->id, 'modal' => 'uploadModal']) }}"><x-icon name="plus" />New draft from this</a>
            @endif
          </div>
          @if($me->can('override', $doc))
            <details class="document-override">
              <summary>Adviser emergency override</summary>
              <form method="POST" action="{{ route($prefix.'.documents.transitions', $doc) }}" class="document-sharing-form"
                data-confirm
                data-confirm-title="Record an override?"
                data-confirm-message="Change this document from {{ str_replace('_', ' ', $doc->status) }} to the selected target state outside the normal sequence. Your reason will be recorded in history."
                data-confirm-action="Record override"
                data-confirm-variant="warning">
                @csrf
                <input type="hidden" name="override" value="1" />
                <div class="grid2">
                  <div class="field"><label for="ov-{{ $doc->id }}">Target state</label><select id="ov-{{ $doc->id }}" name="to_status" required><option value="">Select a state</option><option value="pending_review">Pending review</option><option value="pending_approval">Pending approval</option><option value="approved">Approved</option><option value="rejected">Rejected</option><option value="revision_required">Revision required</option><option value="draft">Draft</option></select></div>
                  <div class="field"><label for="ovr-{{ $doc->id }}">Reason (required)</label><input id="ovr-{{ $doc->id }}" type="text" name="feedback" required minlength="3" maxlength="5000" placeholder="Why is this override needed?" /></div>
                </div>
                <div class="document-form-actions"><button class="btn btn-small btn-outline" type="submit">Record override</button></div>
              </form>
            </details>
          @endif
        </div>

        @if($canEdit)
          @if($simpleDetails)<details class="document-info-disclosure"><summary>Edit document details</summary>@endif
          <form method="POST" action="{{ route($prefix.'.documents.update', $doc) }}" class="document-edit-form"
            @if($prefix === 'admin') data-confirm-if-changed="restricted" data-confirm-review="restriction" @endif
            data-confirm-title="Save document details?"
            data-confirm-message="The title and description are updated for everyone who can see this file."
            data-confirm-action="Save details"
            data-confirm-variant="default">
            @csrf
            @method('PUT')
            <div class="field">
              <label for="t-{{ $doc->id }}">Title</label>
              <input id="t-{{ $doc->id }}" type="text" name="title" value="{{ $doc->title }}" required maxlength="160" />
            </div>
            <div class="field">
              <label for="d-{{ $doc->id }}">Description</label>
              <textarea id="d-{{ $doc->id }}" name="description" maxlength="2000">{{ $doc->description }}</textarea>
            </div>
            @if($prefix === 'admin')
              <label for="r-{{ $doc->id }}" class="document-check">
                <input type="hidden" name="restricted" value="0" />
                <input id="r-{{ $doc->id }}" type="checkbox" name="restricted" value="1" {{ $doc->restricted ? 'checked' : '' }} />
                <span><strong>Restricted document</strong><small>Only administrators can send this file to another committee.</small></span>
              </label>
            @endif
            <div class="document-form-actions"><button class="btn btn-outline" type="submit">Save details</button></div>
          </form>
          @if($simpleDetails)</details>@endif
        @elseif($doc->description)
          <div class="document-description-block"><span>Description</span><p>{{ $doc->description }}</p></div>
        @endif

        @if($canEdit && $folderScoped && $currentFolder && $documentMoveTargets !== [])
          <details class="document-move">
            <summary>Move to another folder</summary>
            <form method="POST" action="{{ route($prefix.'.documents.move', $doc) }}"
              data-confirm
              data-confirm-title="Move document?"
              data-confirm-message="Only the folder pointer changes. Ownership, approval state, shares, file bytes and access rules stay exactly the same."
              data-confirm-action="Move document"
              data-confirm-variant="default">
              @csrf
              <input type="hidden" name="from_folder_id" value="{{ $doc->folder_id }}" />
              <input type="hidden" name="tab" value="{{ $tab ?? '' }}" />
              <div class="field">
                <label for="move-{{ $doc->id }}">Destination folder</label>
                <select id="move-{{ $doc->id }}" name="folder_id" required>
                  @foreach($documentMoveTargets as $target)
                    <option value="{{ $target->id }}">{{ $target->name }}</option>
                  @endforeach
                </select>
              </div>
              <p class="muted">A folder is organizational only. It never grants document access.</p>
              <div class="document-form-actions"><button class="btn btn-small btn-outline" type="submit">Move document</button></div>
            </form>
          </details>
        @endif

        @if($prefix === 'member' && $personalMode && $personalRoot)
          @if($currentPersonalFolderId && $currentPersonalFolderId !== $personalRootId && $personalPlacement->has($doc->id))
            <form method="POST" action="{{ route('member.documents.placements.destroy', $doc) }}">
              @csrf @method('DELETE')
              <input type="hidden" name="folder" value="{{ $currentPersonalFolderId }}" />
              <input type="hidden" name="tab" value="{{ $tab ?? '' }}" />
              <button class="btn btn-small btn-outline" type="submit">Remove from folder</button>
            </form>
          @elseif(!$personalPlacement->has($doc->id))
            <form method="POST" action="{{ route('member.documents.placements.store', $doc) }}">
              @csrf
              <input type="hidden" name="folder_id" value="{{ $currentPersonalFolderId ?? $personalRoot->id }}" />
              <input type="hidden" name="tab" value="{{ $tab ?? '' }}" />
              <button class="btn btn-small btn-outline" type="submit">Place in my folders</button>
            </form>
          @endif
        @endif

        @if($canDelete && ! $doc->trashed())
          <details class="document-danger">
            <summary>Archive</summary>
            <div>
              <p>Archiving hides this document from committees but keeps the file bytes, every version, shares, and audit history. An administrator can restore it later.</p>
              <form method="POST" action="{{ route($prefix.'.documents.destroy', $doc) }}"
                data-confirm
                data-confirm-title="Archive document?"
                data-confirm-message="Hide this document from committees. File bytes, versions, shares and history will be retained. An authorized administrator can restore it; revoked access will not be recreated."
                data-confirm-action="Archive document"
                data-confirm-variant="warning"
                data-confirm-pending="Archiving…">
                @csrf
                @method('DELETE')
                <x-actor-password />
                <div class="field"><label for="archive-reason-{{ $doc->id }}">Archive reason (optional)</label><input id="archive-reason-{{ $doc->id }}" type="text" name="archive_reason" maxlength="500" placeholder="Why is this being archived?" /></div>
                <button class="btn btn-small btn-danger" type="submit"><x-icon name="archive" />Archive document</button>
              </form>
            </div>
          </details>
        @endif
      </x-document-info-section>

      <x-document-info-section :document-id="$doc->id" name="properties" title="File properties" :simple="$simpleDetails" :initially-hidden="true">
        <dl class="document-detail-grid document-properties-grid">
          <div><dt>Type</dt><dd>{{ $friendlyType }} · {{ strtoupper($doc->extension()) }}</dd></div>
          <div><dt>Size</dt><dd>{{ $doc->formatted_size }}</dd></div>
          <div><dt>Committee</dt><dd>{{ $committeeAbbr[$doc->committee_key] ?? strtoupper($doc->committee_key) }}</dd></div>
          <div><dt>Owner</dt><dd>{{ $doc->uploaderName() }}</dd></div>
          <div><dt>Status</dt><dd>{{ ucfirst(str_replace('_', ' ', $doc->status ?? 'draft')) }}</dd></div>
          <div><dt>Version</dt><dd>{{ $doc->currentVersion?->version_number ?? 1 }}</dd></div>
          <div><dt>Location</dt><dd>{{ $doc->folder?->name ?? 'Unfiled' }}</dd></div>
          <div><dt>Created</dt><dd>{{ $doc->created_at->format('M j, Y') }}</dd></div>
        </dl>
      </x-document-info-section>

      @if($doc->versions->count() || $canRevise)
        <x-document-info-section :document-id="$doc->id" name="versions" title="Versions" :simple="$simpleDetails">
          <div class="document-version-head">
            <div>
              <h3>Current version</h3>
              <p>@if($doc->currentVersion)Version {{ $doc->currentVersion->version_number }} · {{ $doc->currentVersion->original_name }} · {{ $doc->currentVersion->approvalLabel() }}@else Legacy file · no separate current version record @endif</p>
              <p class="document-workflow-note">Each upload is stored separately. Approving a revision never changes the bytes, hash, or approval record of an earlier version.</p>
            </div>
          </div>
          <h3>Version history</h3>
          <ol class="ui-history document-version-list">
            @forelse($doc->versions as $version)
              <li class="document-version-row">
                <div>
                  <p>
                    <strong>Version {{ $version->version_number }}</strong>
                    <x-ui.status-badge :status="$version->isApproved() ? 'approved' : 'draft'" :label="$version->isApproved() ? 'Approved' : 'Not approved'" />
                    @if((int) $doc->currentVersion?->id === (int) $version->id)<span class="document-share-state is-active">Current</span>
                    @elseif($doc->currentVersion && $version->version_number < $doc->currentVersion->version_number)<span class="document-share-state">Previous</span>
                    @elseif(!$version->isApproved())<span class="document-share-state">Unapproved revision</span>@endif
                    @if($version->isApproved() && !$version->approved_by)<span class="document-share-state">Legacy approval</span>@endif
                  </p>
                  <p class="muted">{{ $version->original_name }} · {{ $version->formattedSize() }} · Uploaded by {{ $version->uploaderName() }} · {{ $version->created_at->format('M j, Y') }}</p>
                  @if($version->revision_note)<p class="muted">{{ $version->revision_note }}</p>@endif
                  @if($version->isApproved())
                    <p class="muted">Approved {{ $version->approved_at->format('M j, Y') }}@if($version->approverName()) by {{ $version->approverName() }}@else · approver not recorded for this legacy version @endif</p>
                  @endif
                </div>
                <div>
                  @if(auth()->user()->can('viewVersion', [$doc, $version]))
                    <a class="btn btn-small btn-outline" href="{{ route($prefix.'.documents.versions.download', [$doc, $version]) }}"><x-icon name="download" />Download v{{ $version->version_number }}</a>
                  @else
                    <span class="muted">Not available</span>
                  @endif
                </div>
              </li>
            @empty
              <li><x-ui.empty-state icon="inbox" title="No version history yet." variant="modal" size="sm" /></li>
            @endforelse
          </ol>

          @if($canRevise)
            <form method="POST" action="{{ route($prefix.'.documents.revisions.store', $doc) }}" enctype="multipart/form-data" class="document-sharing-form"
              data-confirm
              data-confirm-title="Upload a new revision?"
              data-confirm-message="The new file becomes a separate draft. The current approved version remains approved and downloadable until this revision is approved."
              data-confirm-action="Upload revision">
              @csrf
              <h5>Upload a controlled revision</h5>
              <p class="document-workflow-note">The new version starts as a draft and must go through review and approval. It is never approved automatically.</p>
              <div class="field">
                <label for="rev-file-{{ $doc->id }}">Replacement file</label>
                <input id="rev-file-{{ $doc->id }}" type="file" name="file" required accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.png,.jpg,.jpeg,.webp,.zip" />
                <p class="field-hint">Maximum {{ (int) round(config('documents.max_kb') / 1024) }} MB.</p>
              </div>
              <div class="field">
                <label for="rev-note-{{ $doc->id }}">Revision note (optional)</label>
                <textarea id="rev-note-{{ $doc->id }}" name="revision_note" maxlength="1000" placeholder="What changed in this version?"></textarea>
              </div>
              <div class="document-form-actions"><button class="btn btn-outline" type="submit"><x-icon name="upload" />Upload revision</button></div>
            </form>
          @endif
        </x-document-info-section>
      @endif

      @if($showSharing)
      @php($isApprovedDoc = ($doc->status ?? 'draft') === 'approved')
      @php($activeCommitteeShares = $doc->shares->filter(fn ($s) => $s->committee_key && $s->isActive())->map(fn ($s) => $s->committee_key)->all())
      @php($expiredCommitteeShares = $doc->shares->filter(fn ($s) => $s->committee_key && ! $s->isActive())->map(fn ($s) => $s->committee_key)->all())
      @php($revokedCommittees = $doc->relationLoaded('activities') ? $doc->activities->where('action', 'unshared')->map(fn ($a) => $a->meta['from'] ?? $a->meta['to'] ?? null)->filter()->unique()->values()->all() : [])
      @php($activeUserShares = $doc->shares->filter(fn ($s) => $s->isDirect() && $s->isActive())->map(fn ($s) => $s->recipient_user_id)->all())
      @php($expiredUserShares = $doc->shares->filter(fn ($s) => $s->isDirect() && ! $s->isActive())->map(fn ($s) => $s->recipient_user_id)->all())
      @php($revokedUsers = $doc->relationLoaded('activities') ? $doc->activities->where('action', 'unshared')->map(fn ($a) => $a->meta['to_user_id'] ?? null)->filter()->unique()->values()->all() : [])
      <x-document-info-section :document-id="$doc->id" name="sharing" title="Sharing and access" :simple="$simpleDetails">
        @if(! $isApprovedDoc)
          <x-ui.empty-state icon="lock" title="Sharing unlocks after approval." description="Move the document through review and approval first." variant="modal" size="sm">
            <x-slot:meta>Current status: <x-ui.status-badge :status="$doc->status ?? 'draft'" /></x-slot:meta>
          </x-ui.empty-state>
        @endif

        <div class="document-share-list">
          @forelse($doc->shares as $share)
            @php($shareActive = $share->isActive())
            @php($expiringSoon = $shareActive && $share->expires_at && $share->expires_at->isFuture() && $share->expires_at->lte(now()->addDay()))
            <div class="document-share-card{{ $expiringSoon ? ' is-warning' : '' }}{{ $shareActive ? '' : ' is-expired' }}">
              <div class="document-share-card-main">
                <span class="document-committee">{{ $share->recipient?->name ?? ($committeeAbbr[$share->committee_key] ?? strtoupper((string) $share->committee_key)) }}</span>
                <p class="muted">{{ $share->note ?: 'No note' }}</p>
                <p class="document-share-expiry">
                  @if($share->expires_at)
                    <x-ui.expiry :value="$share->expires_at" />@if($expiringSoon) · <span class="document-share-state is-expired">Expiring soon</span>@endif
                  @else
                    No expiry
                  @endif
                  @if(! $shareActive) · <span class="document-share-state is-expired">Expired</span>@endif
                </p>
              </div>
              @if($prefix === 'admin')
                <form method="POST" action="{{ $share->isDirect() ? route($prefix.'.documents.shares.user.destroy', [$doc, $share->recipient_user_id]) : route($prefix.'.documents.shares.destroy', [$doc, $share->committee_key]) }}"
                  data-confirm
                  data-confirm-title="Revoke document access?"
                  data-confirm-message="Revoke this recipient’s grant. This removes this grant, not the file or history. Any independently authorized access is unchanged."
                  data-confirm-record="{{ $doc->title }} / {{ $share->isDirect() ? ($share->recipient?->name ?? 'Direct recipient') : ($committeeAbbr[$share->committee_key] ?? $share->committee_key) }}"
                  data-confirm-action="Revoke access"
                  data-confirm-variant="danger">
                  @csrf
                  @method('DELETE')
                  <x-actor-password />
                  <button class="btn btn-small btn-danger" type="submit">Revoke</button>
                </form>
              @endif
            </div>
          @empty
            <x-ui.empty-state icon="share" title="Nothing is shared yet." description="Approved documents can be sent to committees or executive accounts below." variant="modal" size="sm" />
          @endforelse
        </div>

        @if($prefix === 'member' && auth()->user()->belongsToCommittee($doc->committee_key) && ! $doc->restricted)
          @if($isApprovedDoc)
          <form method="POST" action="{{ route('member.offers.store', $doc) }}" class="document-sharing-form"
            data-confirm
            data-confirm-title="Offer this document?"
            data-confirm-message="The target committee can accept or decline. Access is shared only on accept."
            data-confirm-action="Send offer"
            data-confirm-variant="default">
            @csrf
            <h5>Offer to a committee</h5>
            <p class="document-workflow-note">If the committee already has active access, the approval completes without a duplicate grant.</p>
            <div class="grid2">
              <div class="field"><label for="o-{{ $doc->id }}">Committee</label><select id="o-{{ $doc->id }}" name="to_committee_key" required><option value="">Select a committee</option>@foreach($shareOptions as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach</select></div>
              <div class="field"><label for="on-{{ $doc->id }}">Note (optional)</label><input id="on-{{ $doc->id }}" type="text" name="note" maxlength="500" placeholder="Why would they want this?" /></div>
            </div>
            <div class="document-form-actions"><button class="btn btn-outline" type="submit"><x-icon name="share" />Offer document</button></div>
          </form>
          @else
            <x-ui.empty-state icon="lock" title="Offers unlock after approval." variant="modal" size="sm">
              <x-slot:meta>Current status: <x-ui.status-badge :status="$doc->status ?? 'draft'" /></x-slot:meta>
            </x-ui.empty-state>
          @endif
        @endif

        @if($prefix === 'admin' && $isApprovedDoc && (count($shareOptions) > 0 || $executives->count() > 0))
          <form method="POST" action="{{ route($prefix.'.documents.shares.store', $doc) }}" class="document-sharing-form" data-require-selection
            data-confirm
            data-confirm-title="Share document?" data-confirm-default-expiry="{{ config('documents.share_expiry_days', 7) }} days from server processing time (UTC); exact expiry is shown after saving"
            data-confirm-message="Recipients can view and download, but cannot re-share, edit, or delete."
            data-confirm-action="Share document"
            data-confirm-variant="default">
            @csrf
            <h5>Send to authorized recipients</h5>
            @if(count($shareOptions) > 0)<p class="field-hint">Committees</p><div class="document-committee-options">
              @foreach($shareOptions as $id => $label)
                @php($shareState = in_array($id, $activeCommitteeShares, true) ? 'active' : (in_array($id, $expiredCommitteeShares, true) ? 'expired' : (in_array($id, $revokedCommittees, true) ? 'revoked' : 'available')))
                <label @if($shareState === 'active') class="is-disabled" title="Already has access" @endif><input type="checkbox" name="committees[]" value="{{ $id }}" @if($shareState === 'active') disabled @endif /><span>{{ $label }}
                  @if($shareState === 'active') <span class="document-share-state is-active">· Already has access</span>
                  @elseif($shareState === 'expired') <span class="document-share-state is-expired">· Expired — resend</span>
                  @elseif($shareState === 'revoked') <span class="document-share-state">· Revoked — can resend</span>
                  @else <span class="document-share-state is-available">· Available</span>
                  @endif</span></label>
              @endforeach
            </div>@endif
            @if($executives->count() > 0)<p class="field-hint">Executive accounts</p><div class="document-committee-options">
              @foreach($executives as $executive)
                @php($userState = in_array($executive->id, $activeUserShares, true) ? 'active' : (in_array($executive->id, $expiredUserShares, true) ? 'expired' : (in_array($executive->id, $revokedUsers, true) ? 'revoked' : 'available')))
                <label @if($userState === 'active') class="is-disabled" title="Already has access" @endif><input type="checkbox" name="users[]" value="{{ $executive->id }}" @if($userState === 'active') disabled @endif /><span>{{ $executive->name }} ({{ $executive->administrativeTitle() }})
                  @if($userState === 'active') <span class="document-share-state is-active">· Already has access</span>
                  @elseif($userState === 'expired') <span class="document-share-state is-expired">· Expired — resend</span>
                  @elseif($userState === 'revoked') <span class="document-share-state">· Revoked — can resend</span>
                  @else <span class="document-share-state is-available">· Available</span>
                  @endif</span></label>
              @endforeach
            </div>@endif
            <div class="field"><label for="n-{{ $doc->id }}">Note (optional)</label><input id="n-{{ $doc->id }}" type="text" name="note" maxlength="500" placeholder="Why is this relevant to them?" /><p class="field-hint">Shown to recipients alongside the share.</p></div>
            <div class="grid2">
              <div class="field"><label for="e-{{ $doc->id }}">Expiry date</label><input id="e-{{ $doc->id }}" type="date" name="expires_at" min="{{ now()->addDay()->format('Y-m-d') }}" /><p class="field-hint">Defaults to seven days.</p></div>
              <label for="ne-{{ $doc->id }}" class="document-check document-check-compact"><input id="ne-{{ $doc->id }}" type="checkbox" name="no_expiry" value="1" /><span><strong>No expiry</strong><small>Keep access active until revoked.</small></span></label>
            </div>
            <div class="document-form-actions is-sticky"><button class="btn btn-primary" type="submit"><x-icon name="share" />Send document</button></div>
          </form>
        @endif
      </x-document-info-section>
      @endif

      @if($showActivity)
        <x-document-info-section :document-id="$doc->id" name="activity" title="Activity and approval history" :simple="$simpleDetails">
          <ol class="ui-history">
            @if($doc->relationLoaded('statusHistories') && $doc->statusHistories->count())
              @foreach($doc->statusHistories as $history)
                <x-ui.history-entry :title="($history->from_status ? ucfirst(str_replace('_', ' ', $history->from_status)).' → ' : '').ucfirst(str_replace('_', ' ', $history->to_status)).($history->is_override ? ' (override)' : '')" :time="$history->created_at->diffForHumans()" :actor="'By '.$history->actorName()" :note="$history->feedback" />
              @endforeach
            @endif
            @forelse($doc->activities as $act)
              <x-ui.history-entry
                :title="ucfirst($act->action)"
                :time="$act->created_at->diffForHumans()"
                :actor="'By '.$act->actorName().($act->action === 'shared' && !empty($act->meta['to']) ? ' · To '.($committeeAbbr[$act->meta['to']] ?? strtoupper($act->meta['to'])) : '')"
                :note="$act->action === 'moved' ? 'From '.($act->meta['from_folder_name'] ?? 'committee root').' to '.($act->meta['to_folder_name'] ?? 'the selected folder').'. Ownership, status and sharing unchanged.' : null" />
            @empty
              @unless($doc->relationLoaded('statusHistories') && $doc->statusHistories->count())
                <li><x-ui.empty-state icon="inbox" title="No activity recorded." variant="modal" size="sm" /></li>
              @endunless
            @endforelse
          </ol>
        </x-document-info-section>
      @endif
    </div>
</x-modal>
