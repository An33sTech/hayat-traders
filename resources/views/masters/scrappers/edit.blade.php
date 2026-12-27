@extends('layouts.app')
@section('title', 'Edit Scrapper')
@section('page_heading', 'Edit Scrapper')
@section('content')
    <div class="mb-4"><a href="{{ route('scrappers.index') }}" class="small text-secondary"><i
                class="bi bi-arrow-left me-1"></i>Back to scrappers</a></div>
    <div class="card-clean p-4">
        <div class="mb-4">
            <h1 class="page-title">Edit Scrapper</h1>
        </div>
        <form method="POST" action="{{ route('scrappers.update', $scrapper) }}">@csrf @method('PUT')
            @include('masters.scrappers._form')<div class="d-flex gap-2 mt-4"><button class="btn btn-primary">Save
                    Changes</button><a href="{{ route('scrappers.index') }}" class="btn btn-light border">Cancel</a></div>
        </form>
    </div>
@endsection
