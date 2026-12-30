<?php

namespace App\Http\Controllers;

use App\Models\Food;
use App\Models\Field;
use App\Models\Chapter;
use App\Models\Transaction;
use Illuminate\Http\Request;
use App\Models\ConferenceEdition;
use App\Http\Controllers\Controller;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\FoodParticipantExport;
use App\Services\HostelAllocationService;
use App\Services\ServicePointAllocationService;

class ServicePointController extends Controller
{
    public function index(Request $request)
    {
        $count = 1;
        $edition = ConferenceEdition::find($request->edition);
        if(auth()->user()->role == 1){
            $foods = Food::where('conference_edition_id', $edition->id)->orderBy('created_at', 'desc')->get();

            $servicePointsToMerge = Food::where('conference_edition_id', $edition->id)->where('allocation', '>', 0)->orderBy('created_at', 'desc')->get();

            $foods->each(function ($food) {
                $food->fields = Field::whereIn('id', $food->field_ids)->get();
                $food->chapters = Chapter::whereIn('id', $food->chapter_ids)->get();
            });

            $unallocatedSp = Transaction::query()
                ->whereNull('food_id')
                ->where('conference_edition_id', $edition->id)
                ->where('status', 'Complete')
                ->where('registration_status', 'Complete')
                ->whereHas('user')
                ->count();

            return view('conference_management.admin.food.index', compact('foods', 'count','edition', 'servicePointsToMerge', 'unallocatedSp'));
        }return abort(404);
    }

    public function create(Request $request)
    {
        $fields = Field::all();
        $chapters = Chapter::all();
        $edition = ConferenceEdition::find($request->edition);
        $conferenceplans = $edition->conferenceplans->where('status', 1);


        return view('conference_management.admin.food.edit',compact('edition', 'fields','chapters', 'conferenceplans'));
    }

    public function store(Request $request)
    {
        $data = $this->validate($request, [
            'name' => 'required|min:5',
            'conference_plan_id' => 'required|exists:conference_plans,id',
            'capacity' => 'required',
            'edition' => 'required',
            'field_ids' => 'nullable',
            'chapter_ids' => 'nullable',
            'status' => 'nullable|in:active,inactive',
        ]);

        $plan = ConferenceEdition::findOrFail($data['edition'])
            ->conferenceplans()
            ->findOrFail($data['conference_plan_id']);

        Food::create([
            'name' => $data['name'],
            'conference_plan_id' => $plan->id,
            // Keep the legacy level value for existing reports and allocation tools.
            'level' => $plan->level,
            'capacity' => $data['capacity'],
            'conference_edition_id' => $data['edition'],
            'status' => $data['status'] ?? 'active',
            'field_ids' => $data['field_ids'] ?? NULL,
            'chapter_ids' => $data['chapter_ids'] ?? NULL,
        ]);

        return redirect(route('foods.index',['edition'=>$request->edition]))->with('message', 'Service Point succesfully created');
    }

    public function show(Food $food)
    {
        //
    }

    public function edit(Food $food,Request $request)
    {
        $edition = ConferenceEdition::find($request->edition);
        $fields = Field::all();
        $chapters = Chapter::all();
        $conferenceplans = $edition->conferenceplans->where('status', 1);

        return view('conference_management.admin.food.edit', compact('food','edition','fields','chapters', 'conferenceplans'));
    }

    public function update(Request $request, Food $food)
    {
        $data = $this->validate($request, [
            'name' => 'required|min:5',
            'conference_plan_id' => 'required|exists:conference_plans,id',
            'capacity' => 'required|integer|min:1',
            'status' => 'required|in:active,inactive',
            'field_ids' => 'nullable|array',
            'chapter_ids' => 'nullable|array',
        ]);

        $plan = ConferenceEdition::findOrFail($request->edition)
            ->conferenceplans()
            ->findOrFail($data['conference_plan_id']);

        $food->update([
            ...$data,
            'level' => $plan->level,
        ]);
        return back()->with('message', 'Update successful!');
    }

    public function participantExport(Request $request, $id)
    {
        $food = Food::find($id);

        if (auth()->user()->role != 1) {
            return abort(404);
        }

        $data = [
            'food_id' => $food->id,
        ];

        return Excel::download(new FoodParticipantExport($data), $food->name . "'s participants.xlsx");
    }

    public function destroy($id,Request $request)
    {
        $edition = ConferenceEdition::find($request->edition);
        $food = Food::findOrFail($id);

        if(auth()->user()->role == 1){
            $food->delete();
            return back()->with('message',' Delete succesful!');
        }return abort(404);
    }

    public function repairServicePointAllocation(Request $request)
    {
        ServicePointAllocationService::repairServicePointAllocation($request->edition);
        return back()->with('message', ' Repair succesful!');
    }

    public function autoAllocateServicePoint($edition)
    {
        $res = ServicePointAllocationService::autoAllocateServicePoint($edition);

        if (isset($res['count'])) {
            return back()->with('message', $res['count'] . ' Participants allocated successfully!');
        } else {
            return back()->with('error', 'We couldn\'t assign any hostel!');
        }
    }

    public function getAvailableServicePoints(Request $request)
    {
        $toDeallocate = Food::where('conference_edition_id', $request->edition_id)->where('id', $request->deallocated_service_point_id)->first();

        $foods = Food::withCount('payments')->where('status', 'active')->where('conference_edition_id', $toDeallocate->conference_edition_id)->where('level', $toDeallocate->level)->where('id', '!=', $toDeallocate->id)->where('allocation', '>', 0)->where('capacity', '>', 0)
            // ->where('field_ids', $toDeallocate->field_ids)->where('chapter_ids', $toDeallocate->chapter_ids)
            ->get(['id', 'name', 'allocation']);

        return response()->json([
            'status' => true,
            'foods' => $foods
        ]);
    }


    public function servicePointMerger(Request $request)
    {
        ServicePointAllocationService::servicePointMerger($request);

        return back()->with('message', 'Merger Succesful!');
    }

}
