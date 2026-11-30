@extends('layouts.master')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mb-0">Edit expense</h1>
        <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary">Back to expenses</a>
    </div>
    @if ($errors->any())<div class="alert alert-danger">Please review the highlighted fields.</div>@endif
    <div class="row">
        <div class="col-lg-6">
            <div class="card"><div class="card-body">
                <form action="{{ route('expenses.update', $expense) }}" method="POST" enctype="multipart/form-data">
                    @csrf @method('PUT')
                    @include('expenses._form')
                    <button type="submit" class="btn btn-primary">Update expense</button>
                </form>
            </div></div>
        </div>
    </div>
</div>
@endsection
