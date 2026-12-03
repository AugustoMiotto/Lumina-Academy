@extends('layouts.app')

@section('title', 'Publicar Material Aberto — Lumina Academy')

@section('content')
    <section aria-labelledby="create-material-heading">
        <div class="flex-between mb-1">
            <h1 id="create-material-heading">Publicar Material Aberto</h1>
            <a href="{{ route('oer.index') }}" class="btn btn-outline">Voltar ao Acervo</a>
        </div>

        <form action="{{ route('mentor.oer.store') }}" method="POST" class="card">
            @csrf

            <div class="form-group">
                <label for="title">Título do Material *</label>
                <input type="text" id="title" name="title" value="{{ old('title') }}" required minlength="3" maxlength="180">
            </div>

            <div class="form-group">
                <label for="description">Descrição Pedagógica *</label>
                <textarea id="description" name="description" rows="3" required minlength="10">{{ old('description') }}</textarea>
            </div>

            <div class="form-group">
                <label for="file_path_or_url">URL ou Caminho do Arquivo *</label>
                <input type="text" id="file_path_or_url" name="file_path_or_url" value="{{ old('file_path_or_url') }}" required placeholder="https://...">
            </div>

            <div class="form-group">
                <label for="course_id">Curso Associado (Opcional)</label>
                <select id="course_id" name="course_id">
                    <option value="">Nenhum (Material Geral no Acervo Gratuito)</option>
                    @foreach($courses ?? [] as $courseOption)
                        <option value="{{ $courseOption->id }}" @selected((int) old('course_id', request('course_id')) === $courseOption->id)>
                            {{ $courseOption->title }}
                        </option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="btn">Publicar Material</button>
        </form>
    </section>
@endsection
