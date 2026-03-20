@extends('layouts.app_admin')

@section('content')
    @php
        $user = auth()->user();
        $apiToken = $user ? $user->createToken('SceneChat')->plainTextToken : '';
        $userId = $user ? $user->id : 'guest';
    @endphp
    <meta name="api-token" content="{{ $apiToken }}">
    <meta name="user-id" content="{{ $userId }}">
    <script>
        window.AUTH_USER_ID = "{{ $userId }}";
        window.AUTH_TOKEN = "{{ $apiToken }}";
    </script>

    <style>
        /* Force remove navbar and padding for immersive mode */
        nav.navbar,
        #navbar-mobile {
            display: none !important;
        }

        body,
        html {
            margin: 0;
            padding: 0;
            overflow: hidden;
            width: 100%;
            height: 100%;
        }

        #app-body {
            padding: 0 !important;
            margin: 0 !important;
        }
    </style>
    <div class="container-fluid p-0">
        <div class="bg-dark" id="scene-canvas-container" data-workflow-id="{{ $workflow_id }}"
            style="position: fixed !important; top: 0 !important; left: 0 !important; width: 100vw !important; height: 100vh !important; z-index: 9999 !important;">
            <!-- 3D Canvas will be injected here by scene.js -->



            <!-- HUD: Chat Logs (Bottom Left) -->
            <div id="scene-logs-container" class="position-absolute p-3"
                style="bottom: 0; left: 0; z-index: 10; width: 450px; max-width: 100%; position:absolute; color:white; pointer-events: auto;">
                <div id="scene-logs" class="text-white p-2 font-weight-bold"
                    style="background: linear-gradient(to top, rgba(0,0,0,0.9), rgba(0,0,0,0.4)); border-radius: 8px; max-height: 400px; overflow-y: auto; text-shadow: 1px 1px 2px black;">
                    <div style=" opacity: 0.7">> System initialized...</div>
                </div>
            </div>

            <!-- HUD: Controls Hint + Experiment Stats (Top Right) -->
            <div class="position-absolute text-white-50 small p-3"
                style="top: 0; right: 0; z-index: 10; pointer-events: none;position:absolute;width: 100%;">
                <!-- Controls -->
                <div class="mb-3">
                    <!-- return button -->
                    <button onclick="history.back()" class="btn btn-dark btn-sm" style="pointer-events: auto;"><i
                            class="bi bi-arrow-left"></i></button>
                    <span class="badge badge-dark p-2 ml-1 border border-secondary">WASD</span>
                    <span class="badge badge-dark p-2 ml-1 border border-secondary">SPACE</span>
                    <span class="badge badge-dark p-2 ml-1 border border-secondary">T Chat</span>
                    <span class="badge badge-dark p-2 ml-1 border border-secondary">L Light</span>
                    <span class="badge badge-dark p-2 ml-1 border border-secondary">ESC Pause</span>
                </div>
                <!-- Experiment Stats -->
                <div class="bg-dark p-3 rounded border border-secondary" style="min-width: 200px; opacity: 0.9;">
                    <div class="d-flex justify-content-between"><span>Duration:</span> <span
                            id="stat-duration">0:00:00</span></div>
                    <div class="d-flex justify-content-between"><span>Ticks:</span> <span id="stat-ticks">0</span></div>
                    <div class="d-flex justify-content-between"><span>Conversations:</span> <span
                            id="stat-conversations">0</span></div>
                    <div class="d-flex justify-content-between"><span>Agents:</span> <span id="stat-agents">3</span></div>
                    <div class="d-flex justify-content-between"><span>Avg Mood:</span> <span id="stat-avg-mood">--</span>
                    </div>
                </div>
            </div>

            <!-- Hotbar (Bottom Center) -->
            <div id="build-hotbar" class="position-absolute d-flex justify-content-center"
                style="bottom: 20px; left: 50%; transform: translateX(-50%); z-index: 50; pointer-events: none;">
                <div class="d-flex bg-dark p-2 rounded border border-secondary"
                    style="box-shadow: 0 4px 15px rgba(0,0,0,0.5);">
                    <div class="hotbar-slot border-white border-2 m-1 rounded"
                        style="width: 50px; height: 50px; background-color: #8b5a2b; position: relative;">
                        <span class="position-absolute text-white font-weight-bold"
                            style="top: 2px; left: 4px; font-size: 12px; text-shadow: 1px 1px 2px black;">1</span>
                    </div>
                    <div class="hotbar-slot border border-secondary m-1 rounded"
                        style="width: 50px; height: 50px; background-color: #808080; position: relative;">
                        <span class="position-absolute text-white font-weight-bold"
                            style="top: 2px; left: 4px; font-size: 12px; text-shadow: 1px 1px 2px black;">2</span>
                    </div>
                    <div class="hotbar-slot border border-secondary m-1 rounded"
                        style="width: 50px; height: 50px; background-color: #5C4033; position: relative;">
                        <span class="position-absolute text-white font-weight-bold"
                            style="top: 2px; left: 4px; font-size: 12px; text-shadow: 1px 1px 2px black;">3</span>
                    </div>
                    <div class="hotbar-slot border border-secondary m-1 rounded"
                        style="width: 50px; height: 50px; background-color: #228B22; position: relative;">
                        <span class="position-absolute text-white font-weight-bold"
                            style="top: 2px; left: 4px; font-size: 12px; text-shadow: 1px 1px 2px black;">4</span>
                    </div>
                </div>
            </div>

            <!-- Immersive Chat Overlay -->
            <div id="chat-overlay"
                style="display: none; position: absolute; bottom: 100px; left: 50%; transform: translateX(-50%); width: 600px; z-index: 2000;">
                <div class="bg-dark rounded px-3 py-2 border border-success" style="box-shadow: 0 0 20px rgba(0,0,0,0.5);">
                    <input type="text" id="immersive-chat-input" class="form-control bg-transparent text-white border-0"
                        style="box-shadow: none; font-size: 1.2rem;"
                        placeholder="Say something to the team... (Press Enter)">
                </div>
            </div>
        </div>
    </div>

    @vite(['resources/js/scene.js'])
@endsection