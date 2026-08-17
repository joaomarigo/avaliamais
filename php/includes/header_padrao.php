<div class="header">
  <div class="header-left">
    <i class="fas fa-bars hamburger" id="hamburger"></i>
    <img class="capelo" src="<?= defined('ASSETS_URL') ? ASSETS_URL : '../assets' ?>/capelo_azul.png" alt="Ícone formatura">
  </div>

  <img class="foto-perfil" id="perfilBtn"
       src="<?= htmlspecialchars($fotoUrlTopo ?? '', ENT_QUOTES, 'UTF-8') ?>"
       alt="Perfil" width="45" height="45"
       onerror="this.onerror=null; this.src='<?= htmlspecialchars($FOTO_DEFAULT ?? '', ENT_QUOTES, 'UTF-8') ?>'">
</div>
