@extends('layouts.app')

@php
    $iconPaths = [
        'currency-dollar' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1',
        'computer-desktop' => 'M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
        'shopping-cart' => 'M16 11V7a4 4 0 10-8 0v4M5 11h14l-1 9H6l-1-9',
        'users' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z',
        'printer' => 'M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z',
        'exclamation-triangle' => 'M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z',
        'document-text' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
    ];
@endphp

@section('content')
<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Abrir Chamado</h1>
            <p class="mt-2 text-gray-600">Selecione a area da sua solicitacao.</p>
        </div>

        @if($areas->isEmpty())
            <div class="rounded-lg border border-yellow-200 bg-yellow-50 p-4 text-yellow-800">
                Nenhuma area de solicitacao ativa foi encontrada. Contate o administrador para carregar os tipos de chamado.
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($areas as $area)
                    @php
                        $iconPath = $iconPaths[$area->icon] ?? $iconPaths['document-text'];
                        $iconColor = $area->color ?: '#3B82F6';
                    @endphp

                    <a href="{{ route('request-areas.show', $area->slug) }}"
                       class="bg-white rounded-lg shadow-md hover:shadow-lg transition-shadow duration-200 p-6 border border-gray-200 hover:border-gray-300">
                        <div class="flex items-center space-x-4">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg border-2"
                                  style="background-color: {{ $iconColor }}15; border-color: {{ $iconColor }}40;">
                                <svg class="h-6 w-6" style="color: {{ $iconColor }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $iconPath }}"></path>
                                </svg>
                            </span>

                            <div class="min-w-0 flex-1">
                                <h3 class="text-lg font-semibold text-gray-900">{{ $area->name }}</h3>
                                <p class="mt-1 text-sm text-gray-600">
                                    {{ $area->description }}
                                </p>
                            </div>

                            <span class="shrink-0 text-gray-400">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                </svg>
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
