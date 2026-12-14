@extends('layout.app')
@section('content')

<div class="container-fluid flex-grow-1 container-p-y">
    @include('_messages')
    <h4 class="fw-bold py-3 mb-4"><span class="text-dark fw-light">{{ $header_title }}</span></h4>
    <div class="card mb-4">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.inventory.categories.update', $record->id) }}">
                @csrf
                <div class="row">
                    <div class="mb-3 col-md-5 col-12">
                        <label class="form-label" for="category-name">Name</label>
                        <input type="text" name="name" id="category-name" value="{{ old('name', $record->name) }}" maxlength="100" required
                            class="form-control @error('name') is-invalid @enderror">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3 col-md-7 col-12">
                        <label class="form-label" for="category-description">Description <small class="text-muted">(optional)</small></label>
                        <input type="text" name="description" id="category-description" value="{{ old('description', $record->description) }}" maxlength="255"
                            class="form-control @error('description') is-invalid @enderror">
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                    <a href="{{ route('admin.inventory.categories.list') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
