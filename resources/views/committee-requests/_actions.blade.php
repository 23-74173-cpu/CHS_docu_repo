@php
  $canAssignReviewer = auth()->user()->can('assignReviewer', $req);
  $canSubmitForReview = $prefix === 'member' && auth()->user()->can('submitForReview', $req);
  $canStartReview = auth()->user()->can('startReview', $req);
  $canCompleteReview = auth()->user()->can('completeReview', $req);
  $canApprove = auth()->user()->can('approve', $req);
  $canDecline = auth()->user()->can('decline', $req);
  $canClarify = auth()->user()->can('requestClarification', $req);
  $reviewerChoices = collect($committeeMemberReviewerOptions[$req->committee_key] ?? [])
    ->reject(fn ($reviewer): bool => in_array((int) $reviewer['id'], [(int) $req->created_by, (int) auth()->id()], true))
    ->filter(function ($reviewer) use ($req, $approverOptions): bool {
      $excluded = [(int) $req->created_by, (int) auth()->id(), (int) $reviewer['id']];

      return collect($approverOptions[$req->committee_key] ?? [])
        ->contains(fn ($approver): bool => ! in_array((int) $approver['id'], $excluded, true));
    })
    ->values();
@endphp
<section class="cr-section cr-actions" aria-labelledby="{{ $modalId }}-actions">
  <div class="cr-section-heading"><h3 id="{{ $modalId }}-actions">{{ ($workspaceActions ?? false) ? 'Workflow actions' : 'Review actions' }}</h3><p>Actions reflect your current permissions. Every change is checked again on the server.</p></div>
  <div class="cr-action-grid">
    @if($canSubmitForReview)
      @if($reviewerChoices->isEmpty())
        <p class="cr-readonly">No active Committee Member reviewer with a separate eligible Facilitating Officer is available for this request.</p>
      @else
      <form method="POST" action="{{ route('member.committee-requests.submit', $req) }}" class="request-workflow-form" data-confirm data-confirm-title="Submit to Committee Member review?" data-confirm-message="This Project Head submission assigns one active Committee Member to review the request. A separate Facilitating Officer will make the final decision." data-confirm-action="Submit for review">
        @csrf
        <label for="{{ $modalId }}-reviewer">Assigned Committee Member reviewer</label>
        <select id="{{ $modalId }}-reviewer" name="assigned_reviewer_id" required>
          <option value="">Select an active Committee Member</option>
          @foreach($reviewerChoices as $reviewer)
            <option value="{{ $reviewer['id'] }}">{{ $reviewer['name'] }}</option>
          @endforeach
        </select>
        <button class="btn btn-primary" type="submit">Submit request for review</button>
      </form>
      @endif
    @endif
    @if($canStartReview)
      <form method="POST" action="{{ route($prefix.'.committee-requests.claim', $req) }}" class="request-workflow-form" data-confirm data-confirm-title="Start Project Head review?" data-confirm-message="This assigns the review to you. It does not approve the request." data-confirm-action="Start review">
        @csrf
        <p>Claim this submission to check completeness and eligibility.</p>
        <button class="btn btn-primary" type="submit">Claim and start review</button>
      </form>
    @endif
    @if($canCompleteReview)
      <form method="POST" action="{{ route($prefix.'.committee-requests.review.complete', $req) }}" class="request-workflow-form" data-confirm data-confirm-title="Complete {{ $req->isInStage(\App\Models\CommitteeRequest::STAGE_COMMITTEE_REVIEW) ? 'Committee Member' : 'Project Head' }} review?" data-confirm-message="The selected Facilitating Officer will receive this request for the final decision." data-confirm-action="Complete review">
        @csrf
        <label for="{{ $modalId }}-approver">Final approver</label>
        <select id="{{ $modalId }}-approver" name="approval_assignee_id" required>
          <option value="">Select a Facilitating Officer</option>
          @foreach($approverOptions[$req->committee_key] ?? [] as $approver)
            @continue(in_array((int) $approver['id'], [(int) $req->created_by, (int) $req->reviewed_by, (int) $req->projectHeadSubmitterId(), (int) auth()->id()], true))
            <option value="{{ $approver['id'] }}">{{ $approver['name'] }} · {{ $approver['position'] }}</option>
          @endforeach
        </select>
        <label for="{{ $modalId }}-review-note">Review handoff note</label>
        <textarea id="{{ $modalId }}-review-note" name="review_note" rows="3" maxlength="5000" required placeholder="Record completeness and eligibility findings"></textarea>
        <label for="{{ $modalId }}-recommendation">Non-binding recommendation</label>
        <select id="{{ $modalId }}-recommendation" name="recommendation"><option value="">No recommendation</option><option value="approve">Recommend approval</option><option value="decline">Recommend decline</option></select>
        <button class="btn btn-primary" type="submit">Complete review</button>
      </form>
    @endif
    @if($canApprove || $canDecline)
      <form method="POST" action="{{ route($prefix.'.committee-requests.decide', $req) }}" class="request-workflow-form" data-confirm data-confirm-review="decision" data-confirm-title="Record final decision?" data-confirm-message="This records your decision and notifies the requester. Review supporting files first." data-confirm-action="Record decision">
        @csrf
        <label for="{{ $modalId }}-decision">Final decision</label>
        <select id="{{ $modalId }}-decision" name="status" required>
          <option value="">Select decision</option>
          @if($canApprove)<option value="approved">Approve</option>@endif
          @if($canDecline)<option value="declined">Decline</option>@endif
        </select>
        <label for="{{ $modalId }}-decision-note">Decision note</label>
        <textarea id="{{ $modalId }}-decision-note" name="response_note" rows="3" maxlength="2000" placeholder="Explain the decision to the requester"></textarea>
        <button class="btn btn-primary" type="submit">Record final decision</button>
      </form>
    @endif
    @if(!($workspaceActions ?? false) && !$canSubmitForReview && !$canStartReview && !$canCompleteReview && !$canApprove && !$canDecline)
      <p class="cr-readonly">{{ $req->isPending() ? ($req->isInStage(\App\Models\CommitteeRequest::STAGE_DRAFT) ? 'This draft is waiting for an authorized Project Head to submit it for Committee Member review.' : 'No review or final-decision action is assigned to you at this stage.') : 'A final status has been recorded. Review the history below for details.' }}</p>
    @endif
    @if($canAssignReviewer && !$req->isInStage(\App\Models\CommitteeRequest::STAGE_APPROVAL))
      <form method="POST" action="{{ route($prefix.'.committee-requests.assignment.update', $req) }}" class="request-workflow-form" data-confirm data-confirm-title="Update responsible officer?" data-confirm-message="This changes the responsible officer recorded on this request." data-confirm-action="Save officer">
        @csrf @method('PUT')
        <label for="{{ $modalId }}-assignee">{{ $req->isInStage(\App\Models\CommitteeRequest::STAGE_COMMITTEE_REVIEW) ? 'Committee Member reviewer' : 'Responsible officer' }}</label>
        <select id="{{ $modalId }}-assignee" name="assigned_to">@unless($req->isInStage(\App\Models\CommitteeRequest::STAGE_COMMITTEE_REVIEW))<option value="">Unassigned</option>@endunless
          @foreach(($req->isInStage(\App\Models\CommitteeRequest::STAGE_COMMITTEE_REVIEW) ? ($committeeMemberReviewerOptions[$req->committee_key] ?? []) : ($assigneeOptions[$req->committee_key] ?? [])) as $assignee)
            @continue(in_array((int) $assignee['id'], [(int) $req->created_by, (int) $req->projectHeadSubmitterId()], true))
            <option value="{{ $assignee['id'] }}" @selected((int) $req->assigned_to === $assignee['id'])>{{ $assignee['name'] }}{{ $assignee['position'] ? ' · '.$assignee['position'] : '' }}</option>
          @endforeach
        </select>
        <button class="btn btn-outline" type="submit">Save officer</button>
      </form>
      <form method="POST" action="{{ route($prefix.'.committee-requests.deadline.update', $req) }}" class="request-workflow-form">
        @csrf @method('PUT')
        <label for="{{ $modalId }}-due">Due date</label>
        <input id="{{ $modalId }}-due" type="datetime-local" name="due_at" value="{{ $req->due_at?->timezone(config('app.timezone'))->format('Y-m-d\TH:i') }}" />
        <button class="btn btn-outline" type="submit">Save due date</button>
      </form>
    @endif
    @if($canClarify)
      <form method="POST" action="{{ route($prefix.'.committee-requests.comments.store', $req) }}" class="request-workflow-form">
        @csrf <input type="hidden" name="kind" value="clarification" />
        <label for="{{ $modalId }}-clarification">Request clarification</label>
        <textarea id="{{ $modalId }}-clarification" name="body" rows="3" maxlength="5000" required placeholder="Describe the information needed"></textarea>
        <button class="btn btn-outline" type="submit" data-pending-label="Sending clarification…"><span data-submit-label>Request clarification</span></button>
      </form>
    @endif
    @can('reassignApproval', $req)
      <form method="POST" action="{{ route('admin.committee-requests.approval-assignee.update', $req) }}" class="request-workflow-form" data-confirm data-confirm-title="Reassign final approver?" data-confirm-message="The reason and new approval assignment are recorded in the audit history." data-confirm-action="Reassign approver">
        @csrf @method('PUT')
        <label for="{{ $modalId }}-reassign">Reassign final approver</label>
        <select id="{{ $modalId }}-reassign" name="approval_assignee_id" required><option value="">Select a Facilitating Officer</option>
          @foreach($approverOptions[$req->committee_key] ?? [] as $approver)
            @continue(in_array((int) $approver['id'], [(int) $req->created_by, (int) $req->reviewed_by, (int) $req->projectHeadSubmitterId()], true))
            <option value="{{ $approver['id'] }}" @selected((int) $req->approval_assignee_id === $approver['id'])>{{ $approver['name'] }} · {{ $approver['position'] }}</option>
          @endforeach
        </select>
        <label for="{{ $modalId }}-reassign-reason">Reassignment reason</label>
        <textarea id="{{ $modalId }}-reassign-reason" name="reason" rows="3" minlength="10" maxlength="5000" required></textarea>
        <button class="btn btn-outline" type="submit">Reassign approver</button>
      </form>
    @endcan
    @can('complete', $req)
      <form method="POST" action="{{ route($prefix.'.committee-requests.complete', $req) }}" class="request-workflow-form" data-confirm data-confirm-title="Mark request completed?" data-confirm-message="This records fulfillment of the approved request." data-confirm-action="Mark completed">
        @csrf
        <label for="{{ $modalId }}-resolution">Resolution notes</label>
        <textarea id="{{ $modalId }}-resolution" name="resolution_notes" rows="3" maxlength="5000" placeholder="Optional completion note"></textarea>
        <button class="btn btn-primary" type="submit">Mark completed</button>
      </form>
    @endcan
    @can('emergencyOverride', $req)
      <form method="POST" action="{{ route('admin.committee-requests.override', $req) }}" class="request-workflow-form" data-confirm data-confirm-review="decision" data-confirm-title="Record emergency override?" data-confirm-message="This exceptional Adviser decision bypasses the normal review sequence and is recorded in the audit history." data-confirm-action="Record override" data-confirm-variant="danger">
        @csrf
        <label for="{{ $modalId }}-override-reason">Emergency override reason</label>
        <textarea id="{{ $modalId }}-override-reason" name="reason" rows="3" minlength="10" maxlength="5000" required placeholder="Exceptional recovery reason"></textarea>
        <label for="{{ $modalId }}-override-status">Override decision</label>
        <select id="{{ $modalId }}-override-status" name="status" required><option value="approved">Approve</option><option value="declined">Decline</option></select>
        <label><input type="checkbox" name="confirmed" value="1" required /> I confirm this is an exceptional Adviser override.</label>
        <button class="btn btn-danger" type="submit">Record emergency override</button>
      </form>
    @endcan
    @if(auth()->user()->can('updateRemarks', $req))
      <form method="POST" action="{{ route($prefix.'.committee-requests.remarks.update', $req) }}" class="request-workflow-form">
        @csrf @method('PUT')
        <label for="{{ $modalId }}-remarks">Secretariat-only remarks</label>
        <textarea id="{{ $modalId }}-remarks" name="secretariat_remarks" rows="3" maxlength="5000">{{ $req->secretariat_remarks }}</textarea>
        <button class="btn btn-outline" type="submit">Save remarks</button>
      </form>
    @endif
  </div>
  @unless($workspaceActions ?? false)
  @can('comment', $req)
    <section class="cr-comment-section" aria-labelledby="{{ $modalId }}-comments-heading">
      <div class="cr-section-heading"><h4 id="{{ $modalId }}-comments-heading">Comments</h4><p>Share a relevant update without changing the workflow.</p></div>
      <form method="POST" action="{{ route($prefix.'.committee-requests.comments.store', $req) }}" class="request-workflow-form cr-comment-form">
        @csrf <input type="hidden" name="kind" value="comment" />
        <label for="{{ $modalId }}-comment">Comment</label>
        <textarea id="{{ $modalId }}-comment" name="body" rows="3" maxlength="5000" required placeholder="Add a relevant update"></textarea>
        <button class="btn btn-outline" type="submit" data-pending-label="Posting comment…"><span data-submit-label>Post comment</span></button>
      </form>
    </section>
  @endcan
  @endunless
</section>
