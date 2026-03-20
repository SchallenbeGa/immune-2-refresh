@extends('layouts.app')

@section('title', 'Flashcards - Learn Vocabulary')

@section('content')
    <x-flashcard-game :languages="$languages" />
@endsection