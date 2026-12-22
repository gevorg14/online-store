@extends('layouts.shop')
@section('title','Your account')
@section('content')<main class="shell page account-page"><span class="eyebrow">YOUR LITTLE CORNER</span><h1>Hello, {{ auth()->user()->name }}.</h1><div class="panel"><h2>Your account</h2><p>{{ auth()->user()->email }}</p><div class="account-links"><a href="/orders" class="button">View my orders →</a>@if(auth()->user()->is_admin)<a href="/admin/products" class="button secondary">Manage shop</a>@endif<form action="/logout" method="post">@csrf<button class="text-button">Sign out</button></form></div></div></main>@endsection
