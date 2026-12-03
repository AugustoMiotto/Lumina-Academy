<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Certificado de Conclusão — Lumina Academy</title>
    <style>
        @page {
            margin: 24px;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #0f172a;
            margin: 0;
            padding: 0;
        }
        .certificate-frame {
            border: 4px solid #12317a;
            padding: 36px 44px;
            text-align: center;
        }
        .top-accent {
            border-top: 6px solid #f5b301;
            width: 140px;
            margin: 0 auto 18px auto;
        }
        .institution {
            font-size: 14px;
            font-weight: bold;
            letter-spacing: 1px;
            color: #12317a;
            text-transform: uppercase;
            margin-bottom: 10px;
        }
        h1 {
            font-size: 30px;
            color: #0f172a;
            margin: 0 0 22px 0;
        }
        .body-text {
            font-size: 16px;
            line-height: 1.7;
            margin: 0 0 28px 0;
        }
        .student-name {
            font-size: 22px;
            font-weight: bold;
            color: #12317a;
            display: block;
            margin: 8px 0;
        }
        .course-title {
            font-size: 18px;
            font-weight: bold;
            color: #0f172a;
        }
        .meta-table {
            width: 100%;
            margin-top: 24px;
            border-top: 1px solid #cbd3df;
            padding-top: 16px;
            font-size: 13px;
            color: #3b4659;
        }
        .hash-box {
            margin-top: 22px;
            padding: 10px;
            background-color: #f7f8fb;
            border: 1px solid #cbd3df;
            font-size: 11px;
            word-break: break-all;
        }
    </style>
</head>
<body>
    <div class="certificate-frame">
        <div class="top-accent"></div>
        <div class="institution">Lumina Academy — Educação Aberta de Qualidade</div>
        <h1>Certificado de Conclusão</h1>

        <p class="body-text">
            Certificamos que
            <span class="student-name">{{ $certificate->user->name }}</span>
            concluiu com êxito 100% da carga horária do curso
            <span class="course-title">"{{ $certificate->course->title }}"</span>,
            totalizando <strong>{{ $certificate->course->workload_hours }} horas</strong>,
            sob mentoria de <strong>{{ $certificate->course->mentor->name }}</strong>.
        </p>

        <table class="meta-table">
            <tr>
                <td style="text-align: left; width: 50%;">
                    <strong>Modalidade:</strong> {{ $certificate->course->is_synchronous ? 'Síncrona' : 'Assíncrona' }}
                </td>
                <td style="text-align: right; width: 50%;">
                    <strong>Concluído em:</strong>
                    {{ ($enrollment->completed_at ?? $certificate->created_at)?->format('d/m/Y H:i') }}
                </td>
            </tr>
        </table>

        <div class="hash-box">
            <strong>Código de Autenticidade (SHA-256):</strong> {{ $certificate->hash_code }}
        </div>
    </div>
</body>
</html>
