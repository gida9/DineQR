@extends('layouts.workspace')

@section('title', __('Staff Management').' | DineQR')

@section('content')

<link rel="stylesheet"
      href="{{ asset('css/dineqr/administration.css') }}">

<h1>{{ __('Staff Management') }}</h1>
<p class="muted">
    {{ __('Manage employee accounts and restaurant permissions.') }}
</p>

<section class="panel">

    <h2>{{ __('Add employee') }}</h2>

    <form method="POST"
          action="{{ route('restaurants.staff.create', $restaurant->slug) }}">

        @csrf

        <div class="field-grid">

            <label>{{ __('Full name') }}
                <input name="name" maxlength="120" required>
            </label>

            <label>{{ __('Email') }}
                <input name="email" type="email" required>
            </label>

            <label>{{ __('Role') }}
                <select name="role" required>
                    @foreach(['manager','cashier','kitchen','waiter'] as $role)
                        <option value="{{ $role }}">
                            {{ __(ucfirst($role)) }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label>{{ __('Temporary password') }}
                <input name="password"
                       type="password"
                       autocomplete="new-password"
                       minlength="12" maxlength="72" required>
            </label>

            <label>{{ __('Confirm password') }}
                <input name="password_confirmation"
                       type="password"
                       autocomplete="new-password"
                       required>
            </label>

        </div>

        <button>{{ __('Create employee') }}</button>

    </form>

</section>

<h2>{{ __('Team members') }}</h2>

<div class="dq-staff-list">

@foreach($members as $member)

    <article class="panel dq-staff-card">

        <div class="dq-staff-identity">

            <span class="module-icon pastel-purple">
                <x-dineqr.icon name="users"/>
            </span>

            <div>
                <strong>{{ $member->name }}</strong>
                <p class="muted">{{ $member->email }}</p>
            </div>

            <span class="status-pill {{ $member->is_active
                ? 'pastel-green' : 'pastel-red' }}">
                {{ __($member->is_active ? 'Active' : 'Disabled') }}
            </span>

        </div>

        @if($member->role === 'owner')

            <span class="status-pill pastel-purple">{{ __('Owner') }}</span>

        @else

            <form method="POST"
                  action="{{ route('restaurants.staff.update', [
                      $restaurant->slug, $member->id
                  ]) }}">

                @csrf
                @method('PUT')

                <div class="field-grid">

                    <label>{{ __('Role') }}
                        <select name="role">
                            @foreach(['manager','cashier','kitchen','waiter'] as $role)
                                <option value="{{ $role }}"
                                    @selected($member->role === $role)>
                                    {{ __(ucfirst($role)) }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <label>{{ __('Account status') }}
                        <select name="is_active">
                            <option value="1" @selected($member->is_active)>
                                {{ __('Active') }}
                            </option>
                            <option value="0" @selected(!$member->is_active)>
                                {{ __('Disabled') }}
                            </option>
                        </select>
                    </label>

                </div>

                <button class="secondary">{{ __('Save changes') }}</button>

            </form>

        @endif

    </article>

@endforeach

</div>

{{ $members->links() }}

@endsection
