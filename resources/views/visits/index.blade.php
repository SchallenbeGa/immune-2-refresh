@extends('layouts.app_admin')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-chart-geo@4.3.0/build/index.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/topojson-client@3"></script>
<script>
    const { Chart, registerables } = window;
    // Enregistrement manuel des contrôleurs spécifiques à chartjs-chart-geo
    Chart.register(
        ChartGeo.ChoroplethController,
        ChartGeo.ProjectionScale,
        ChartGeo.ColorScale,
        ChartGeo.GeoFeature
    );
</script>

@section('content')
    <div class="container my-4">
        <a href="{{ route('chat.index') }}" class="btn btn-outline-primary mb-3">
            <i class="bi bi-arrow-left"></i> Retour au chat
        </a>

        <h2 class="mb-4"><i class="bi bi-speedometer2"></i> Tableau de bord des Statistiques</h2>

        {{-- Statistiques Résumées --}}
        <style>
            .col {
                flex-basis: 0;
                -webkit-box-flex: 1;
                -ms-flex-positive: 1;
                flex-grow: 1;
                max-width: 100%;
                margin: 1rem;
            }

            .display-6,
            .card-title,
            .card-header {
                margin: 0.4rem;
            }
        </style>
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

        {{-- Admin Utilities --}}
        <div class="row mb-4" x-data="{ message: '', type: '' }">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="bi bi-tools"></i> Admin Utilities</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <h6>Import Translations</h6>
                                <p class="text-muted small">Import translations from <code>translations.json</code> file.
                                </p>
                                <button type="button" class="btn btn-primary"
                                    hx-post="{{ route('admin.utilities.import-translations') }}" hx-trigger="click"
                                    @click="message = ''; type = ''" @htmx:after-request="
                                            const response = JSON.parse($event.detail.xhr.response);
                                            message = response.message;
                                            type = response.success ? 'success' : 'danger';
                                            setTimeout(() => { message = ''; }, 5000);
                                        ">
                                    <i class="bi bi-file-earmark-arrow-up"></i> Import Translations
                                </button>
                            </div>
                            <div class="col-md-6 mb-3">
                                <h6>Generate Word Grids</h6>
                                <p class="text-muted small">Generate word puzzle grids from <code>words.json</code> file.
                                </p>
                                <button type="button" class="btn btn-success"
                                    hx-post="{{ route('admin.utilities.generate-word-grids') }}" hx-trigger="click"
                                    @click="message = ''; type = ''" @htmx:after-request="
                                            const response = JSON.parse($event.detail.xhr.response);
                                            message = response.message;
                                            type = response.success ? 'success' : 'danger';
                                            setTimeout(() => { message = ''; }, 5000);
                                        ">
                                    <i class="bi bi-grid-3x3-gap"></i> Generate Word Grids
                                </button>
                            </div>
                        </div>

                        <!-- Toast Notification -->
                        <div x-show="message" x-transition class="alert" :class="'alert-' + type" role="alert"
                            style="margin-top: 1rem;">
                            <span x-text="message"></span>
                        </div>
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
            <div class="col-lg-6 mb-4">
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


        fetch('https://unpkg.com/world-atlas/countries-50m.json')
            .then(res => res.json())
            .then(world => {
                const countries = ChartGeo.topojson.feature(world, world.objects.countries).features;
                console.log('Countries:', countries); // ✅ DOIT contenir un tableau d’objets avec .properties

                const chart = new Chart(document.getElementById('geoChart').getContext('2d'), {
                    type: 'choropleth',
                    data: {
                        labels: countries.filter(Boolean).map(d => d.properties.name),
                        datasets: [{
                            label: 'Visites',
                            outline: countries,
                            data: countries.map(d => ({
                                feature: d,
                                value: getCountryVisits(d.properties.name)
                            })),
                        }]
                    },
                    options: {
                        showOutline: true,
                        showGraticule: true,
                        scales: {
                            xy: {
                                projection: 'equalEarth'
                            },
                            color: {
                                display: true,
                                type: 'color',
                                position: 'right',
                                legend: {
                                    position: 'right'
                                }
                            }
                        },
                        plugins: {
                            tooltip: {
                                callbacks: {
                                    label: ctx => `${ctx.feature.properties.name}: ${ctx.raw.value} visite(s)`
                                }
                            }
                        }
                    }
                });

                function getCountryVisits(name) {
                    const data = @json($chartData['geo_data']);
                    console.log(data);
                    const index = data.labels.indexOf(name);
                    return index !== -1 ? data.datasets[0].data[index] : 0;
                }
            });
    </script>

    </script>
@endsection