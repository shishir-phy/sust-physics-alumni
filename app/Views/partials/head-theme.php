<?php /** Fonts + dark/light mode before first paint (no flash). The colour theme is on <html data-theme>. */ ?>
<script>(function(){var d=document.documentElement,m=null;try{m=localStorage.getItem('spaa-mode');}catch(e){}d.setAttribute('data-mode',(m==='dark'||m==='light')?m:(window.matchMedia&&matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'));})();</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&family=Merriweather:wght@700;900&display=swap" rel="stylesheet">
