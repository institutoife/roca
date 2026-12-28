@php
    $navigation = [
        ['Inicio', 'welcome'], ['Himnos', 'himnos.index'], ['Prédicas', 'ministerios.index'],
        ['Actividades', 'actividades'], ['Coros', 'coros.index'], ['Estudios', 'estudios.index'], ['Iglesias', 'iglesias.index'],
    ];
    $resources = [
        ['Himnos', 'Encuentra himnos cristianos para acompañar tus momentos de alabanza y las reuniones de la iglesia.', 'himnos.index', 'himnos-cristianos', 'Himnarios cerrados, ordenados en una estantería.', 'music', 'Explorar himnos'],
        ['Prédicas', 'Encuentra mensajes de la Palabra de Dios para fortalecer tu fe y crecer espiritualmente.', 'ministerios.index', 'predicas', 'Una Biblia abierta en un ambiente de lectura y reflexión.', 'mic', 'Ver prédicas'],
        ['Actividades', 'Consulta las reuniones, actividades y eventos programados para participar junto a los hermanos.', 'actividades', 'actividades-iglesia', 'Participantes tomando notas durante un encuentro de estudio bíblico.', 'calendar', 'Ver actividades'],
        ['Coros', 'Encuentra coros y cánticos espirituales para alabar al Señor.', 'coros.index', 'coros-cristianos', 'Personas cantando juntas en una reunión cristiana, en una fotografía ilustrativa.', 'music', 'Explorar coros'],
        ['Estudios bíblicos', 'Profundiza en el conocimiento de las Escrituras mediante enseñanzas y materiales de estudio.', 'estudios.index', 'estudios-biblicos', 'Una persona estudiando la Biblia y escribiendo en su cuaderno.', 'book', 'Ver estudios'],
        ['Iglesias', 'Conoce las iglesias y comunidades de hermanos disponibles en nuestra plataforma.', 'iglesias.index', 'iglesias', 'Sillas de madera preparadas para una reunión, en una fotografía ilustrativa.', 'church', 'Conocer iglesias'],
    ];
@endphp
<!DOCTYPE html>
<html lang="es" data-home-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Roca y Coronado | Himnos, prédicas y recursos cristianos</title>
    <meta name="description" content="Encuentra himnos cristianos, coros, prédicas, estudios bíblicos, actividades de la iglesia y roles de participación en Roca y Coronado.">
    <meta name="theme-color" content="#375F7A">
    <link rel="canonical" href="{{ route('welcome') }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="es_BO">
    <meta property="og:site_name" content="Roca y Coronado">
    <meta property="og:title" content="Roca y Coronado | Himnos, prédicas y recursos cristianos">
    <meta property="og:description" content="Un espacio dedicado a la Palabra de Dios, la alabanza, la comunión y el servicio cristiano.">
    <meta property="og:url" content="{{ route('welcome') }}">
    <meta property="og:image" content="{{ asset('images/home/presentacion-social.webp') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Biblia abierta sobre una mesa de madera.">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Roca y Coronado | Recursos cristianos">
    <meta name="twitter:description" content="La Palabra, la alabanza y la comunión. Explora nuestros recursos cristianos.">
    <meta name="twitter:image" content="{{ asset('images/home/presentacion-social.webp') }}">
    <script>
        try { document.documentElement.dataset.homeTheme = localStorage.getItem('himnoNightMode') === '1' ? 'dark' : 'light'; } catch (error) {}
    </script>
    <link rel="preload" href="{{ asset('fonts/home/inter-400.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/home/lora-600.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/home-public.css') }}?v={{ filemtime(public_path('css/home-public.css')) }}">
    <script src="{{ asset('js/home-public.js') }}?v={{ filemtime(public_path('js/home-public.js')) }}" defer></script>
    <script src="{{ asset('js/rol-download.js') }}" defer></script>
</head>
<body class="home-page">
<a class="home-skip" href="#contenido">Saltar al contenido</a>
<header class="home-header">
    <div class="home-container home-header-inner">
        <a class="home-brand" href="{{ route('welcome') }}" aria-label="Roca y Coronado, inicio">
            <span class="home-brand-name">ROCA Y CORONADO</span>
            <span class="home-brand-subtitle">Centro de recursos y ministerios</span>
        </a>
        <nav id="home-navigation" class="home-nav" aria-label="Navegación principal">
            @foreach($navigation as [$label, $routeName])
                <a href="{{ route($routeName) }}" @if($routeName === 'welcome') aria-current="page" @endif>{{ $label }}</a>
            @endforeach
            <div class="home-mobile-access">
                @auth
                    <a class="home-btn home-btn-blue" href="{{ route('home') }}">Panel</a>
                @else
                    <a class="home-btn home-btn-blue" href="{{ route('login') }}">Ingresar</a>
                    @if(Route::has('register'))
                        <a class="home-btn home-btn-secondary" href="{{ route('register') }}">Registrarme</a>
                    @endif
                @endauth
            </div>
        </nav>
        <div class="home-header-tools">
            <div class="home-header-access home-actions">
                @auth
                    <a class="home-btn home-btn-blue" href="{{ route('home') }}"><x-home-icon name="user" /> Panel</a>
                @else
                    <a class="home-btn home-btn-secondary" href="{{ route('login') }}">Ingresar</a>
                    @if(Route::has('register'))
                        <a class="home-btn home-btn-blue" href="{{ route('register') }}">Registrarme</a>
                    @endif
                @endauth
            </div>
            <button type="button" class="home-icon-button" data-night aria-pressed="false" aria-label="Activar modo oscuro" title="Activar modo oscuro">
                <x-home-icon name="moon" class="home-icon home-mode-moon" /><x-home-icon name="sun" class="home-icon home-mode-sun" />
            </button>
            <button type="button" class="home-icon-button home-menu-button" data-menu-toggle aria-expanded="false" aria-controls="home-navigation" aria-label="Abrir menú">
                <x-home-icon name="menu" />
            </button>
        </div>
    </div>
</header>
<main id="contenido">
    <section class="home-container home-hero" aria-labelledby="bienvenida-titulo">
        <div class="home-hero-copy">
            <a class="home-quick-rol" href="#ultimo-rol"><x-home-icon name="calendar" /> Ir al rol de participación <x-home-icon name="arrow" /></a>
            <span class="home-eyebrow">Palabra · Alabanza · Comunión</span>
            <h1 id="bienvenida-titulo">Una casa para la Palabra, la alabanza y la comunión.</h1>
            <p class="home-hero-description">Encuentra himnos, coros, prédicas, estudios bíblicos y recursos para fortalecer tu fe, crecer en el conocimiento de la Palabra de Dios y servir al Señor.</p>
            <div class="home-actions">
                <a class="home-btn home-btn-primary" href="{{ route('himnos.index') }}"><x-home-icon name="book" /> Explorar himnos</a>
                <a class="home-btn home-btn-secondary" href="{{ route('actividades') }}">Ver actividades <x-home-icon name="arrow" /></a>
            </div>
            <blockquote class="home-hero-quote">
                <p>«La palabra de Cristo more en abundancia en vosotros».</p>
                <cite>Colosenses 3:16 — RVR1960</cite>
            </blockquote>
        </div>
        <figure class="home-hero-figure">
            <x-home-photo name="bienvenida-biblia" alt="Biblia abierta sobre una mesa de madera, iluminada por la luz de una ventana." :hero="true" sizes="(max-width: 699px) calc(100vw - 40px), (max-width: 1599px) 48vw, 635px" />
        </figure>
    </section>

    <div class="home-container">
        @if(session('error'))
            <div class="home-notice" role="alert">{{ session('error') }}</div>
        @endif
        <section class="home-rol" id="ultimo-rol" aria-labelledby="ultimo-rol-titulo">
            <div class="home-rol-heading">
                <span class="home-rol-icon"><x-home-icon name="calendar" /></span>
                <div>
                    <h2 id="ultimo-rol-titulo">Rol de participación</h2>
                    <p>Consulta las participaciones programadas y descarga el rol correspondiente.</p>
                    @if($ultimoRol && $participantes->isNotEmpty())
                        <span class="home-rol-period"><x-home-icon name="file" /> {{ $ultimoRol->mes }} {{ $ultimoRol->gestion }}</span>
                    @else
                        <p><strong>Todavía no hay un rol publicado.</strong></p>
                    @endif
                </div>
            </div>
            @if($ultimoRol && $participantes->isNotEmpty())
                <div class="home-rol-actions">
                    <a class="home-btn home-btn-light" href="{{ route('descargar.ultimo') }}"><x-home-icon name="download" /> Descargar todo el rol</a>
                    <button type="button" class="home-btn home-btn-outline-light" data-abrir-descarga aria-haspopup="dialog" aria-controls="descarga-individual-modal"><x-home-icon name="user" /> Descargar por hermano</button>
                </div>
            @endif
        </section>
    </div>

    <section class="home-container home-section" id="recursos" aria-labelledby="recursos-titulo">
        <div class="home-section-heading">
            <span class="home-eyebrow">Para aprender, alabar y compartir</span>
            <h2 id="recursos-titulo">Recursos para tu vida espiritual</h2>
            <p>Un espacio donde encontrarás herramientas para aprender, alabar, compartir y crecer en el conocimiento de la Palabra de Dios.</p>
        </div>
        <div class="home-resource-grid">
            @foreach($resources as [$title, $description, $routeName, $image, $alt, $icon, $label])
                <x-home-resource :title="$title" :description="$description" :href="route($routeName)" :image="$image" :alt="$alt" :icon="$icon" :label="$label" />
            @endforeach
        </div>
        <aside class="home-panel" aria-labelledby="panel-titulo">
            <div class="home-panel-title">
                <x-home-icon name="user" />
                <div><h3 id="panel-titulo">Panel de acceso</h3>
                    @auth
                        <p>Accede a las herramientas y opciones disponibles según tu perfil.</p>
                    @else
                        <p>Inicie sesión para acceder al menú de opciones.</p>
                    @endauth
                </div>
            </div>
            <a class="home-btn home-btn-secondary" href="{{ auth()->check() ? route('home') : route('login') }}">Acceder al panel <x-home-icon name="arrow" /></a>
        </aside>
    </section>

    <section class="home-editorial-band home-section" aria-labelledby="palabra-titulo">
        <div class="home-container home-editorial">
            <div class="home-editorial-photo"><x-home-photo name="palabra-de-dios" alt="Una Biblia abierta en un ambiente tranquilo de lectura." sizes="(max-width: 699px) calc(100vw - 40px), 46vw" /></div>
            <div class="home-editorial-copy">
                <span class="home-eyebrow">La Palabra de Dios</span>
                <h2 id="palabra-titulo">Crezcamos en el conocimiento de la Palabra</h2>
                <p>La Palabra de Dios es nuestra guía para la vida cristiana. A través de las prédicas y los estudios bíblicos podemos fortalecer nuestra fe, aprender sus enseñanzas y aplicarlas en nuestra vida diaria.</p>
                <blockquote><p>«Lámpara es a mis pies tu palabra, y lumbrera a mi camino».</p><cite>Salmos 119:105 — RVR1960</cite></blockquote>
                <div class="home-actions"><a class="home-btn home-btn-blue" href="{{ route('estudios.index') }}">Explorar estudios</a><a class="home-btn home-btn-secondary" href="{{ route('ministerios.index') }}">Ver prédicas <x-home-icon name="arrow" /></a></div>
            </div>
        </div>
    </section>

    <section class="home-container home-section home-editorial home-editorial-reverse" aria-labelledby="alabanza-titulo">
        <div class="home-editorial-photo"><x-home-photo name="alabanza" alt="Reunión de alabanza con personas cantando; fotografía ilustrativa de la comunión cristiana." sizes="(max-width: 699px) calc(100vw - 40px), 46vw" /></div>
        <div class="home-editorial-copy">
            <span class="home-eyebrow">Alabanza y adoración</span>
            <h2 id="alabanza-titulo">Alabemos juntos al Señor</h2>
            <p>Los himnos y cánticos espirituales nos permiten expresar nuestra gratitud, alabar a Dios y edificarnos unos a otros. Encuentra recursos para las reuniones de la iglesia y tus momentos personales de alabanza.</p>
            <blockquote><p>«Cantad alegres a Dios, habitantes de toda la tierra».</p><cite>Salmos 100:1 — RVR1960</cite></blockquote>
            <div class="home-actions"><a class="home-btn home-btn-blue" href="{{ route('himnos.index') }}">Ver himnos</a><a class="home-btn home-btn-secondary" href="{{ route('coros.index') }}">Ver coros <x-home-icon name="arrow" /></a></div>
        </div>
    </section>

    <section class="home-editorial-band home-section" aria-labelledby="comunion-titulo">
        <div class="home-container home-editorial">
            <div class="home-editorial-photo"><x-home-photo name="comunion-cristiana" alt="Manos junto a una Biblia abierta durante un intercambio de estudio y reflexión." sizes="(max-width: 699px) calc(100vw - 40px), 46vw" /></div>
            <div class="home-editorial-copy">
                <span class="home-eyebrow">Comunión y servicio</span>
                <h2 id="comunion-titulo">Unidos en la comunión y el servicio</h2>
                <p>La vida cristiana también se fortalece compartiendo con los hermanos, perseverando juntos en la oración y participando en las actividades de la iglesia. Consulta las reuniones y conoce las comunidades disponibles en Roca y Coronado.</p>
                <blockquote><p>«Y perseveraban en la doctrina de los apóstoles, en la comunión unos con otros, en el partimiento del pan y en las oraciones».</p><cite>Hechos 2:42 — RVR1960</cite></blockquote>
                <div class="home-actions"><a class="home-btn home-btn-blue" href="{{ route('actividades') }}">Ver actividades</a><a class="home-btn home-btn-secondary" href="{{ route('iglesias.index') }}">Conocer iglesias <x-home-icon name="arrow" /></a></div>
            </div>
        </div>
    </section>

    @if($himnosRecientes->isNotEmpty())
        <section class="home-container home-section" aria-labelledby="recientes-titulo">
            <div class="home-section-heading"><span class="home-eyebrow">Para seguir descubriendo</span><h2 id="recientes-titulo">Recursos recientes</h2><p>Últimos himnos incorporados a nuestro catálogo público.</p></div>
            <div class="home-recent-grid">
                @foreach($himnosRecientes as $himno)
                    <a class="home-recent" href="{{ route('himnos.show', $himno) }}">
                        <x-home-icon name="music" />
                        <div><span class="home-recent-label">Himno @if($himno->numero_text || $himno->numero) {{ $himno->numero_text ?: $himno->numero }} @endif</span><h3>{{ $himno->titulo }}</h3><span class="home-text-link">Ver himno <x-home-icon name="arrow" /></span></div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section class="home-container home-section" aria-labelledby="invitacion-titulo">
        <div class="home-cta"><span class="home-eyebrow">Un espacio para crecer juntos</span><h2 id="invitacion-titulo">La fe se nutre cada día.</h2><p>Una lectura, un himno, un tiempo compartido. Encuentra recursos para acompañar tu caminar con el Señor.</p><div class="home-actions"><a class="home-btn home-btn-primary" href="{{ route('himnos.index') }}">Explorar himnos <x-home-icon name="arrow" /></a><a class="home-btn home-btn-secondary" href="#recursos">Ver todos los recursos</a></div></div>
    </section>
</main>

<footer class="home-footer">
    <div class="home-container">
        <div class="home-footer-grid">
            <div class="home-footer-identity"><a class="home-brand" href="{{ route('welcome') }}"><span class="home-brand-name">ROCA Y CORONADO</span><span class="home-brand-subtitle">Centro de recursos y ministerios</span></a><p class="home-footer-description">Un espacio dedicado a la Palabra de Dios, la alabanza, la comunión y el servicio cristiano.</p></div>
            <div><h3>Recursos</h3><ul><li><a href="{{ route('himnos.index') }}">Himnos</a></li><li><a href="{{ route('coros.index') }}">Coros</a></li><li><a href="{{ route('ministerios.index') }}">Prédicas</a></li><li><a href="{{ route('estudios.index') }}">Estudios bíblicos</a></li></ul></div>
            <div><h3>Comunidad</h3><ul><li><a href="{{ route('actividades') }}">Actividades</a></li><li><a href="{{ route('iglesias.index') }}">Iglesias</a></li><li><a href="#ultimo-rol">Rol de participación</a></li></ul></div>
            <div><h3>Acceso</h3><ul>@guest<li><a href="{{ route('login') }}">Ingresar</a></li>@if(Route::has('register'))<li><a href="{{ route('register') }}">Registrarme</a></li>@endif @endguest<li><a href="{{ auth()->check() ? route('home') : route('login') }}">Panel</a></li></ul></div>
        </div>
        <blockquote class="home-footer-quote"><p>«Hágase todo decentemente y con orden».</p><cite>1 Corintios 14:40 — RVR1960</cite></blockquote>
        <div class="home-footer-bottom"><p>© {{ now()->year }} Roca y Coronado — Comunidad, alabanza y servicio.</p><p class="home-footer-credits">Fotografías ilustrativas de <a href="https://www.pexels.com/license/" rel="noopener noreferrer" target="_blank">Pexels</a>; no corresponden a congregaciones de Roca y Coronado.</p></div>
    </div>
</footer>

@if($ultimoRol && $participantes->isNotEmpty())
    <dialog id="descarga-individual-modal" class="download-modal" aria-labelledby="descarga-individual-titulo" aria-describedby="descarga-individual-descripcion" data-open="{{ $errors->has('hermano_id') ? 'true' : 'false' }}">
        <div class="home-modal-header"><div><h2 id="descarga-individual-titulo">Descargar rol por hermano</h2><span class="home-modal-period">{{ $ultimoRol->mes }} {{ $ultimoRol->gestion }}</span></div><button type="button" class="modal-close" data-cerrar-descarga aria-label="Cerrar"><x-home-icon name="close" /></button></div>
        <div class="home-modal-content">
            <p id="descarga-individual-descripcion">Seleccione un hermano habilitado que participe en este rol.</p>
            @error('hermano_id')<div class="home-notice" role="alert">{{ $message }}</div>@enderror
            <form action="{{ route('descargar.ultimo') }}" method="GET">
                <div data-hermano-search-field hidden><label for="buscar-hermano">Buscar hermano</label><div class="home-search-label"><x-home-icon name="search" /><input type="search" id="buscar-hermano" data-hermano-search placeholder="Nombre o apellido" autocomplete="off" aria-controls="descarga-publica-hermano"></div><p class="home-search-status" data-hermano-search-status role="status" aria-live="polite"></p></div>
                <label for="descarga-publica-hermano">Hermano participante</label>
                <select id="descarga-publica-hermano" name="hermano_id" required autofocus>
                    <option value="">Seleccione un hermano</option>
                    @foreach($participantes as $participante)
                        <option value="{{ $participante->id }}" @selected(old('hermano_id') == $participante->id)>{{ $participante->nombre }} {{ $participante->apellidos }}</option>
                    @endforeach
                </select>
                <div class="home-actions"><button type="submit" class="home-btn home-btn-primary"><x-home-icon name="download" /> Descargar PDF</button><button type="button" class="home-btn home-btn-secondary" data-cerrar-descarga>Cancelar</button></div>
            </form>
        </div>
    </dialog>
@endif
<script>
    if ('serviceWorker' in navigator) { window.addEventListener('load', function () { navigator.serviceWorker.register(@json(asset('sw.js'))).catch(function () {}); }); }
</script>
</body>
</html>