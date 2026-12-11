@extends('errors.standalone', ['title' => __('Something went wrong')])

@section('content')
    <x-errors.card code="500" tone="rose" retry :title="__('Something went wrong')" :message="__('An unexpected error happened on our side. Please try again in a moment.')" />
@endsection
