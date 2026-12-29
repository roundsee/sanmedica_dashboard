@extends('layouts.app')

@section('content')
  @include('dashboard.partials.header')

  <!-- =================================================================== -->
  <!-- MAIN CONTENT CONTAINER                                              -->
  <!-- =================================================================== -->
  <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-7 sm:py-9">
    @include('dashboard.partials.laba-rugi')
    @include('dashboard.partials.cashflow')
    @include('dashboard.partials.aging-hutang')
    @include('dashboard.partials.aging-piutang')
  </main>

  @include('dashboard.partials.overlays')
@endsection

@push('scripts')
  <script>
    window.DASHBOARD_DATA = {{ Illuminate\Support\Js::from($payload) }};
    window.DASHBOARD_CONFIG = {{ Illuminate\Support\Js::from($config) }};
  </script>
@endpush
