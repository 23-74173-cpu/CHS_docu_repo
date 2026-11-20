<x-modal id="uimHelpCenter" title="Help center" size="large">
  <div class="help-center-content" id="uim-help-guide">
    <h2>CHS SC UIM quick-start guide</h2>
    <p>Use the navigation for your current role. A visible guide does not grant access or change your assignment. Keep printed council information private.</p>
    @if(auth()->user()->isAdmin())
      <h3>{{ auth()->user()->isExecutiveAdmin() ? 'Executive administrator' : 'Administrator' }} getting started</h3>
      <ol><li>Check Needs your action on the dashboard, then open the relevant request.</li><li>Read its recorded stage, responsible officer, notes and deadline before acting. Only use actions your account is permitted to perform.</li><li>For assignment or account issues, use the authorized member/committee management screens available in your navigation. Do not share passwords.</li></ol>
    @else
      <h3>Member getting started</h3>
      <ol><li>Check your profile and active committee assignment. If you are waiting for assignment, ask your council administrator; this guide cannot unlock documents.</li><li>Open Documents for files available to your account. Folder visibility alone does not grant access to its documents.</li><li>Check My Tasks for work you can act on and My requests for your submissions.</li><li>For internal drafts, an authorized Project Head submits and assigns an active Committee Member reviewer; the configured Facilitating Officer decides after review. Existing and imported records keep their recorded workflow.</li></ol>
    @endif
    <details open><summary>Documents and requests</summary>
      <p>Only approved documents can be shared. Sharing does not transfer ownership. Read the exact expiry and any revoked marker; a future date does not make a revoked grant active.</p>
      <p>Approval is not completion. Read the recorded decision and remaining completion requirements. Guest approval, queued delivery and guest-confirmed receipt are separate steps.</p>
      <p>On a phone, Download may open a browser preview. Use that viewer's download/save control, then check your device's Downloads or Files app. Do not save private council files to a shared device.</p>
      <p>If a save or upload outcome is uncertain, reload and check the record before trying again. Never assume a connection error means nothing was saved.</p>
    </details>
    <details><summary>System terminology</summary><dl>
      <dt>Committee</dt><dd>The team associated with a record or assignment.</dd>
      <dt>Document request</dt><dd>A request for document access or document offers, separate from a committee request.</dd>
      <dt>Committee request</dt><dd>A funds, assistance or tracking request with its own recorded review and decision stages.</dd>
      <dt>Draft</dt><dd>A saved record that has not yet been submitted for review.</dd>
      <dt>Review / decision</dt><dd>The recorded review step and the authorized approval or decline decision. Follow the officers named on that record.</dd>
      <dt>Completion / receipt</dt><dd>Completion records an outcome; guest receipt confirms the guest received the document or tracking number. They are not inferred from opening a page.</dd>
      <dt>Folder grant</dt><dd>Permission to see a folder, not automatic permission to open its files.</dd>
      <dt>PHT</dt><dd>Philippine time (Asia/Manila, UTC+8).</dd>
    </dl></details>
    <details><summary>Officer handover and council transition checklist</summary>
      <p>This is a preparation checklist, not an automatic account, ownership or permission transfer. Only authorized administrators may change assignments through existing screens.</p>
      <ol><li>List outstanding request references, recorded stages, deadlines and responsible officers from records you are already allowed to view.</li><li>Record pending corrections, decisions and approved-but-incomplete work. Include relevant document references and version information; do not copy private files into public notes.</li><li>Review expiring or revoked access with the authorized administrator. Folder access and document access must be checked separately.</li><li>Ask the authorized administrator to review incoming and outgoing officer assignments. Do not hand over passwords, browser sessions or private download/receipt links.</li><li>The incoming officer signs in with their own account and checks that the expected records and permitted actions are available. Report missing access instead of using the outgoing officer's account.</li><li>Keep the handover notes in an existing authorized council location. A printed checklist does not certify that the transition is complete.</li></ol>
    </details>
  </div>
  <button type="button" class="btn btn-outline" data-print-target="uim-help-guide">Print quick-start and transition guide</button>
</x-modal>
