@extends('layout.app')
@section('content')

<div class="container-fluid flex-grow-1 container-p-y">
    @include('_messages')
    <h4 class="fw-bold py-3 mb-4"><span class="text-dark fw-light">{{ $header_title }}</span></h4>
    <div class="card mb-4">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.inventory.items.update', $record->id) }}">
                @csrf
                @include('admin.inventory.items._form')
                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                    <a href="{{ str_starts_with((string) request('return_to'), route('admin.inventory.items.list')) ? request('return_to') : route('admin.inventory.items.list') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
