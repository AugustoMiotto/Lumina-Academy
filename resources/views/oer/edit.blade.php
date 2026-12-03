@extends('layouts.app')

@section('title', 'Editar Material Aberto — Lumina Academy')

@section('content')
    <section aria-labelledby="edit-material-heading">
        <div class="flex-between mb-1">
            <h1 id="edit-material-heading">Editar Material Aberto</h1>
            <a href="{{ route('oer.index') }}" class="btn btn-outline">Voltar ao Acervo</a>
        </div>

        <form action="{{ route('mentor.oer.update', $material) }}" method="POST" class="card">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label for="title">Título do Material *</label>
                <input type="text" id="title" name="title" value="{{ old('title', $material->title) }}" required minlength="3" maxlength="180">
            </div>

            <div class="form-group">
                <label for="description">Descrição Pedagógica *</label>
                <textarea id="description" name="description" rows="3" required minlength="10">{{ old('description', $material->description) }}</textarea>
            </div>

            <div class="form-group">
                <label for="file_path_or_url">URL ou Caminho do Arquivo *</label>
                <input type="text" id="file_path_or_url" name="file_path_or_url" value="{{ old('file_path_or_url', $material->file_path_or_url) }}" required>
            </div>

            <div class="form-group">
                <label for="course_id">Curso Associado (Opcional)</label>
                <select id="course_id" name="course_id">
                    <option value="">Nenhum (Material Geral no Acervo Gratuito)</option>
                    @foreach($courses ?? [] as $courseOption)
                        <option value="{{ $courseOption->id }}" @selected((int) old('course_id', $material->course_id) === $courseOption->id)>
                            {{ $courseOption->title }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex-row mt-1">
                <button type="submit" class="btn">Salvar Alterações</button>
                <a href="{{ route('oer.index') }}" class="btn btn-outline">Cancelar</a>
            </div>
        </form>
    </section>
@endsection
