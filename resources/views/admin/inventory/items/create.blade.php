@extends('layout.app')
@section('content')

<div class="container-fluid flex-grow-1 container-p-y">
    @include('_messages')
    <h4 class="fw-bold py-3 mb-4"><span class="text-dark fw-light">{{ $header_title }}</span></h4>
    <div class="card mb-4">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.inventory.items.store') }}">
                @csrf
                @include('admin.inventory.items._form')
                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" name="after_save" value="list" class="btn btn-primary">Save</button>
                    <button type="submit" name="after_save" value="another" class="btn btn-outline-primary">Save &amp; add another</button>
                    <a href="{{ route('admin.inventory.items.list') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
