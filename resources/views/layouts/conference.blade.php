@extends('layouts.dashboard')
@section('content')
@php
    $isAdmin = isAdmin()['status'] ?? false;
    $activeConferencePlanId = isset($transaction) && request()->routeIs('conference.participants.edit')
        ? $transaction->conference_plan_id
        : ($selectedConferencePlan->id ?? null);
@endphp
<div class="content-body">
  <!-- Dashboard Analytics Start -->
  <section id="dashboard-analytics">
    <div class="row">
        <!-- Website Analytics Starts-->
        <div class="col-md-12 col-sm-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                    <h5 style="color:blue" class="mb-0">{{ $edition->conference_theme }} Conference Edition</h5>
                    <ul class="nav nav-tabs">
                      @if(isset($edition))

                        <li class="nav-item">
                          <a class="nav-link {{ Request::is('showedition*') ? 'active' : '' }}" href="{{ route('show.conference.edition',['id'=>$edition->id]) }}">Dashboard</a>
                        </li>
                        <li class="nav-item">
                          <a class="nav-link {{ Request::is('conference-transactions*') ? 'active' : '' }}" href="{{ route('conference.transactions',['edition'=>$edition->id]) }}">Transactions</a>
                        </li>
                        @if($edition->conferenceplans && $edition->conferenceplans->where('status', 1)->count())
                            @foreach($edition->conferenceplans->where('status', 1) as $plan)
                                <li class="nav-item">
                                    <a class="nav-link {{ (Request::is('conferenceparticipants/'.$plan->level.'/'.$edition->id.'/'.$plan->slug) || (string)$activeConferencePlanId === (string)$plan->id) ? 'active' : '' }}"
                                    href="{{ route('conference.participants', [
                                            'type' => $plan->level,
                                            'edition' => $edition->id,
                                            'slug' => $plan->slug
                                    ]) }}">
                                        {{ $plan->title }}
                                    </a>
                                </li>
                            @endforeach
                        @endif


                        {{-- <li class="nav-item">
                          <a class="nav-link {{ Request::is('donations*') ? 'active' : '' }}" href="{{ route('donations.index',['edition'=>$edition->id]) }}">Donations</a>
                        </li> --}}
                        <li class="nav-item">
                          <a class="nav-link {{ Request::is('hostels*') ? 'active' : '' }}" href="{{ route('hostels.index',['edition'=>$edition->id]) }}">Hostels</a>
                        </li>
                        <li class="nav-item">
                          <a class="nav-link {{ Request::is('foods*') ? 'active' : '' }}" href="{{ route('foods.index',['edition'=>$edition->id]) }}">Service Points</a>
                        </li>
                        <li class="nav-item">
                          <a class="nav-link {{ Request::is('trashed*') ? 'active' : '' }}" href="{{ route('conferenceparticipants.trashed',['edition'=>$edition->id]) }}">Trashed Participants</a>
                        </li>

                        <li class="nav-item">
                          <a class="nav-link {{ Request::is('email*') ? 'active' : '' }}" href="{{ route('email.index', ['edition'=>$edition->id]) }}">Email Participants</a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link {{ Request::is('materials*') ? 'active' : '' }}" href="{{ route('materials.index',['edition'=>$edition->id]) }}">Materials</a>
                        </li>

                        <li class="nav-item">
                          <a onclick="return confirm('Are you sure?')" class="nav-link {{ Request::is('conferenceusers/export*') ? 'active' : '' }}" href="{{ route('conferenceusers.export',['edition'=>$edition->id]) }}">Export</a>
                        </li>
                        @if($isAdmin && in_array(auth()->user()->conference_role, ['superadmin', 'admin']))
                        <li class="nav-item">
                          <a class="nav-link {{ Request::is('conferencestaff*') ? 'active' : '' }}" href="{{ route('conference.staff', $edition->id) }}">Conference Staff</a>
                        </li>

                        <li class="nav-item">
                          <a class="nav-link {{ Request::is('conference-plans*') ? 'active' : '' }}" href="{{ route('conference_plans.index', $edition->id) }}">Conference Plans</a>
                        </li>
                        <li class="nav-item">
                          <a class="nav-link {{ Request::is('conference-schedule*') ? 'active' : '' }}" href="{{ route('conference_schedule.index', $edition->id) }}">Conference Schedule</a>
                        </li>
                        <li class="nav-item">
                          <a class="nav-link {{ Request::is('conferenceeditions*') ? 'active' : '' }}" href="{{ route('edit.conference.edition', $edition->id) }}">General Settings</a>
                        </li>
                        <li class="nav-item">
                          <a class="nav-link {{ Request::is('conferenceutilitytools*') ? 'active' : '' }}" href="{{ route('conference.utility.tools', ['edition'=>$edition->id]) }}">Utility Tools</a>
                        </li>
                        @endif

                      @endif
                      </ul>
                </div>

                @yield('content2')
            </div>

        </div>
    </div>
  </section>
</div>
@endsection
