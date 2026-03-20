@extends('layouts.app')

@section('content')
    <div class="container mx-auto p-8">
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-3xl font-bold">Video Projects</h1>
            <a href="{{ route('video-editor.create') }}"
                class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                + New Project
            </a>
        </div>

        @if(count($projects) > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($projects as $project)
                    <div class="bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition-shadow">
                        <h2 class="text-xl font-semibold mb-2 truncate">{{ $project['title'] }}</h2>
                        <p class="text-gray-500 text-sm mb-4">ID: {{ $project['session_id'] }}</p>
                        <p class="text-gray-400 text-xs mb-4">Updated: {{ date('M j, Y H:i', $project['updated_at']) }}</p>

                        <div class="flex justify-between items-center">
                            <a href="{{ route('video-editor.editor', $project['session_id']) }}"
                                class="text-blue-600 hover:text-blue-800 font-medium">
                                Open Editor &rarr;
                            </a>
                            <!-- Add more actions here like delete if needed -->
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-center py-20 bg-gray-50 rounded-lg border-2 border-dashed border-gray-300">
                <p class="text-gray-500 text-lg mb-4">No video projects found.</p>
                <a href="{{ route('video-editor.create') }}" class="text-blue-600 hover:text-blue-800 font-medium">Create your
                    first project</a>
            </div>
        @endif
    </div>
@endsection