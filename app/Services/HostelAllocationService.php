<?php

namespace App\Services;

use App\Models\ConferenceEdition;
use App\Models\Hostel;
use App\Models\Payment;
use App\Models\Transaction;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Rap2hpoutre\FastExcel\FastExcel;

class HostelAllocationService
{
    public static function assignHostel($transaction, $newData = [])
    {
        $defaultResponse = [
            'status' => false,
            'message' => 'Hostel could not be allocated',
            'hostel_id' => null,
            'hostel_allocation_number' => null,
            'hostel_allocation_type' => null,
            'hostel_name' => null,
            'hostel_description' => null,
        ];

        try {

            $gender = $newData['gender'] ?? $transaction->gender;

            $conference_edition_id = $transaction->conference_edition_id;
            $conference_plan_id = $transaction->conference_plan_id;

            $setting = $transaction->edition;
            $allocationType = $setting->hostel_assignment_type ?? 'random';

            DB::beginTransaction();

            /*
            |--------------------------------------------------------------------------
            | ADMIN OVERRIDE
            |--------------------------------------------------------------------------
            */

            if (!empty($newData['new_hostel_id']) && $newData['new_hostel_id'] != $transaction->hostel_id) {

                $hostel = Hostel::where([
                    'id' => $newData['new_hostel_id'],
                    'conference_edition_id' => $conference_edition_id,
                    'conference_plan_id' => $conference_plan_id,
                    'type' => $gender,
                    'status' => 'active',
                ])
                ->whereColumn('allocation', '<', 'capacity')
                ->lockForUpdate()
                ->first();

                if (!$hostel) {
                    DB::rollBack();

                    return [
                        ...$defaultResponse,
                        'message' => 'Selected hostel invalid or full.'
                    ];
                }

                $allocationNumber = $hostel->allocation + 1;

                $hostel->update([
                    'allocation' => $allocationNumber
                ]);

                DB::commit();

                return [
                    ...$defaultResponse,
                    'status' => true,
                    'message' => 'Hostel assigned by admin.',
                    'hostel_id' => $hostel->id,
                    'hostel_name' => $hostel->name,
                    'hostel_allocation_number' => $allocationNumber,
                    'hostel_allocation_type' => 'admin',
                ];
            }

            /*
            |--------------------------------------------------------------------------
            | FETCH OPTIONAL ALLOCATION DATA
            |--------------------------------------------------------------------------
            */

            $chapterField = $transaction->allocationFields
                ->first(fn ($f) => in_array($f->key, ['chapter', 'chapter_id'], true));

            $fieldField = $transaction->allocationFields
                ->first(fn ($f) => $f->key === 'field_id');

            $chapter_id = $chapterField->value ?? null;
            $field_id = $fieldField->value ?? null;

            /*
            |--------------------------------------------------------------------------
            | BASE QUERY
            |--------------------------------------------------------------------------
            */

            $baseQuery = Hostel::where([
                'conference_edition_id' => $conference_edition_id,
                'conference_plan_id' => $conference_plan_id,
                'type' => $gender,
                'status' => 'active',
            ])
            ->whereColumn('allocation', '<', 'capacity');

            $hostel = null;

            /*
            |--------------------------------------------------------------------------
            | ALLOCATION STRATEGY
            |--------------------------------------------------------------------------
            */

            switch ($allocationType) {

                case 'full-random':

                    $hostel = (clone $baseQuery)
                        ->inRandomOrder()
                        ->lockForUpdate()
                        ->first();

                break;


                case 'random': // Balanced distribution

                    $hostel = (clone $baseQuery)
                        ->orderByRaw('(allocation / NULLIF(capacity,0)) ASC')
                        ->lockForUpdate()
                        ->first();

                break;


                case 'based_on_chapter':

                    if ($chapter_id) {

                        $hostel = (clone $baseQuery)
                            ->whereRaw(
                                'JSON_CONTAINS(chapter_ids, ?)',
                                [json_encode((string)$chapter_id)]
                            )
                            ->orderByRaw('(allocation / NULLIF(capacity,0)) ASC')
                            ->lockForUpdate()
                            ->first();
                    }

                break;


                case 'based_on_field':

                    if ($field_id) {

                        $hostel = (clone $baseQuery)
                            ->whereRaw(
                                'JSON_CONTAINS(field_ids, ?)',
                                [json_encode((string)$field_id)]
                            )
                            ->orderByRaw('(allocation / NULLIF(capacity,0)) ASC')
                            ->lockForUpdate()
                            ->first();
                    }

                break;


                case 'based_on_chapter_with_category':

                    if ($chapter_id) {

                        $hostel = (clone $baseQuery)
                            ->whereRaw(
                                'JSON_CONTAINS(chapter_ids, ?)',
                                [json_encode((string)$chapter_id)]
                            )
                            ->orderByRaw('(allocation / NULLIF(capacity,0)) ASC')
                            ->lockForUpdate()
                            ->first();
                    }

                break;


                case 'based_on_field_with_category':

                    if ($field_id) {

                        $hostel = (clone $baseQuery)
                            ->whereRaw(
                                'JSON_CONTAINS(field_ids, ?)',
                                [json_encode((string)$field_id)]
                            )
                            ->orderByRaw('(allocation / NULLIF(capacity,0)) ASC')
                            ->lockForUpdate()
                            ->first();
                    }

                break;
            }

            /*
            |--------------------------------------------------------------------------
            | FALLBACK RANDOM
            |--------------------------------------------------------------------------
            */

            if (!$hostel) {

                $hostel = (clone $baseQuery)
                    ->inRandomOrder()
                    ->lockForUpdate()
                    ->first();

                if (!$hostel) {

                    DB::rollBack();

                    return [
                        ...$defaultResponse,
                        'message' => 'No hostel available for this plan.'
                    ];
                }

                $allocationType = 'fallback-random';
            }

            /*
            |--------------------------------------------------------------------------
            | PREVENT DUPLICATE ASSIGNMENT
            |--------------------------------------------------------------------------
            */

            if ($hostel->id == $transaction->hostel_id) {

                DB::commit();

                return [
                    ...$defaultResponse,
                    'status' => true,
                    'message' => 'Hostel already assigned.',
                    'hostel_id' => $hostel->id,
                    'hostel_name' => $hostel->name,
                    'hostel_description' => $hostel->description,
                    'hostel_allocation_number' => $transaction->hostel_allocation_number,
                    'hostel_allocation_type' => $allocationType,
                ];
            }

            /*
            |--------------------------------------------------------------------------
            | ASSIGN HOSTEL
            |--------------------------------------------------------------------------
            */

            $allocationNumber = $hostel->allocation + 1;

            $hostel->update([
                'allocation' => $allocationNumber
            ]);

            $hostelNumber = self::generateHostelNumber($hostel);

            DB::commit();

            return [
                ...$defaultResponse,
                'status' => true,
                'message' => 'Hostel allocated successfully.',
                'hostel_id' => $hostel->id,
                'hostel_name' => $hostel->name,
                'hostel_description' => $hostel->description,
                'hostel_allocation_number' => $hostelNumber,
                'hostel_allocation_type' => $allocationType,
            ];

        } catch (\Throwable $e) {

            DB::rollBack();

            Log::error('Hostel allocation failed', [
                'transaction_id' => $transaction->id ?? null,
                'error' => $e->getMessage(),
                'line' => $e->getLine()
            ]);

            return [
                'status' => false,
                'message' => $e->getMessage(),
                'hostel_id' => null,
                'hostel_allocation_number' => null,
                'hostel_allocation_type' => null,
                'hostel_name' => null,
            ];
        }
    }

    static function generateHostelNumber($hostel)
    {
        $name = trim($hostel->name ?? '');
        $allocation = $hostel->allocation ?? 0;

        if (mb_strlen($name) < 3) {
            return 'HST-' . $hostel->id . '-' . $allocation;
        }

        $first_two_letters = mb_substr($name, 0, 2);
        $last_letter = mb_substr($name, -1);

        $number = strtoupper($first_two_letters . $last_letter) . '-' . $allocation;
        $number = str_replace(' ', '', $number);

        // \Log::info(['hostel number' => $number, 'hostel' => $hostel]);
        return $number;
    }

    public static function reduceHostelAllocation($hostel){

        if (!$hostel) {
            return null;
        }

        if ($hostel->allocation <= 0) {
            return $hostel;
        }

        $hostel->decrement('allocation');

        return $hostel;
    }


    public static function repairHostelAllocation($edition_id)
    {
        // Fetch all hostels for the conference edition
        $hostels = Hostel::where('conference_edition_id', $edition_id)->get();

        foreach ($hostels as $hostel) {
            // Count transactions assigned to this hostel
            $assignedCount = Transaction::where('conference_edition_id', $edition_id)
                ->where('hostel_id', $hostel->id)
                ->where('status', 'Complete')
                ->where('registration_status', 'Complete')
                ->count();

            // Update the hostel allocation to match the actual assigned participants
            if ($hostel->allocation !== $assignedCount) {
                $hostel->update(['allocation' => $assignedCount]);
            }
        }

        return true;
    }

    static function hostelMerger($request)
    {
        return DB::transaction(function () use ($request) {
            $hostel = Hostel::findOrFail($request->deallocate);
            $hostelToMerge = Hostel::where('status', 'active')->findOrFail($request->allocate);

            $amountToReassign = (int) $request->amount;

            // Fetch only the number of payments we intend to reassign
            $payments = Transaction::where('hostel_id', $hostel->id)
                ->where('conference_edition_id', $request->edition)
                ->limit($amountToReassign)
                ->get();

            foreach ($payments as $payment) {
                // Increment allocation on the target hostel
                $hostelToMerge->allocation += 1;
                $hostelToMerge->save();

                // Generate a fresh hostel number after saving
                $hostel_number = Self::generateHostelNumber($hostelToMerge);
                \Log::info(['hostel number' => $hostel_number]);
                // Reassign the payment
                $payment->hostel_id = $hostelToMerge->id;
                $payment->hostel_allocation_number = $hostel_number;
                $payment->hostel_allocation_type = 'reassignment';
                $payment->save();
            }

            $hostel->allocation -= $payments->count();
            $hostel->save();

            return true;
        });
    }
}
