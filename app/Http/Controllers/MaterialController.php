<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\ConferenceEdition;
use App\Models\Transaction;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class MaterialController extends Controller
{
    public function index(Request $request)
    {
        $edition = ConferenceEdition::findOrFail($request->edition);
        $user = auth()->user();
        $count = 1;

        if($user->role == 1){
            $materials = Material::where('conference_edition_id', $edition->id)->orderBy('created_at', 'desc')->get();
            return view('admin.materials.index', compact('materials', 'count', 'edition'));
        }

        $registration = Transaction::where('conference_edition_id', $edition->id)
            ->where('user_id', $user->id)
            ->where('registration_status', 'Complete')
            ->when($request->filled('payment_id'), function ($query) use ($request) {
                $query->where('id', $request->payment_id);
            })
            ->latest('id')
            ->first();

        if ($registration) {
            $materials = Material::where('conference_edition_id', $edition->id)
                ->where('status', 'active')
                ->orderBy('created_at', 'desc')
                ->get();
            $payment = $registration->id;
            return view('conference_management.participant.materials', compact('edition','materials','payment'));
        }

        abort(403);
    }

    public function create(Request $request)
    {
        abort_unless(auth()->user()->role == 1, 404);

        $edition = ConferenceEdition::find($request->edition);
        $edition = $edition->id;
        return view('admin.materials.create',compact('edition'));
    }

    public function store(Request $request)
    {
        $fileTypes = $request->input('type') === 'audio'
            ? 'mimes:mp3,wav,m4a,aac,ogg,flac'
            : 'mimes:pdf';

        $validated = $request->validate([
            'type' => 'required|in:pdf,audio,video',
            'status' => 'required|in:active,inactive',
            'files' => 'required_if:type,pdf,audio|array',
            'files.*' => ['required', 'file', 'max:51200', $fileTypes],
            'name' => 'nullable|string|max:255',
            'url' => [
                'required_if:type,video', 'nullable', 'url', 'max:2048',
                function ($attribute, $value, $fail) use ($request) {
                    if ($request->input('type') !== 'video' || !$value) {
                        return;
                    }

                    $material = new Material(['type' => 'video', 'url' => $value]);
                    if (!$material->youtubeEmbedUrl()) {
                        $fail('Please provide a valid YouTube video link.');
                    }
                },
            ],
        ]);

        abort_unless(auth()->user()->role == 1, 404);

        if ($validated['type'] === 'video') {
            $material = new Material([
                'name' => $request->input('name') ?: 'YouTube video',
                'location' => null,
                'type' => 'video',
                'status' => $validated['status'],
                'url' => $validated['url'],
                'conference_edition_id' => $request->edition,
            ]);
            $material->save();
        } else {
            foreach ($request->file('files', []) as $file) {
                $location = $this->uploadFile($file, 'conferencematerials');
                Material::create([
                    'name' => $file->getClientOriginalName(),
                    'location' => $location,
                    'conference_edition_id' =>  $request->edition,
                    'type' => $validated['type'],
                    'status' => $validated['status'],
                ]);
            }
        }

        return redirect(route('materials.index', ['edition' => $request->edition]))->with('message', 'Material(s) successfully saved.');
    }

    public function update(Request $request, Material $material)
    {
        abort_unless(auth()->user()->role == 1, 404);

        $type = $request->input('type', $material->type ?? 'pdf');
        $fileTypes = match ($type) {
            'audio' => 'mimes:mp3,wav,m4a,aac,ogg,flac',
            'video' => 'nullable',
            default => 'mimes:pdf',
        };

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:pdf,audio,video',
            'status' => 'required|in:active,inactive',
            'url' => [
                'required_if:type,video', 'nullable', 'url', 'max:2048',
                function ($attribute, $value, $fail) use ($type) {
                    if ($type !== 'video' || !$value) {
                        return;
                    }

                    $video = new Material(['type' => 'video', 'url' => $value]);
                    if (!$video->youtubeEmbedUrl()) {
                        $fail('Please provide a valid YouTube video link.');
                    }
                },
            ],
            'material_file' => ['nullable', 'file', 'max:51200', $fileTypes],
        ]);

        if ($validated['type'] !== 'video'
            && $validated['type'] !== ($material->type ?? 'pdf')
            && !$request->hasFile('material_file')) {
            return back()->withErrors([
                'material_file' => 'Upload a file when changing a material to PDF or audio.',
            ])->withInput();
        }

        $oldLocation = $material->location;
        $material->name = $validated['name'];
        $material->type = $validated['type'];
        $material->status = $validated['status'];

        if ($validated['type'] === 'video') {
            $material->location = null;
            $material->url = $validated['url'];
        } else {
            $material->url = null;
            if ($request->hasFile('material_file')) {
                $material->location = $this->uploadFile($request->file('material_file'), 'conferencematerials');
            }
        }

        $material->save();

        if ($oldLocation && $oldLocation !== $material->location && file_exists($oldLocation)) {
            unlink($oldLocation);
        }

        return back()->with('message', 'Material updated successfully.');

    }


    public function show(Material $material)
    {
        if (auth()->user()->role != 1) {
            abort_unless($material->status === 'active' && Transaction::where('conference_edition_id', $material->conference_edition_id)
                ->where('user_id', auth()->id())
                ->where('registration_status', 'Complete')
                ->exists(), 403);
        }

        abort_if($material->type === 'video', 404);

        $realpath = $material->location;

        if(file_exists($realpath)){
            return response()->download($realpath);
        }else{
            return back()->with('error','File doesnt exist');
        }
    }


    public function destroy($id)
    {
        $material = Material::find($id);
        abort_unless($material && auth()->user()->role == 1, 404);

        if ($material->location && file_exists($material->location)) {
            unlink($material->location);
        }

        $material->delete();

        return back()->with('message', 'Material deleted successfully');
    }
}
