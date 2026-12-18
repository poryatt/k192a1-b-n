<script>window.matchMedia&&!window.matchMedia("(prefers-reduced-motion: reduce)").matches&&document.documentElement.classList.add("js-motion");</script>
@if ($shell)
<script>try{if(localStorage.getItem("kabin-sidebar-collapsed")==="1")document.documentElement.classList.add("sidebar-collapsed");}catch(e){}</script>
<style>[x-cloak]{display:none!important}</style>
@endif
<script>try{var t=localStorage.getItem("kabin-theme");if(t==="dark"||(!t&&window.matchMedia&&matchMedia("(prefers-color-scheme: dark)").matches))document.documentElement.dataset.theme="dark";}catch(e){}</script>
