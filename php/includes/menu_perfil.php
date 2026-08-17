<div class="menu-perfil" id="menuPerfil">
  <i class="fas fa-times close-btn" id="closePerfil"></i>

  <img class="foto-grande"
       src="<?= htmlspecialchars($fotoUrlMenu ?? '', ENT_QUOTES, 'UTF-8') ?>"
       alt="Perfil"
       onerror="this.onerror=null; this.src='<?= htmlspecialchars($FOTO_DEFAULT ?? '', ENT_QUOTES, 'UTF-8') ?>'">

  <p class="nome-usuario"><?= htmlspecialchars($primeiroNome ?? '') ?></p>
  <p class="cargo"><?= htmlspecialchars($cargoLabel ?? '') ?></p>

  <button class="btn-editar" onclick="window.location.href='editar_perfil.php'">Editar Perfil</button>

  <div class="calendario" id="calendario"></div>
</div>
