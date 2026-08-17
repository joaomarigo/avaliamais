<div class="sidebar" id="sidebar">
  <div class="sidebar-header">
    <i class="fas fa-bars close-btn" id="closeSidebar"></i>
    <img src="<?= defined('ASSETS_URL') ? ASSETS_URL : '../assets' ?>/logo_menu.png" alt="Avalia+">
  </div>
  <a href="inicio.php"><i class="fas fa-home"></i> Início</a>
  <a href="resultados.php"><i class="fas fa-poll"></i> Resultados</a>
  <?php if (($cargoSessao ?? '') !== 'professor'): ?>
    <a href="coordenador/painel.php"><i class="fas fa-user-tie"></i> Painel Coordenador</a>
    <a href="coordenador/turmas.php"><i class="fas fa-users"></i> Turmas</a>
    <a href="coordenador/relatorios.php"><i class="fas fa-chart-bar"></i> Relatórios</a>
  <?php endif; ?>
  <a href="comousar.php"><i class="fas fa-question-circle"></i> Como Usar</a>
  <a href="termosdeuso.php"><i class="fas fa-file-contract"></i> Termos de Uso</a>
  <a href="logout.php" class="logout" id="logoutBtn"><i class="fas fa-sign-out-alt"></i> Sair da Conta</a>
</div>
