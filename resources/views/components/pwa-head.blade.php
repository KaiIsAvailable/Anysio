<link rel="manifest" href="{{ url('/manifest.webmanifest') }}">
<meta name="theme-color" content="#4f46e5">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Anysio">
<link rel="apple-touch-icon" sizes="180x180" href="{{ url('/pwa/icons/apple-touch-icon.png') }}">
<script src="{{ url('/pwa/install.js') }}?v={{ filemtime(public_path('pwa/install.js')) }}" data-service-worker="{{ url('/sw.js') }}" defer></script>
<link rel="stylesheet" href="{{ url('/pwa/navigation.css') }}?v={{ filemtime(public_path('pwa/navigation.css')) }}">
<script src="{{ url('/pwa/navigation.js') }}?v={{ filemtime(public_path('pwa/navigation.js')) }}" defer></script>
