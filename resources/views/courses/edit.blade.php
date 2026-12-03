@extends('layouts.app')

@section('title', 'Editar Curso — ' . $course->title)

@section('content')
    <section aria-labelledby="edit-course-heading">
        <div class="flex-between mb-1">
            <h1 id="edit-course-heading">Editar Oferta de Curso / Mentoria</h1>
            <a href="{{ route('courses.show', $course) }}" class="btn btn-outline">Voltar ao Curso</a>
        </div>

        <form action="{{ route('mentor.courses.update', $course) }}" method="POST" class="card">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label for="title">Título da Oferta *</label>
                <input type="text" id="title" name="title" value="{{ old('title', $course->title) }}" required minlength="3" maxlength="180">
            </div>

            <div class="flex-row">
                <div class="form-group">
                    <label for="category">Categoria *</label>
                    <input type="text" id="category" name="category" value="{{ old('category', $course->category) }}" required maxlength="100">
                </div>

                <div class="form-group">
                    <label for="language">Idioma *</label>
                    <select id="language" name="language" required>
                        <option value="pt-BR" @selected(old('language', $course->language) === 'pt-BR')>Português (pt-BR)</option>
                        <option value="es" @selected(old('language', $course->language) === 'es')>Espanhol (es)</option>
                        <option value="en" @selected(old('language', $course->language) === 'en')>Inglês (en)</option>
                        <option value="fr" @selected(old('language', $course->language) === 'fr')>Francês (fr)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="workload_hours">Carga Horária (horas) *</label>
                    <input type="number" id="workload_hours" name="workload_hours" value="{{ old('workload_hours', $course->workload_hours) }}" required min="1" max="1000">
                </div>
            </div>

            <div class="flex-row">
                <div class="form-group">
                    <label for="is_synchronous">Modalidade do Curso *</label>
                    <select id="is_synchronous" name="is_synchronous" required>
                        <option value="0" @selected((string) old('is_synchronous', $course->is_synchronous ? '1' : '0') === '0')>Assíncrono (Vagas ilimitadas)</option>
                        <option value="1" @selected((string) old('is_synchronous', $course->is_synchronous ? '1' : '0') === '1')>Síncrono (Vagas limitadas)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="max_students">Limite de Vagas (obrigatório para cursos síncronos)</label>
                    <input type="number" id="max_students" name="max_students" value="{{ old('max_students', $course->max_students) }}" min="1" max="500" placeholder="Deixe vazio se for assíncrono">
                </div>
            </div>

            <div class="flex-row">
                <div class="form-group">
                    <label for="starts_at">Data e Horário de Início</label>
                    <input type="datetime-local" id="starts_at" name="starts_at" value="{{ old('starts_at', $course->starts_at?->format('Y-m-d\TH:i')) }}">
                </div>

                <div class="form-group">
                    <label for="ends_at">Data e Horário de Término (Finalização Automática)</label>
                    <input type="datetime-local" id="ends_at" name="ends_at" value="{{ old('ends_at', $course->ends_at?->format('Y-m-d\TH:i')) }}">
                </div>

                <div class="form-group">
                    <label for="status">Status do Curso *</label>
                    <select id="status" name="status" required>
                        <option value="published" @selected(old('status', $course->status) === 'published')>Aberto / Em Andamento</option>
                        <option value="closed" @selected(old('status', $course->status) === 'closed')>Finalizado / Encerrado</option>
                        <option value="draft" @selected(old('status', $course->status) === 'draft')>Rascunho</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="description">Descrição Detalhada *</label>
                <textarea id="description" name="description" rows="4" required minlength="10">{{ old('description', $course->description) }}</textarea>
            </div>

            <div class="form-group">
                <label for="benefits">Benefícios para o Aprendiz (Opcional)</label>
                <textarea id="benefits" name="benefits" rows="2">{{ old('benefits', $course->benefits) }}</textarea>
            </div>

            <div class="form-group">
                <label for="meeting_link">Link da Sessão Virtual Síncrona — Meet/Zoom (Opcional)</label>
                <input type="url" id="meeting_link" name="meeting_link" value="{{ old('meeting_link', $course->meeting_link) }}">
            </div>

            <div class="mt-1 flex-row">
                <button type="submit" class="btn">Salvar Alterações</button>
                <a href="{{ route('courses.show', $course) }}" class="btn btn-outline">Cancelar</a>
            </div>
        </form>
    </section>
@endsection
