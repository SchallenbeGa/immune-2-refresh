@extends('layouts.app_admin')

@section('content')
    <div class="container my-4">
        <a href="{{ route('chat.index') }}" class="btn btn-outline-primary mb-3">
            <i class="bi bi-arrow-left"></i> Retour au chat
        </a>

        <h2 class="mb-4"><i class="bi bi-speedometer2"></i> Tableau de bord des Statistiques</h2>

        {{-- Statistiques Résumées --}}
        <div class="row mb-4">
            <div class="col">
                <div class="card text-white bg-primary shadow">
                    <div class="card-body">
                        <h5 class="card-title">Visites Aujourd'hui</h5>
                        <p class="card-text display-6">{{ $visitsToday }}</p>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card text-white bg-success shadow">
                    <div class="card-body">
                        <h5 class="card-title">Cette Semaine</h5>
                        <p class="card-text display-6">{{ $visitsThisWeek }}</p>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card text-white bg-warning shadow">
                    <div class="card-body">
                        <h5 class="card-title">Ce Mois</h5>
                        <p class="card-text display-6">{{ $visitsThisMonth }}</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Graphiques --}}
        <div class="row mb-4">
            <div class="col-lg-6 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-light">
                        Visites par jour (30 derniers jours)
                    </div>
                    <div class="card-body">
                        <canvas id="visitsPerDayChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-light">
                        Méthodes HTTP utilisées
                    </div>
                    <div class="card-body">
                        <canvas id="httpMethodsChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-light">
                        Top 5 URLs visitées
                    </div>
                    <div class="card-body">
                        <canvas id="topUrlsChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-light">
                        Navigateurs les plus utilisés
                    </div>
                    <div class="card-body">
                        <canvas id="userAgentsChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-12 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-light">
                        Répartition géographique des visiteurs
                    </div>
                    <div class="card-body">
                        <canvas id="geoChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const visitsPerDayChart = new Chart(document.getElementById('visitsPerDayChart'), {
            type: 'line',
            data: @json($chartData['visits_per_day']),
            options: { responsive: true }
        });

        const httpMethodsChart = new Chart(document.getElementById('httpMethodsChart'), {
            type: 'doughnut',
            data: @json($chartData['http_methods']),
            options: { responsive: true }
        });

        const topUrlsChart = new Chart(document.getElementById('topUrlsChart'), {
            type: 'bar',
            data: @json($chartData['top_urls']),
            options: { responsive: true }
        });

        const userAgentsChart = new Chart(document.getElementById('userAgentsChart'), {
            type: 'pie',
            data: @json($chartData['user_agents']),
            options: { responsive: true }
        });

        const geoChart = new Chart(document.getElementById('geoChart'), {
            type: 'choropleth', // Utilisez un plugin si besoin
            data: @json($chartData['geo_data']),
            options: { responsive: true }
        });
    </script>
@endsection