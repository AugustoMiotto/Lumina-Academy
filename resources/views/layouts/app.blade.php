<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Lumina Academy — Educação Aberta')</title>
    <meta name="description" content="Plataforma de intercâmbio educacional aberta, leve e segura.">

    {{-- PWA --}}
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#1e4fc2">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('icons/icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">

    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/pwa-register.js') }}" defer></script>
</head>
<body>
    <a href="#main-content" class="skip-link">Pular para o conteúdo principal</a>

    <header role="banner">
        <div class="container header-inner">
            <a href="{{ route('home') }}" class="brand">
                <img src="{{ asset('images/logo.png') }}" alt="" width="40" height="40">
                <span class="brand-text">
                    <span class="brand-name">Lumina Academy</span>
                    <span class="brand-slogan">Acenda o conhecimento.</span>
                </span>
            </a>

            <nav aria-label="Navegação Principal">
                <ul>
                    <li><a href="{{ route('oer.index') }}">Materiais Abertos</a></li>
                    @auth
                        <li><a href="{{ route('courses.index') }}">Cursos &amp; Mentorias</a></li>
                        <li><a href="{{ route('certificates.index') }}">Meus Certificados</a></li>

                        @if(auth()->user()->isMentor() || auth()->user()->isAdmin())
                            <li><a href="{{ route('mentor.courses.create') }}">Publicar Curso</a></li>
                            <li><a href="{{ route('mentor.oer.create') }}">Publicar Material</a></li>
                        @endif

                        <li>
                            <a href="{{ route('profile.show') }}">
                                Meu Perfil
                                <span class="badge">{{ ucfirst(auth()->user()->role) }}</span>
                            </a>
                        </li>

                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-outline">Sair ({{ auth()->user()->name }})</button>
                            </form>
                        </li>
                    @else
                        <li><a href="{{ route('login') }}">Entrar</a></li>
                        <li><a href="{{ route('register') }}" class="btn">Criar Conta</a></li>
                    @endauth
                </ul>
            </nav>
        </div>
    </header>

    <main id="main-content" class="container" role="main">
        @if(session('success'))
            <div class="alert alert-success" role="status">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-error" role="alert">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-error" role="alert">
                <p><strong>Por favor, corrija os erros abaixo:</strong></p>
                <ul class="error-list">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer role="contentinfo">
        <div class="container flex-between">
            <p>&copy; {{ date('Y') }} Lumina Academy — Plataforma Educacional Aberta.</p>
            <p>Interface leve e acessível, otimizada para conexões de baixa velocidade.</p>
        </div>
    </footer>
</body>
</html>
