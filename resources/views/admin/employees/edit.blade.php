@extends('layout.app')
@section('content')

<div class="container-fluid flex-grow-1 container-p-y">
    @include('_messages')
    <h4 class="fw-bold py-3 mb-4"><span class="text-dark fw-light">{{ $header_title }}: {{ ucwords($record->name) }}</span></h4>
    <div class="card mb-4">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.employees.update', $record->id) }}" autocomplete="off">
                @csrf
                @include('admin.employees._form')
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                    <a href="{{ route('admin.employees.show', $record->id) }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
