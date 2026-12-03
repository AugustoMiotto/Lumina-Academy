@extends('layouts.app')

@section('title', 'Meus Certificados — Lumina Academy')

@section('content')
    <section aria-labelledby="certs-heading">
        <h1 class="mb-1" id="certs-heading">Meus Certificados de Conclusão</h1>

        @forelse($certificates as $certificate)
            <article class="card flex-between">
                <div>
                    <h2>{{ $certificate->course->title }}</h2>
                    <p>
                        <strong>Carga Horária:</strong> {{ $certificate->course->workload_hours }}h |
                        <strong>Mentor(a):</strong> {{ $certificate->course->mentor->name }}
                    </p>
                    <p class="text-sm"><strong>Hash de Verificação:</strong> <code>{{ $certificate->hash_code }}</code></p>
                </div>
                <div class="flex-row">
                    <a href="{{ route('courses.certificates.pdf', $certificate->course) }}" class="btn">Baixar PDF</a>
                    <a href="{{ route('certificates.show', $certificate->hash_code) }}" class="btn btn-outline">Visualizar Online</a>
                </div>
            </article>
        @empty
            <div class="card">
                <p>Você ainda não possui certificados emitidos.</p>
            </div>
        @endforelse

        <div class="mt-1">
            {{ $certificates->links() }}
        </div>
    </section>
@endsection
