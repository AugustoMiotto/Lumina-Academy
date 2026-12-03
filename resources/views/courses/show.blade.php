@extends('layouts.app')

@section('title', $course->title . ' — Lumina Academy')

@section('content')
    @php
        $hasLimitedVacancies = $course->hasLimitedVacancies();
        $remainingVacancies = $hasLimitedVacancies ? max(0, $course->max_students - $course->enrollments_count) : null;
    @endphp

    <article aria-labelledby="course-heading">
        <div class="card">
            <div class="flex-between">
                <h1 id="course-heading">{{ $course->title }}</h1>
                <div>
                    @if($course->isFinished())
                        <span class="badge">Curso Finalizado ✓</span>
                    @else
                        <span class="badge">Em Andamento / Aberto</span>
                    @endif
                    <span class="badge">{{ $course->is_synchronous ? 'Síncrono' : 'Assíncrono' }}</span>
                    <span class="badge">{{ $course->category }}</span>
                    <span class="badge">{{ $course->language }}</span>
                    <span class="badge">{{ $course->workload_hours }}h</span>
                </div>
            </div>

            <p class="my-1">{{ $course->description }}</p>

            @if($course->benefits)
                <p class="mb-1"><strong>Benefícios:</strong> {{ $course->benefits }}</p>
            @endif

            {{-- Cronograma / Datas e Horários Específicos --}}
            @if($course->starts_at || $course->ends_at || $course->finished_at)
                <div class="info-box mb-1">
                    <strong>Cronograma do Curso:</strong>
                    @if($course->starts_at)
                        <span>Início: <strong>{{ $course->starts_at->format('d/m/Y \à\s H:i') }}</strong></span>
                    @endif
                    @if($course->ends_at)
                        <span> | Término Programado: <strong>{{ $course->ends_at->format('d/m/Y \à\s H:i') }}</strong></span>
                    @endif
                    @if($course->finished_at)
                        <span> | Finalizado em: <strong>{{ $course->finished_at->format('d/m/Y \à\s H:i') }}</strong></span>
                    @endif
                </div>
            @endif

            <div class="flex-between divider-top">
                <div>
                    <strong>Mentor(a):</strong> {{ $course->mentor->name }}
                    @if($course->mentor->education_level)
                        ({{ $course->mentor->education_level }})
                    @endif
                    @if($course->mentor->verified_credentials)
                        <span class="badge">Credencial Institucional Verificada ✓</span>
                    @endif
                    <br>
                    @if($hasLimitedVacancies)
                        <strong>Vagas:</strong> {{ $course->enrollments_count }} / {{ $course->max_students }} inscritos ({{ $remainingVacancies }} restantes)
                    @else
                        <strong>Vagas ilimitadas</strong> ({{ $course->enrollments_count }} inscritos)
                    @endif
                    @if($userEnrollment)
                        | <span class="badge">Progresso: {{ $userEnrollment->progress }}%</span>
                    @endif
                </div>

                <div class="flex-row">
                    @if($userEnrollment)
                        <button type="button" class="btn btn-outline" disabled>Inscrito ✓</button>
                        @if($userEnrollment->progress < 100 && ! $course->isFinished())
                            <form action="{{ route('enrollments.destroy', $userEnrollment) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline">Cancelar Matrícula</button>
                            </form>
                        @endif
                    @elseif(! $course->isFinished() && $course->mentor_id !== auth()->id() && (! $hasLimitedVacancies || $remainingVacancies > 0))
                        <form action="{{ route('courses.enroll', $course) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn">Inscrever-se neste Curso</button>
                        </form>
                    @elseif($hasLimitedVacancies && $remainingVacancies === 0 && ! $course->isFinished())
                        <span class="badge">Vagas Esgotadas</span>
                    @endif
                </div>
            </div>

            {{-- Link da Sessão Virtual --}}
            @if($course->meeting_link)
                <div class="info-box">
                    <strong>Sessão Virtual Síncrona:</strong>
                    <a href="{{ $course->meeting_link }}" target="_blank" rel="noopener noreferrer">{{ $course->meeting_link }}</a>
                </div>
            @endif

            {{-- Área do Aluno: Progresso e Certificado de Conclusão --}}
            @if($userEnrollment)
                <div class="divider-top mt-1">
                    <h3>Seu Progresso e Certificação</h3>

                    <div class="my-075">
                        <div class="flex-between mb-075">
                            <span>Progresso atual no curso:</span>
                            <strong>{{ $userEnrollment->progress }}%</strong>
                        </div>
                        <progress class="w-full" value="{{ $userEnrollment->progress }}" max="100">{{ $userEnrollment->progress }}%</progress>
                    </div>

                    <div class="flex-row mt-05">
                        <form action="{{ route('enrollments.progress', $userEnrollment) }}" method="POST" class="flex-row">
                            @csrf
                            @method('PATCH')
                            <label for="progress" class="mb-0">Atualizar etapa:</label>
                            <select id="progress" name="progress" style="width: auto;">
                                @foreach([0, 5, 10, 25, 50, 75, 90, 100] as $step)
                                    <option value="{{ $step }}" @selected($userEnrollment->progress === $step)>{{ $step }}%</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-outline">Salvar Progresso</button>
                        </form>

                        @if($userEnrollment->progress < 100)
                            <form action="{{ route('enrollments.progress', $userEnrollment) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="progress" value="100">
                                <button type="submit" class="btn">Marcar como visto (100%)</button>
                            </form>
                        @endif
                    </div>

                    @if($userEnrollment->progress === 100)
                        <div class="info-box">
                            <p class="mb-075"><strong>Parabéns!</strong> Você concluiu 100% deste curso e já pode baixar seu certificado em PDF.</p>
                            <div class="flex-row">
                                <a href="{{ route('courses.certificates.pdf', $course) }}" class="btn">Baixar Certificado (PDF)</a>

                                <form action="{{ route('courses.certificates.store', $course) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-outline">Validar Certificado Online</button>
                                </form>
                            </div>
                        </div>
                    @else
                        <p class="text-sm mt-05">Ao atingir <strong>100% de progresso</strong> (ou quando o mentor finalizar o curso), o botão para baixar o certificado em PDF será liberado aqui.</p>
                    @endif
                </div>
            @endif

            {{-- Painel de Controle do Mentor Criador (Editar, Finalizar, Excluir) --}}
            @if(auth()->id() === $course->mentor_id)
                <div class="divider-top mt-1 flex-between">
                    <strong>Gestão da Oferta (Criador do Curso):</strong>
                    <div class="flex-row">
                        <a href="{{ route('mentor.courses.edit', $course) }}" class="btn btn-outline">Editar Curso</a>

                        @if(! $course->isFinished())
                            <form action="{{ route('mentor.courses.finish', $course) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn">Finalizar Curso Agora (Liberar Certificados)</button>
                            </form>
                        @endif

                        <form action="{{ route('mentor.courses.destroy', $course) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline">Excluir Curso</button>
                        </form>
                    </div>
                </div>
            @endif
        </div>

        {{-- Gestão de Alunos Matriculados (visível apenas para o Mentor Criador do Curso) --}}
        @if(auth()->id() === $course->mentor_id)
            <section class="card" aria-labelledby="enrolled-students-heading">
                <h2 class="mb-075" id="enrolled-students-heading">
                    Alunos Inscritos ({{ $course->enrollments->count() }}{{ $hasLimitedVacancies ? ' / ' . $course->max_students : ' — Vagas ilimitadas' }})
                </h2>
                @forelse($course->enrollments as $enrollmentItem)
                    <div class="list-item flex-between">
                        <div>
                            <strong>{{ $enrollmentItem->user->name }}</strong> ({{ $enrollmentItem->user->email }})
                            <span class="badge">{{ $enrollmentItem->progress }}%</span>
                            <span class="badge">{{ $enrollmentItem->isCompleted() ? 'Concluído ✓' : 'Em andamento' }}</span>
                        </div>
                        <div class="flex-row">
                            @if(! $enrollmentItem->isCompleted())
                                <form action="{{ route('mentor.enrollments.complete', $enrollmentItem) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn">Concluir Matrícula do Aluno</button>
                                </form>
                            @endif

                            <form action="{{ route('enrollments.destroy', $enrollmentItem) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline">Remover</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p>Nenhum aprendiz inscrito neste curso até o momento.</p>
                @endforelse
            </section>
        @endif

        {{-- Materiais Abertos do Curso --}}
        <section class="card" aria-labelledby="materials-course-heading">
            <div class="flex-between mb-075">
                <h2 id="materials-course-heading">Materiais Abertos do Curso</h2>
                @if(auth()->id() === $course->mentor_id || auth()->user()->isAdmin())
                    <a href="{{ route('mentor.oer.create', ['course_id' => $course->id]) }}" class="btn btn-outline">+ Adicionar Material</a>
                @endif
            </div>
            @forelse($course->oerMaterials as $material)
                <div class="list-item flex-between">
                    <div>
                        <strong>{{ $material->title }}</strong> — {{ $material->description }}
                        <div>
                            <a href="{{ $material->file_path_or_url }}" target="_blank" rel="noopener noreferrer">Acessar Recurso</a>
                        </div>
                    </div>
                    @if(auth()->id() === $material->uploader_id || auth()->user()->isAdmin())
                        <div class="flex-row">
                            <a href="{{ route('mentor.oer.edit', $material) }}" class="btn btn-outline">Editar</a>
                            <form action="{{ route('mentor.oer.destroy', $material) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline">Excluir</button>
                            </form>
                        </div>
                    @endif
                </div>
            @empty
                <p>Nenhum material aberto vinculado a este curso até o momento.</p>
            @endforelse
        </section>

        {{-- Coautorias de Projetos Reconhecidas --}}
        <section class="card" aria-labelledby="coauthorship-heading">
            <h2 class="mb-075" id="coauthorship-heading">Reconhecimento Mútuo de Coautoria</h2>
            @forelse($course->coauthorships as $coauthorship)
                <div class="list-item flex-between">
                    <div>
                        <strong>Coautor(a):</strong> {{ $coauthorship->coauthor->name }}
                        <p>{{ $coauthorship->contribution_description }}</p>
                    </div>
                    @if(auth()->id() === $course->mentor_id || auth()->id() === $coauthorship->coauthor_id || auth()->user()->isAdmin())
                        <form action="{{ route('mentor.coauthorships.destroy', $coauthorship) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline">Remover</button>
                        </form>
                    @endif
                </div>
            @empty
                <p>Nenhuma coautoria registrada neste curso ainda.</p>
            @endforelse

            @if(auth()->id() === $course->mentor_id || auth()->user()->isAdmin())
                <form class="mt-1 divider-top" action="{{ route('mentor.courses.coauthorships.store', $course) }}" method="POST">
                    @csrf
                    <h3>Registrar Coautoria de Aprendiz</h3>
                    @if($course->enrollments->isNotEmpty())
                        <div class="flex-row">
                            <div class="form-group">
                                <label for="coauthor_id">Selecionar Aprendiz Matriculado *</label>
                                <select id="coauthor_id" name="coauthor_id" required>
                                    @foreach($course->enrollments as $enrollmentOption)
                                        <option value="{{ $enrollmentOption->user_id }}">
                                            {{ $enrollmentOption->user->name }} ({{ $enrollmentOption->user->email }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="contribution_description">Descrição da Contribuição no Projeto * (mín. 15 caracteres)</label>
                                <input type="text" id="contribution_description" name="contribution_description" required minlength="15" placeholder="Descreva a entrega conjunta...">
                            </div>
                        </div>
                        <button type="submit" class="btn">Registrar Coautoria</button>
                    @else
                        <p class="text-sm">É necessário ter pelo menos um aprendiz inscrito no curso para registrar coautoria.</p>
                    @endif
                </form>
            @endif
        </section>

        {{-- Avaliações e Comentários --}}
        <section class="card" aria-labelledby="evaluations-heading">
            <h2 class="mb-075" id="evaluations-heading">Avaliações do Curso</h2>

            @if($userEnrollment)
                <form class="form-divider" action="{{ route('courses.evaluations.store', $course) }}" method="POST">
                    @csrf
                    <div class="flex-row">
                        <div class="form-group">
                            <label for="rating">Nota (1 a 5 estrelas) *</label>
                            <select id="rating" name="rating" required>
                                <option value="5">5 — Excelente</option>
                                <option value="4">4 — Muito Bom</option>
                                <option value="3">3 — Bom</option>
                                <option value="2">2 — Regular</option>
                                <option value="1">1 — Insuficiente</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="professional_utility">Este curso teve utilidade? *</label>
                            <select id="professional_utility" name="professional_utility" required>
                                <option value="sim">Sim</option>
                                <option value="parcialmente">Parcialmente</option>
                                <option value="nao">Não</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="comment">Comentário (Opcional)</label>
                        <textarea id="comment" name="comment" rows="2" maxlength="1000" placeholder="Compartilhe sua experiência com a comunidade..."></textarea>
                    </div>

                    <button type="submit" class="btn">Salvar Avaliação</button>
                </form>
            @endif

            @php
                $utilityLabels = [
                    'sim' => 'Utilidade: Sim',
                    'parcialmente' => 'Utilidade: Parcialmente',
                    'nao' => 'Utilidade: Não',
                ];
            @endphp

            @forelse($course->evaluations as $evaluation)
                <div class="list-item flex-between">
                    <div>
                        <strong>{{ $evaluation->user->name }}</strong>
                        <span class="badge">Nota: {{ $evaluation->rating }}/5</span>
                        <span class="badge">{{ $utilityLabels[$evaluation->professional_utility] ?? 'Utilidade: ' . ucfirst((string) $evaluation->professional_utility) }}</span>
                        @if($evaluation->comment)
                            <p class="mt-025">{{ $evaluation->comment }}</p>
                        @endif
                    </div>
                    @if(auth()->id() === $evaluation->user_id || auth()->id() === $course->mentor_id || auth()->user()->isAdmin())
                        <form action="{{ route('evaluations.destroy', $evaluation) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline">Excluir</button>
                        </form>
                    @endif
                </div>
            @empty
                <p>Este curso ainda não possui avaliações.</p>
            @endforelse
        </section>
    </article>
@endsection
