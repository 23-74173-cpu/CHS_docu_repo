<x-modal id="uimHelpCenter" title="Help center" size="large" class="help-center-modal">
  <div class="help-center-content" id="uim-help-guide" data-help-center>
    <div class="help-center-directory" data-help-directory>
      <p class="help-center-intro">Choose a topic. Guidance does not grant access or change your assignment. Keep printed council information private.</p>
      <div class="help-topic-grid" role="group" aria-label="Help topics">
        @foreach([
          ['getting-started', 'Getting Started', 'Find your role’s first steps.', 'home'],
          ['documents', 'Documents', 'Open, share and protect council files.', 'file-text'],
          ['requests', 'Requests', 'Understand stages, decisions and receipts.', 'inbox'],
          ['terminology', 'Terminology', 'Review the words used in UIM.', 'layers'],
          ['handover', 'Officer Handover', 'Prepare a safe responsibility transition.', 'members'],
          ['printable', 'Printable Guide', 'Print the complete private guide.', 'download'],
        ] as [$topic, $label, $description, $icon])
          <button type="button" class="help-topic-card" data-help-topic="{{ $topic }}">
            <span class="help-topic-icon" aria-hidden="true"><x-icon name="{{ $icon }}" /></span>
            <span><strong>{{ $label }}</strong><small>{{ $description }}</small></span>
            <span class="help-topic-arrow" aria-hidden="true">→</span>
          </button>
        @endforeach
      </div>
    </div>

    <div class="help-center-topic" data-help-panel="getting-started" hidden>
      <button type="button" class="help-back" data-help-back><x-icon name="chevron-left" /> Back to Help</button>
      <h3>Getting started</h3>
      @if(auth()->user()->isAdmin())
        <h4>{{ auth()->user()->isExecutiveAdmin() ? 'Executive administrator' : 'Administrator' }} getting started</h4>
        <ol><li>Check Needs your action on the dashboard, then open the relevant request.</li><li>Read its recorded stage, responsible officer, notes and deadline before acting. Only use actions your account is permitted to perform.</li><li>For assignment or account issues, use the authorized member/committee management screens available in your navigation. Do not share passwords.</li></ol>
      @else
        <h4>Member getting started</h4>
        <ol><li>Check your profile and active committee assignment. If you are waiting for assignment, ask your council administrator; this guide cannot unlock documents.</li><li>Open Documents for files available to your account. Folder visibility alone does not grant access to its documents.</li><li>Check My Tasks for work you can act on and My requests for your submissions.</li><li>For internal drafts, an authorized Project Head submits and assigns an active Committee Member reviewer; the configured Facilitating Officer decides after review. Existing and imported records keep their recorded workflow.</li></ol>
      @endif
    </div>

    <div class="help-center-topic" data-help-panel="documents" hidden>
      <button type="button" class="help-back" data-help-back><x-icon name="chevron-left" /> Back to Help</button>
      <h3>Documents</h3>
      <p>Only approved documents can be shared. Sharing does not transfer ownership. Read the exact expiry and any revoked marker; a future date does not make a revoked grant active.</p>
      <p>On a phone, Download may open a browser preview. Use that viewer's download/save control, then check your device's Downloads or Files app. Do not save private council files to a shared device.</p>
      <p>If a save or upload outcome is uncertain, reload and check the record before trying again. Never assume a connection error means nothing was saved.</p>
    </div>

    <div class="help-center-topic" data-help-panel="requests" hidden>
      <button type="button" class="help-back" data-help-back><x-icon name="chevron-left" /> Back to Help</button>
      <h3>Requests</h3>
      <p>Approval is not completion. Read the recorded decision and remaining completion requirements. Guest approval, queued delivery and guest-confirmed receipt are separate steps.</p>
      <p>Existing and imported records keep their recorded workflow. Follow the responsible officers named on the record and use only actions your account is permitted to perform.</p>
    </div>

    <div class="help-center-topic" data-help-panel="terminology" hidden>
      <button type="button" class="help-back" data-help-back><x-icon name="chevron-left" /> Back to Help</button>
      <h3>System terminology</h3>
      <dl>
        <dt>Committee</dt><dd>The team associated with a record or assignment.</dd>
        <dt>Document request</dt><dd>A request for document access or document offers, separate from a committee request.</dd>
        <dt>Committee request</dt><dd>A funds, assistance or tracking request with its own recorded review and decision stages.</dd>
        <dt>Draft</dt><dd>A saved record that has not yet been submitted for review.</dd>
        <dt>Review / decision</dt><dd>The recorded review step and the authorized approval or decline decision. Follow the officers named on that record.</dd>
        <dt>Completion / receipt</dt><dd>Completion records an outcome; guest receipt confirms the guest received the document or tracking number. They are not inferred from opening a page.</dd>
        <dt>Folder grant</dt><dd>Permission to see a folder, not automatic permission to open its files.</dd>
        <dt>PHT</dt><dd>Philippine time (Asia/Manila, UTC+8).</dd>
      </dl>
    </div>

    <div class="help-center-topic" data-help-panel="handover" hidden>
      <button type="button" class="help-back" data-help-back><x-icon name="chevron-left" /> Back to Help</button>
      <h3>Officer handover and transition checklist</h3>
      <p>This is a preparation checklist, not an automatic account, ownership or permission transfer. Only authorized administrators may change assignments through existing screens.</p>
      <ol><li>List outstanding request references, recorded stages, deadlines and responsible officers from records you are already allowed to view.</li><li>Record pending corrections, decisions and approved-but-incomplete work. Include relevant document references and version information; do not copy private files into public notes.</li><li>Review expiring or revoked access with the authorized administrator. Folder access and document access must be checked separately.</li><li>Ask the authorized administrator to review incoming and outgoing officer assignments. Do not hand over passwords, browser sessions or private download/receipt links.</li><li>The incoming officer signs in with their own account and checks that the expected records and permitted actions are available. Report missing access instead of using the outgoing officer's account.</li><li>Keep the handover notes in an existing authorized council location. A printed checklist does not certify that the transition is complete.</li></ol>
    </div>

    <div class="help-center-topic" data-help-panel="printable" hidden>
      <button type="button" class="help-back" data-help-back><x-icon name="chevron-left" /> Back to Help</button>
      <h3>Printable guide</h3>
      <p>Use Print quick-start and transition guide below for the complete private guide. Printing does not certify a transition or change permissions.</p>
    </div>
  </div>
  <x-slot:footer><button type="button" class="btn btn-outline help-print-action" data-print-target="uim-help-guide">Print quick-start and transition guide</button></x-slot:footer>
</x-modal>
