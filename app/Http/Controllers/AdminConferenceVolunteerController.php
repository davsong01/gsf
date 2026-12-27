<?php

namespace App\Http\Controllers;

use App\Exports\ConferenceVolunteerApplicationsExport;
use App\Models\ConferenceVolunteerApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminConferenceVolunteerController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $this->authorizeAccess();

        $applications = ConferenceVolunteerApplication::latest('id')->paginate(25);
        if ($applications->currentPage() > $applications->lastPage()) {
            $request->session()->reflash();

            return redirect()->to($applications->url($applications->lastPage()));
        }

        return view('admin.enquiries.conference-volunteers', [
            'applications' => $applications,
            'fields' => ConferenceVolunteerApplication::fieldLabels($applications),
        ]);
    }

    public function export(): BinaryFileResponse
    {
        $this->authorizeAccess();

        return Excel::download(new ConferenceVolunteerApplicationsExport, 'conference-volunteer-applications.xlsx');
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $this->authorizeAccess();

        $data = $request->validate([
            'action' => ['required', 'in:delete'],
            'ids' => ['required', 'array', 'min:1', 'max:25'],
            'ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ], [
            'ids.required' => 'Select at least one volunteer application.',
        ]);

        $deleted = ConferenceVolunteerApplication::whereKey($data['ids'])->delete();

        return back()->with('message', $deleted === 0
            ? 'No volunteer applications were deleted.'
            : $deleted.' '.Str::plural('volunteer application', $deleted).' deleted.');
    }

    private function authorizeAccess(): void
    {
        abort_unless(isAdmin()['status'] || userHasPermission('enquiries.volunteers.index'), 403);
    }
}
