@props(['pageTitle' => null, 'heading' => 'Tổng Quan'])

@include('layouts.app', ['pageTitle' => $pageTitle, 'heading' => $heading, 'slot' => $slot])
