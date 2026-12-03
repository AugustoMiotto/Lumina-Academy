<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Evaluation;
use App\Models\OerMaterial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LuminaMvpTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_materials_repository_loads_without_technical_jargon(): void
    {
        $response = $this->get(route('oer.index'));
        $response->assertStatus(200);
        $response->assertSee('Acervo Gratuito de Materiais Abertos');
        $response->assertDontSee('OER');
        $response->assertDontSee('RF0');
    }

    public function test_synchronous_and_asynchronous_course_creation_and_vacancy_rules(): void
    {
        $mentor = User::factory()->verifiedMentor()->create();
        $student1 = User::factory()->create(['role' => User::ROLE_APRENDIZ]);
        $student2 = User::factory()->create(['role' => User::ROLE_APRENDIZ]);
        $student3 = User::factory()->create(['role' => User::ROLE_APRENDIZ]);

        // Curso síncrono exige max_students >= 1
        $this->actingAs($mentor)
            ->post(route('mentor.courses.store'), [
                'title' => 'Curso Síncrono Sem Vagas',
                'description' => 'Descrição detalhada com mais de dez caracteres.',
                'workload_hours' => 10,
                'language' => 'pt-BR',
                'category' => 'Tecnologia',
                'is_synchronous' => '1',
                'max_students' => null,
            ])
            ->assertSessionHasErrors('max_students');

        // Curso assíncrono força max_students = null mesmo se algum valor for enviado
        $this->actingAs($mentor)
            ->post(route('mentor.courses.store'), [
                'title' => 'Curso Assíncrono Aberto',
                'description' => 'Descrição detalhada com mais de dez caracteres.',
                'workload_hours' => 15,
                'language' => 'pt-BR',
                'category' => 'Educação',
                'is_synchronous' => '0',
                'max_students' => 5,
            ])
            ->assertRedirect();

        $asyncCourse = Course::query()->where('title', 'Curso Assíncrono Aberto')->firstOrFail();
        $this->assertFalse($asyncCourse->is_synchronous);
        $this->assertNull($asyncCourse->max_students);

        // Múltiplos alunos podem se inscrever no curso assíncrono (vagas ilimitadas)
        $this->actingAs($student1)->post(route('courses.enroll', $asyncCourse))->assertSessionHas('success');
        $this->actingAs($student2)->post(route('courses.enroll', $asyncCourse))->assertSessionHas('success');
        $this->actingAs($student3)->post(route('courses.enroll', $asyncCourse))->assertSessionHas('success');

        $this->assertDatabaseCount('enrollments', 3);

        // Listagem mostra "Vagas ilimitadas" e botão dinâmico "Inscrito ✓" para student1
        $this->actingAs($student1)
            ->get(route('courses.index'))
            ->assertStatus(200)
            ->assertSee('Vagas ilimitadas')
            ->assertSee('Inscrito ✓')
            ->assertSee('Acessar Conteúdo');
    }

    public function test_any_mentor_can_create_edit_finish_and_delete_course(): void
    {
        $mentor = User::factory()->create([
            'role' => User::ROLE_MENTOR,
            'verified_credentials' => false,
        ]);

        $startsAt = now()->addDay()->format('Y-m-d\TH:i');
        $endsAt = now()->addDays(5)->format('Y-m-d\TH:i');

        $payload = [
            'title' => 'Arquitetura Web para Regiões Remotas',
            'description' => 'Curso completo sobre otimização extrema de banda e segurança web.',
            'benefits' => 'Domínio de SSR e boas práticas.',
            'workload_hours' => 30,
            'language' => 'pt-BR',
            'category' => 'Tecnologia',
            'is_synchronous' => '1',
            'max_students' => 10,
            'meeting_link' => 'https://meet.google.com/abc-defg-hij',
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
        ];

        $this->actingAs($mentor)
            ->post(route('mentor.courses.store'), $payload)
            ->assertRedirect();

        $course = Course::query()->where('title', 'Arquitetura Web para Regiões Remotas')->firstOrFail();
        $this->assertTrue($course->is_synchronous);
        $this->assertSame(10, $course->max_students);

        // Editar curso
        $this->actingAs($mentor)
            ->put(route('mentor.courses.update', $course), array_merge($payload, [
                'title' => 'Arquitetura Web Atualizada',
            ]))
            ->assertRedirect(route('courses.show', $course));

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'title' => 'Arquitetura Web Atualizada',
        ]);

        // Finalizar curso manualmente
        $this->actingAs($mentor)
            ->post(route('mentor.courses.finish', $course))
            ->assertRedirect(route('courses.show', $course));

        $course->refresh();
        $this->assertTrue($course->isFinished());

        // Excluir curso (SoftDelete)
        $this->actingAs($mentor)
            ->delete(route('mentor.courses.destroy', $course))
            ->assertRedirect(route('courses.index'));

        $this->assertSoftDeleted('courses', ['id' => $course->id]);
    }

    public function test_deleting_course_uses_soft_delete_and_preserves_existing_certificates(): void
    {
        $mentor = User::factory()->verifiedMentor()->create();
        $student = User::factory()->create(['role' => User::ROLE_APRENDIZ]);

        $course = Course::create([
            'mentor_id' => $mentor->id,
            'title' => 'Curso com Certificado Preservado',
            'description' => 'Descrição detalhada com mais de dez caracteres.',
            'workload_hours' => 25,
            'language' => 'pt-BR',
            'category' => 'Tecnologia',
            'is_synchronous' => true,
            'max_students' => 10,
            'status' => Course::STATUS_PUBLISHED,
        ]);

        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => Enrollment::STATUS_COMPLETED,
            'progress' => 100,
            'completed_at' => now(),
        ]);

        // Emite o certificado
        $this->actingAs($student)
            ->post(route('courses.certificates.store', $course))
            ->assertRedirect();

        $certificate = $course->certificates()->firstOrFail();

        // Mentor exclui o curso (SoftDelete)
        $this->actingAs($mentor)
            ->delete(route('mentor.courses.destroy', $course))
            ->assertRedirect(route('courses.index'));

        $this->assertSoftDeleted('courses', ['id' => $course->id]);
        $this->actingAs($student)
            ->get(route('courses.index'))
            ->assertDontSee('Curso com Certificado Preservado');

        $this->assertDatabaseHas('certificates', ['id' => $certificate->id]);

        $this->actingAs($student)
            ->get(route('certificates.index'))
            ->assertStatus(200)
            ->assertSee('Curso com Certificado Preservado');

        $this->get(route('certificates.show', $certificate->hash_code))
            ->assertStatus(200)
            ->assertSee('Curso com Certificado Preservado');
    }

    public function test_enrollment_progress_policy_and_pdf_certificate_download(): void
    {
        $mentor = User::factory()->verifiedMentor()->create();
        $student = User::factory()->create(['role' => User::ROLE_APRENDIZ]);
        $otherStudent = User::factory()->create(['role' => User::ROLE_APRENDIZ]);

        $course = Course::create([
            'mentor_id' => $mentor->id,
            'title' => 'Curso com Progresso e Certificado PDF',
            'description' => 'Descrição detalhada com mais de dez caracteres.',
            'workload_hours' => 18,
            'language' => 'pt-BR',
            'category' => 'Tecnologia',
            'is_synchronous' => false,
            'max_students' => null,
            'status' => Course::STATUS_PUBLISHED,
        ]);

        $this->actingAs($student)
            ->post(route('courses.enroll', $course))
            ->assertSessionHas('success');

        $enrollment = Enrollment::query()
            ->where('user_id', $student->id)
            ->where('course_id', $course->id)
            ->firstOrFail();

        // Outro usuário NÃO pode alterar o progresso do aluno (Policy -> 403)
        $this->actingAs($otherStudent)
            ->patch(route('enrollments.progress', $enrollment), ['progress' => 100])
            ->assertStatus(403);

        // Aluno atualiza progresso para 50%
        $this->actingAs($student)
            ->patch(route('enrollments.progress', $enrollment), ['progress' => 50])
            ->assertSessionHas('success');

        $enrollment->refresh();
        $this->assertSame(50, $enrollment->progress);
        $this->assertNull($enrollment->completed_at);

        // Download do PDF é bloqueado com 403 enquanto progresso < 100
        $this->actingAs($student)
            ->get(route('courses.certificates.pdf', $course))
            ->assertStatus(403);

        // Aluno marca como visto (100%)
        $this->actingAs($student)
            ->patch(route('enrollments.progress', $enrollment), ['progress' => 100])
            ->assertSessionHas('success');

        $enrollment->refresh();
        $this->assertSame(100, $enrollment->progress);
        $this->assertSame(Enrollment::STATUS_COMPLETED, $enrollment->status);
        $this->assertNotNull($enrollment->completed_at);

        // Agora o PDF é gerado e baixado com sucesso (200 + application/pdf)
        $pdfResponse = $this->actingAs($student)
            ->get(route('courses.certificates.pdf', $course));

        $pdfResponse->assertStatus(200);
        $pdfResponse->assertHeader('content-type', 'application/pdf');
    }

    public function test_course_finishes_automatically_on_specific_end_date_and_unlocks_certificate(): void
    {
        $mentor = User::factory()->verifiedMentor()->create();
        $student = User::factory()->create(['role' => User::ROLE_APRENDIZ]);

        $course = Course::create([
            'mentor_id' => $mentor->id,
            'title' => 'Curso com Horário Programado',
            'description' => 'Descrição válida do curso com data de término.',
            'workload_hours' => 12,
            'language' => 'pt-BR',
            'category' => 'Tecnologia',
            'is_synchronous' => true,
            'max_students' => 15,
            'starts_at' => now()->subDays(3),
            'ends_at' => now()->subMinute(),
            'status' => Course::STATUS_PUBLISHED,
        ]);

        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => Enrollment::STATUS_ENROLLED,
            'progress' => 0,
        ]);

        $this->actingAs($student)
            ->post(route('courses.certificates.store', $course))
            ->assertRedirect();

        $this->assertDatabaseHas('enrollments', [
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => Enrollment::STATUS_COMPLETED,
            'progress' => 100,
        ]);

        $this->assertDatabaseHas('certificates', [
            'user_id' => $student->id,
            'course_id' => $course->id,
        ]);
    }

    public function test_only_course_creator_can_finalize_course_to_unlock_certificates(): void
    {
        $creatorMentor = User::factory()->verifiedMentor()->create();
        $otherMentor = User::factory()->verifiedMentor()->create();
        $student = User::factory()->create(['role' => User::ROLE_APRENDIZ]);

        $course = Course::create([
            'mentor_id' => $creatorMentor->id,
            'title' => 'Curso Exclusivo do Mentor Criador',
            'description' => 'Descrição detalhada com mais de dez caracteres.',
            'workload_hours' => 20,
            'language' => 'pt-BR',
            'category' => 'Educação',
            'is_synchronous' => true,
            'max_students' => 10,
            'status' => Course::STATUS_PUBLISHED,
        ]);

        $this->actingAs($student)
            ->post(route('courses.enroll', $course))
            ->assertSessionHas('success');

        $this->actingAs($student)
            ->post(route('mentor.courses.finish', $course))
            ->assertStatus(403);

        $this->actingAs($otherMentor)
            ->post(route('mentor.courses.finish', $course))
            ->assertStatus(403);

        $this->actingAs($student)
            ->post(route('courses.certificates.store', $course))
            ->assertStatus(403);

        $this->assertDatabaseCount('certificates', 0);

        $this->actingAs($creatorMentor)
            ->post(route('mentor.courses.finish', $course))
            ->assertRedirect(route('courses.show', $course));

        $this->actingAs($student)
            ->post(route('courses.certificates.store', $course))
            ->assertRedirect();

        $this->assertDatabaseHas('certificates', [
            'user_id' => $student->id,
            'course_id' => $course->id,
        ]);
    }

    public function test_profile_screen_displays_user_info_and_allows_updating_profile_and_credentials(): void
    {
        $user = User::factory()->create([
            'name' => 'Augusto Visitante',
            'role' => User::ROLE_MENTOR,
            'verified_credentials' => false,
        ]);

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertStatus(200)
            ->assertSee('Augusto Visitante')
            ->assertSee('Tipo de Usuário: Mentor(a) / Educador(a)');

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Augusto Mentor Atualizado',
                'email' => $user->email,
                'role' => User::ROLE_MENTOR,
                'education_level' => 'Engenharia de Software',
                'bio' => 'Desenvolvedor e educador.',
            ])
            ->assertRedirect(route('profile.show'));

        $this->actingAs($user)
            ->post(route('mentor.credentials.submit'), [
                'education_level' => 'Mestrado em Computação',
                'bio' => 'Atuação acadêmica em desenvolvimento web sustentável.',
            ])
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertEquals('Augusto Mentor Atualizado', $user->name);
        $this->assertTrue($user->verified_credentials);
    }

    public function test_oer_material_crud_operations(): void
    {
        $mentor = User::factory()->verifiedMentor()->create();

        $this->actingAs($mentor)
            ->post(route('mentor.oer.store'), [
                'title' => 'Apostila de HTML5 Semântico',
                'description' => 'Material didático gratuito para baixa banda.',
                'file_path_or_url' => 'https://example.org/html5.pdf',
            ])
            ->assertRedirect(route('oer.index'));

        $material = OerMaterial::query()->firstOrFail();

        $this->actingAs($mentor)
            ->put(route('mentor.oer.update', $material), [
                'title' => 'Apostila de HTML5 e CSS3',
                'description' => 'Material didático atualizado.',
                'file_path_or_url' => 'https://example.org/html5-css3.pdf',
            ])
            ->assertRedirect(route('oer.index'));

        $this->assertDatabaseHas('oer_materials', [
            'id' => $material->id,
            'title' => 'Apostila de HTML5 e CSS3',
        ]);

        $this->actingAs($mentor)
            ->delete(route('mentor.oer.destroy', $material))
            ->assertRedirect();

        $this->assertDatabaseMissing('oer_materials', ['id' => $material->id]);
    }

    public function test_student_enrollment_respects_synchronous_vacancy_limits_and_prevents_duplicates(): void
    {
        $mentor = User::factory()->verifiedMentor()->create();
        $student1 = User::factory()->create(['role' => User::ROLE_APRENDIZ]);
        $student2 = User::factory()->create(['role' => User::ROLE_APRENDIZ]);

        $course = Course::create([
            'mentor_id' => $mentor->id,
            'title' => 'Mentoria com 1 Vaga',
            'description' => 'Descrição detalhada com mais de vinte caracteres.',
            'workload_hours' => 10,
            'language' => 'pt-BR',
            'category' => 'Educação',
            'is_synchronous' => true,
            'max_students' => 1,
            'status' => Course::STATUS_PUBLISHED,
        ]);

        $this->actingAs($student1)
            ->post(route('courses.enroll', $course))
            ->assertSessionHas('success');

        $this->actingAs($student1)
            ->post(route('courses.enroll', $course))
            ->assertSessionHas('error');

        $this->actingAs($student2)
            ->post(route('courses.enroll', $course))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('enrollments', 1);
    }

    public function test_evaluation_accepts_sim_parcialmente_nao_and_rejects_invalid_values(): void
    {
        $mentor = User::factory()->verifiedMentor()->create();
        $enrolledStudent = User::factory()->create(['role' => User::ROLE_APRENDIZ]);
        $outsiderStudent = User::factory()->create(['role' => User::ROLE_APRENDIZ]);

        $course = Course::create([
            'mentor_id' => $mentor->id,
            'title' => 'Curso de Teste de Avaliação',
            'description' => 'Descrição detalhada com mais de vinte caracteres.',
            'workload_hours' => 15,
            'language' => 'pt-BR',
            'category' => 'Gestão',
            'is_synchronous' => true,
            'max_students' => 10,
            'status' => Course::STATUS_PUBLISHED,
        ]);

        Enrollment::create([
            'user_id' => $enrolledStudent->id,
            'course_id' => $course->id,
            'status' => Enrollment::STATUS_ENROLLED,
            'progress' => 25,
        ]);

        $this->actingAs($outsiderStudent)
            ->post(route('courses.evaluations.store', $course), [
                'rating' => 5,
                'comment' => 'Tentando avaliar sem matrícula',
                'professional_utility' => Evaluation::UTILITY_SIM,
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('evaluations', 0);

        // Valor inválido deve falhar na validação
        $this->actingAs($enrolledStudent)
            ->post(route('courses.evaluations.store', $course), [
                'rating' => 5,
                'professional_utility' => 'talvez',
            ])
            ->assertSessionHasErrors('professional_utility');

        // Aceita 'parcialmente'
        $this->actingAs($enrolledStudent)
            ->post(route('courses.evaluations.store', $course), [
                'rating' => 4,
                'comment' => 'Bom conteúdo introdutório.',
                'professional_utility' => Evaluation::UTILITY_PARCIALMENTE,
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('evaluations', [
            'course_id' => $course->id,
            'user_id' => $enrolledStudent->id,
            'professional_utility' => 'parcialmente',
        ]);
    }
}
