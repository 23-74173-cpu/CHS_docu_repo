@can('editDraft', $req)
  <a class="btn btn-small btn-outline" href="{{ route($prefix.'.committee-requests.edit', $req) }}"><x-icon name="edit" />Edit draft</a>
@endcan
@can('cancel', $req)
  <form method="POST" action="{{ route($prefix.'.committee-requests.decide', $req) }}" class="request-management-withdraw" data-confirm data-confirm-title="{{ $req->isInStage(\App\Models\CommitteeRequest::STAGE_DRAFT) ? 'Cancel this draft?' : 'Withdraw this request?' }}" data-confirm-record="{{ $req->reference() }} / {{ $req->subject }}" data-confirm-message="This cancels {{ $req->reference() }} and ends its pending workflow. The request, attachments and activity history are retained. This does not permanently delete the record." data-confirm-action="{{ $req->isInStage(\App\Models\CommitteeRequest::STAGE_DRAFT) ? 'Cancel draft' : 'Withdraw request' }}" data-confirm-variant="danger">
    @csrf
    <input type="hidden" name="status" value="cancelled" />
    <button type="submit" class="btn btn-small btn-outline">{{ $req->isInStage(\App\Models\CommitteeRequest::STAGE_DRAFT) ? 'Cancel draft' : 'Withdraw request' }}</button>
  </form>
@endcan
