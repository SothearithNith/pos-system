@extends('errors.standalone', ['title' => __('Unauthorized')])

@section('content')
    <x-errors.card code="401" tone="amber" login :title="__('Unauthorized')" :message="__('You need to sign in to view this page.')" />
@endsection
