@extends('layouts.app')

@section('title', 'Catálogo de Cursos e Mentorias — Lumina Academy')

@section('content')
    <section aria-labelledby="catalog-heading">
        <div class="flex-between mb-1">
            <h1 id="catalog-heading">Ofertas de Cursos e Mentorias</h1>
            @if(auth()->user()->isMentor() || auth()->user()->isAdmin())
                <a href="{{ route('mentor.courses.create') }}" class="btn">+ Nova Oferta</a>
            @endif
        </div>

        {{-- Formulário de Busca e Filtros --}}
        <form action="{{ route('courses.index') }}" method="GET" class="card" aria-label="Filtros de busca de cursos">
            <div class="flex-row">
                <div class="form-group">
                    <label for="search">Palavra-chave</label>
                    <input type="text" id="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Título, tema ou benefício...">
                </div>

                <div class="form-group">
                    <label for="category">Categoria</label>
                    <input type="text" id="category" name="category" value="{{ $filters['category'] ?? '' }}" placeholder="Ex: Tecnologia, Saúde...">
                </div>

                <div class="form-group">
                    <label for="language">Idioma</label>
                    <select id="language" name="language">
                        <option value="">Todos</option>
                        <option value="pt-BR" @selected(($filters['language'] ?? '') === 'pt-BR')>Português (pt-BR)</option>
                        <option value="es" @selected(($filters['language'] ?? '') === 'es')>Espanhol (es)</option>
                        <option value="en" @selected(($filters['language'] ?? '') === 'en')>Inglês (en)</option>
                        <option value="fr" @selected(($filters['language'] ?? '') === 'fr')>Francês (fr)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="max_workload">Carga Horária Máx. (h)</label>
                    <input type="number" id="max_workload" name="max_workload" min="1" value="{{ $filters['max_workload'] ?? '' }}" placeholder="Ex: 40">
                </div>

                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="">Todos</option>
                        <option value="published" @selected(($filters['status'] ?? '') === 'published')>Abertos / Em Andamento</option>
                        <option value="closed" @selected(($filters['status'] ?? '') === 'closed')>Finalizados</option>
                    </select>
                </div>
            </div>

            <div class="flex-row mt-05">
                <button type="submit" class="btn">Filtrar Ofertas</button>
                <a href="{{ route('courses.index') }}" class="btn btn-outline">Limpar Filtros</a>
            </div>
        </form>

        {{-- Listagem Paginada de Cursos --}}
        @forelse($courses as $course)
            @php
                $hasLimitedVacancies = $course->hasLimitedVacancies();
                $remainingVacancies = $hasLimitedVacancies ? max(0, $course->max_students - $course->enrollments_count) : null;
                $isEnrolled = (bool) ($course->is_enrolled ?? false);
            @endphp

            <article class="card" aria-labelledby="course-title-{{ $course->id }}">
                <div class="flex-between">
                    <h2 id="course-title-{{ $course->id }}">
                        <a href="{{ route('courses.show', $course) }}">{{ $course->title }}</a>
                    </h2>
                    <div>
                        @if($course->isFinished())
                            <span class="badge">Finalizado ✓</span>
                        @else
                            <span class="badge">Aberto</span>
                        @endif
                        <span class="badge">{{ $course->is_synchronous ? 'Síncrono' : 'Assíncrono' }}</span>
                        <span class="badge">{{ $course->category }}</span>
                        <span class="badge">{{ $course->language }}</span>
                        <span class="badge">{{ $course->workload_hours }}h</span>
                    </div>
                </div>

                <p class="my-05">{{ $course->description }}</p>

                @if($course->starts_at || $course->ends_at)
                    <p class="text-sm">
                        @if($course->starts_at)
                            <strong>Início:</strong> {{ $course->starts_at->format('d/m/Y H:i') }}
                        @endif
                        @if($course->ends_at)
                            | <strong>Término:</strong> {{ $course->ends_at->format('d/m/Y H:i') }}
                        @endif
                    </p>
                @endif

                <div class="flex-between mt-1 text-sm">
                    <div>
                        <strong>Mentor(a):</strong> {{ $course->mentor->name }}
                        @if($course->mentor->verified_credentials)
                            <span class="badge" title="Credencial Institucional Verificada">Verificado ✓</span>
                        @endif
                        |
                        @if($hasLimitedVacancies)
                            <strong>Vagas restantes:</strong> {{ $remainingVacancies }} / {{ $course->max_students }}
                        @else
                            <strong>Vagas ilimitadas</strong> ({{ $course->enrollments_count }} inscritos)
                        @endif
                        @if($course->evaluations_avg_rating)
                            | <strong>Avaliação:</strong> {{ number_format((float) $course->evaluations_avg_rating, 1) }}/5.0
                        @endif
                    </div>

                    <div class="flex-row">
                        @if($isEnrolled)
                            <button type="button" class="btn btn-outline" disabled>Inscrito ✓</button>
                            <a href="{{ route('courses.show', $course) }}" class="btn">Acessar Conteúdo</a>
                        @else
                            <a href="{{ route('courses.show', $course) }}" class="btn btn-outline">Ver Detalhes</a>

                            @if(! $course->isFinished() && $course->mentor_id !== auth()->id() && (! $hasLimitedVacancies || $remainingVacancies > 0))
                                <form action="{{ route('courses.enroll', $course) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn">Inscrever-se</button>
                                </form>
                            @elseif($course->isFinished())
                                <span class="badge">Curso Finalizado</span>
                            @elseif($hasLimitedVacancies && $remainingVacancies === 0)
                                <span class="badge">Vagas Esgotadas</span>
                            @endif
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="card">
                <p>Nenhuma oferta de curso ou mentoria encontrada para os filtros informados.</p>
            </div>
        @endforelse

        {{-- Paginação Servidor do Laravel --}}
        <div class="mt-1">
            {{ $courses->links() }}
        </div>
    </section>
@endsection
