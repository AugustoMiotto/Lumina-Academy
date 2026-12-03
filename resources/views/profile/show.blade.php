@extends('layouts.app')

@section('title', 'Meu Perfil — Lumina Academy')

@section('content')
    <section aria-labelledby="profile-heading">
        <div class="flex-between mb-1">
            <h1 id="profile-heading">Meu Perfil de Usuário</h1>
            <a href="{{ route('courses.index') }}" class="btn btn-outline">Ver Catálogo de Cursos</a>
        </div>

        {{-- Resumo das Informações e Tipo de Usuário --}}
        <article class="card" aria-labelledby="user-summary-heading">
            <div class="flex-between">
                <div>
                    <h2 id="user-summary-heading">{{ $user->name }}</h2>
                    <p class="text-sm">{{ $user->email }}</p>
                </div>
                <div class="flex-row">
                    @if($user->isAdmin())
                        <span class="badge">Tipo de Usuário: Administrador(a) Institucional</span>
                    @elseif($user->isMentor())
                        <span class="badge">Tipo de Usuário: Mentor(a) / Educador(a)</span>
                    @else
                        <span class="badge">Tipo de Usuário: Aprendiz (Estudante)</span>
                    @endif

                    @if($user->isMentor() || $user->isAdmin())
                        @if($user->verified_credentials)
                            <span class="badge">Credencial Institucional: Verificada ✓</span>
                        @else
                            <span class="badge">Credencial Institucional: Pendente</span>
                        @endif
                    @endif
                </div>
            </div>

            <div class="divider-top mt-1">
                <p><strong>Nível Educacional / Instituição:</strong> {{ $user->education_level ?: 'Não informado' }}</p>
                <p class="mt-05"><strong>Biografia / Área de Atuação:</strong> {{ $user->bio ?: 'Não informada' }}</p>
                <p class="mt-05 text-sm"><strong>Membro desde:</strong> {{ $user->created_at?->format('d/m/Y H:i') }}</p>
            </div>
        </article>

        {{-- Validação de Credenciais de Mentor --}}
        @if($user->isMentor() || $user->isAdmin())
            <section class="card" aria-labelledby="credentials-heading">
                <div class="flex-between mb-075">
                    <h2 id="credentials-heading">Credenciais Institucionais de Mentor</h2>
                    @if($user->verified_credentials)
                        <span class="badge">Status: Verificado ✓</span>
                    @else
                        <span class="badge">Status: Aguardando Validação</span>
                    @endif
                </div>
                <p class="text-sm mb-1">
                    Preencha ou atualize sua instituição/formação acadêmica e resumo profissional para validar seu selo de Mentor Verificado.
                </p>
                <form action="{{ route('mentor.credentials.submit') }}" method="POST">
                    @csrf
                    <div class="flex-row">
                        <div class="form-group">
                            <label for="cred_education_level">Instituição / Titulação Acadêmica *</label>
                            <input type="text" id="cred_education_level" name="education_level" value="{{ old('education_level', $user->education_level) }}" required minlength="3" maxlength="100" placeholder="Ex: Mestrado em Educação — UFPR">
                        </div>
                        <div class="form-group">
                            <label for="cred_bio">Currículo Resumido / Experiência Docente *</label>
                            <input type="text" id="cred_bio" name="bio" value="{{ old('bio', $user->bio) }}" required minlength="10" maxlength="1500" placeholder="Descreva sua atuação acadêmica/profissional...">
                        </div>
                    </div>
                    <button type="submit" class="btn">Validar / Atualizar Credenciais de Mentor</button>
                </form>
            </section>
        @endif

        {{-- Painel Admin para Validar Mentores --}}
        @if($user->isAdmin() && $mentorsList->isNotEmpty())
            <section class="card" aria-labelledby="admin-mentors-heading">
                <h2 class="mb-075" id="admin-mentors-heading">Gestão Institucional de Mentores</h2>
                @foreach($mentorsList as $mentorItem)
                    <div class="list-item flex-between">
                        <div>
                            <strong>{{ $mentorItem->name }}</strong> ({{ $mentorItem->email }})
                            <br>
                            <span class="text-sm">{{ $mentorItem->education_level ?: 'Sem instituição informada' }}</span>
                            @if($mentorItem->verified_credentials)
                                <span class="badge">Verificado ✓</span>
                            @else
                                <span class="badge">Pendente</span>
                            @endif
                        </div>
                        <form action="{{ route('admin.mentors.verify', $mentorItem) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-outline">
                                {{ $mentorItem->verified_credentials ? 'Revogar Selo' : 'Validar Mentor' }}
                            </button>
                        </form>
                    </div>
                @endforeach
            </section>
        @endif

        {{-- Meus Cursos Matriculados (Aprendiz) --}}
        <section class="card" aria-labelledby="my-enrollments-heading">
            <h2 class="mb-075" id="my-enrollments-heading">Minhas Matrículas em Cursos ({{ $user->enrollments->count() }})</h2>
            @forelse($user->enrollments as $enrollment)
                @if($enrollment->course)
                    <div class="list-item flex-between">
                        <div>
                            <strong><a href="{{ route('courses.show', $enrollment->course) }}">{{ $enrollment->course->title }}</a></strong>
                            <span class="badge">{{ $enrollment->progress }}%</span>
                            <span class="badge">
                                {{ $enrollment->isCompleted() || $enrollment->course->isFinished() ? 'Concluído ✓' : 'Em andamento' }}
                            </span>
                            <br>
                            <span class="text-sm">
                                Mentor(a): {{ $enrollment->course->mentor->name ?? 'N/A' }} |
                                Carga Horária: {{ $enrollment->course->workload_hours }}h |
                                Modalidade: {{ $enrollment->course->is_synchronous ? 'Síncrona' : 'Assíncrona' }}
                                @if($enrollment->course->ends_at)
                                    | Término: {{ $enrollment->course->ends_at->format('d/m/Y H:i') }}
                                @endif
                            </span>
                        </div>
                        <div class="flex-row">
                            @if($enrollment->progress === 100)
                                <a href="{{ route('courses.certificates.pdf', $enrollment->course) }}" class="btn">Baixar Certificado (PDF)</a>
                            @else
                                <a href="{{ route('courses.show', $enrollment->course) }}" class="btn btn-outline">Atualizar Progresso</a>
                                <form action="{{ route('enrollments.destroy', $enrollment) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline">Cancelar Matrícula</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endif
            @empty
                <p>Você ainda não está matriculado em nenhum curso.</p>
            @endforelse
        </section>

        {{-- Cursos e Mentorias que Ministro (Mentor / Admin) --}}
        @if($user->isMentor() || $user->isAdmin())
            <section class="card" aria-labelledby="my-mentored-courses-heading">
                <div class="flex-between mb-075">
                    <h2 id="my-mentored-courses-heading">Cursos e Mentorias que Ministro ({{ $user->mentoredCourses->count() }})</h2>
                    <a href="{{ route('mentor.courses.create') }}" class="btn">+ Novo Curso</a>
                </div>

                @forelse($user->mentoredCourses as $mentoredCourse)
                    <div class="list-item flex-between">
                        <div>
                            <strong><a href="{{ route('courses.show', $mentoredCourse) }}">{{ $mentoredCourse->title }}</a></strong>
                            @if($mentoredCourse->isFinished())
                                <span class="badge">Finalizado ✓</span>
                            @else
                                <span class="badge">Em andamento</span>
                            @endif
                            <span class="badge">{{ $mentoredCourse->is_synchronous ? 'Síncrono' : 'Assíncrono' }}</span>
                            <br>
                            <span class="text-sm">
                                Inscritos: {{ $mentoredCourse->enrollments_count }}{{ $mentoredCourse->hasLimitedVacancies() ? ' / ' . $mentoredCourse->max_students : ' (Vagas ilimitadas)' }}
                                @if($mentoredCourse->starts_at)
                                    | Início: {{ $mentoredCourse->starts_at->format('d/m/Y H:i') }}
                                @endif
                                @if($mentoredCourse->ends_at)
                                    | Término: {{ $mentoredCourse->ends_at->format('d/m/Y H:i') }}
                                @endif
                            </span>
                        </div>
                        <div class="flex-row">
                            <a href="{{ route('mentor.courses.edit', $mentoredCourse) }}" class="btn btn-outline">Editar</a>

                            @if(! $mentoredCourse->isFinished())
                                <form action="{{ route('mentor.courses.finish', $mentoredCourse) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn">Finalizar Curso</button>
                                </form>
                            @endif

                            <form action="{{ route('mentor.courses.destroy', $mentoredCourse) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline">Excluir</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p>Você ainda não publicou nenhum curso ou mentoria.</p>
                @endforelse
            </section>
        @endif

        {{-- Formulário de Edição de Dados do Perfil e Tipo de Usuário --}}
        <section class="card" aria-labelledby="edit-profile-heading">
            <h2 class="mb-075" id="edit-profile-heading">Editar Informações do Perfil e Tipo de Usuário</h2>

            <form action="{{ route('profile.update') }}" method="POST">
                @csrf
                @method('PUT')

                <div class="flex-row">
                    <div class="form-group">
                        <label for="name">Nome Completo *</label>
                        <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="255">
                    </div>

                    <div class="form-group">
                        <label for="email">E-mail *</label>
                        <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="255">
                    </div>
                </div>

                <div class="flex-row">
                    <div class="form-group">
                        <label for="role">Tipo de Usuário (Perfil) *</label>
                        <select id="role" name="role" required>
                            <option value="aprendiz" @selected(old('role', $user->role) === 'aprendiz')>Aprendiz (Estudante)</option>
                            <option value="mentor" @selected(old('role', $user->role) === 'mentor')>Mentor(a) / Educador(a)</option>
                            @if($user->isAdmin())
                                <option value="admin" @selected(old('role', $user->role) === 'admin')>Administrador(a)</option>
                            @endif
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="education_level">Nível Educacional / Instituição</label>
                        <input type="text" id="education_level" name="education_level" value="{{ old('education_level', $user->education_level) }}" maxlength="100">
                    </div>
                </div>

                <div class="form-group">
                    <label for="bio">Biografia / Área de Atuação</label>
                    <textarea id="bio" name="bio" rows="3" maxlength="1500">{{ old('bio', $user->bio) }}</textarea>
                </div>

                <div class="flex-row">
                    <div class="form-group">
                        <label for="password">Nova Senha (deixe em branco para manter a atual)</label>
                        <input type="password" id="password" name="password" minlength="8" autocomplete="new-password">
                    </div>

                    <div class="form-group">
                        <label for="password_confirmation">Confirmar Nova Senha</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" minlength="8" autocomplete="new-password">
                    </div>
                </div>

                <button type="submit" class="btn">Salvar Alterações do Perfil</button>
            </form>

            <div class="divider-top mt-1 flex-between">
                <span class="text-sm">Deseja encerrar e remover sua conta permanentemente?</span>
                <form action="{{ route('profile.destroy') }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline">Excluir Minha Conta</button>
                </form>
            </div>
        </section>
    </section>
@endsection
