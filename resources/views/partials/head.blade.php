{{-- Apply the saved theme before first paint to avoid a flash. --}}
<script>try{if(localStorage.getItem('theme')==='dark')document.documentElement.dataset.theme='dark';}catch(e){}</script>
<meta name="theme-color" content="#0f766e">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/garage.css') }}?v={{ filemtime(public_path('css/garage.css')) }}">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Crect width='24' height='24' rx='6' fill='%230f766e'/%3E%3Cpath d='M18 15h1v-2.5c0-.6-.5-1.2-1.1-1.3L16 11l-1.6-1.8c-.3-.3-.8-.5-1.2-.5H8.5c-.4 0-.8.3-1 .6L6.5 11 5.3 11.6C5 11.8 5 12.1 5 12.4V15h1' fill='none' stroke='white' stroke-width='1.6' stroke-linecap='round'/%3E%3Ccircle cx='8' cy='15' r='1.4' fill='white'/%3E%3Ccircle cx='16' cy='15' r='1.4' fill='white'/%3E%3C/svg%3E">
