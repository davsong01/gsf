<form id="enquiries-bulk-form" class="enquiries-bulk-actions" method="POST" action="{{ $action }}">
    @csrf
    <div class="enquiries-bulk-controls">
        <label class="sr-only" for="enquiries-bulk-action">Bulk actions</label>
        <select class="form-control" id="enquiries-bulk-action" name="action" data-native-select required>
            <option value="">Bulk actions</option>
            <option value="delete">Delete</option>
        </select>
        <button type="submit" class="btn btn-outline-primary" disabled>Apply</button>
    </div>
    <span class="enquiries-bulk-count" data-bulk-count role="status"></span>
</form>

@push('scripts')
    <script src="{{ versionedAsset('assets/js/admin-enquiries-bulk.js') }}" defer></script>
@endpush
