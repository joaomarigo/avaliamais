<?php
session_start();
require_once __DIR__ . '/config.php'; // $pdo (PDO)

// --- Sessão / Nome exibido ---
$cargoSessao = strtolower($_SESSION['cargo'] ?? 'coordenador');

// tenta pegar o nome da sessão
$nomeUsuario = $_SESSION['nome'] ?? null;
$usuarioId   = (int)($_SESSION['usuario_id'] ?? 0);

// se não houver, busca no BD por ID ou e-mail da sessão
if (!$nomeUsuario) {
  $usuarioId    = $_SESSION['usuario_id'] ?? null;
  $usuarioEmail = $_SESSION['email']      ?? null;

  if ($usuarioId) {
    $stmt = $pdo->prepare('SELECT nome FROM usuarios WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $usuarioId]);
  } elseif ($usuarioEmail) {
    $stmt = $pdo->prepare('SELECT nome FROM usuarios WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $usuarioEmail]);
  }

  if (!empty($stmt) && ($row = $stmt->fetch(PDO::FETCH_ASSOC))) {
    $nomeUsuario = $row['nome'] ?? null;
    if ($nomeUsuario) {
      $_SESSION['nome'] = $nomeUsuario; // cache
    }
  }
}

$primeiroNome = $nomeUsuario ? explode(' ', trim($nomeUsuario))[0] : 'Coordenador';
$cargoLabel   = ucfirst($cargoSessao);

/* ===== Foto do usuário (com cache por dono) ===== */
$FOTO_DEFAULT = ASSETS_URL . '/perfil_padrao.png';

// garante que o cache de foto pertence ao usuário logado
if (!isset($_SESSION['foto_owner_id']) || (int)$_SESSION['foto_owner_id'] !== $usuarioId) {
  $_SESSION['foto'] = null;
}

$fotoSessao = $_SESSION['foto'] ?? null;
if ($fotoSessao !== null && trim($fotoSessao) === '') $fotoSessao = null;

// busca no BD e cacheia se necessário
if (!$fotoSessao && $usuarioId) {
  try {
    $st = $pdo->prepare('SELECT foto FROM usuarios WHERE id=:id LIMIT 1');
    $st->execute([':id' => $usuarioId]);
    $fotoSessao = $st->fetchColumn() ?: null;
    $_SESSION['foto'] = $fotoSessao;
    $_SESSION['foto_owner_id'] = $usuarioId;
  } catch (PDOException $e) {
    $fotoSessao = null;
  }
}

// normaliza p/ URL pública (sempre com fallback)
$fotoUrlTopo = foto_public_url($fotoSessao);
$fotoUrlMenu = $fotoUrlTopo;
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Termos de Uso - Avalia+</title>
  <link id="favicon" rel="icon" type="image/png" href="../assets/logo_navegador.png">
  <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

  <style>
    :root { --azul: #1a3a7c; }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    html, body { height: 100%; scroll-behavior: smooth; }
    body { font-family: 'Questrial', sans-serif; background-color: #f2f4f8; color: #333; overflow-x: hidden; }

    /* Animações */
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

    /* ====== Header ====== */
    .header { display:flex; justify-content:space-between; align-items:center; padding:20px 40px; width:100%; z-index:10; position:relative; background-color: transparent; }
    .header-left { display:flex; align-items:center; gap:20px; }
    .hamburger { font-size:28px; cursor:pointer; color:var(--azul); transition:transform 0.2s; }
    .hamburger:hover { transform: scale(1.1); }
    .capelo { width:50px; }
    
    .foto-perfil {
      width:50px; height:50px; border-radius:50%;
      object-fit:cover; object-position:center;
      display:block; flex-shrink:0; cursor:pointer;
      border: 2px solid var(--azul); padding: 2px; background: white;
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .foto-perfil:hover { transform: scale(1.1); box-shadow: 0 4px 12px rgba(26, 58, 124, 0.3); }

    /* ====== Sidebar ====== */
    .sidebar { position:fixed; top:0; left:-280px; width:280px; height:100%; background-color:var(--azul); color:#fff; padding:30px 20px; display:flex; flex-direction:column; transition:left .3s ease; z-index:1000; box-shadow:4px 0 20px rgba(0,0,0,.3); }
    .sidebar.active { left:0; }
    .sidebar-header { display:flex; align-items:center; gap:15px; margin-bottom:50px; }
    .sidebar-header .close-btn { font-size:24px; cursor:pointer; transition:transform 0.2s; }
    .sidebar-header .close-btn:hover { transform: scale(1.2); }
    .sidebar-header img { height:35px; object-fit:contain; }
    .sidebar a { color:#fff; text-decoration:none; font-size:18px; margin:8px 0; padding:12px 15px; border-radius:10px; transition:all .2s; display:flex; align-items:center; gap:10px; }
    .sidebar a:hover, .sidebar a.active { background-color:rgba(255,255,255,.15); transform: translateX(5px); }
    .sidebar .logout { margin-top:auto; color: #ff6b6b; background-color: rgba(255, 107, 107, 0.1); }
    .sidebar .logout:hover { background-color:#ff6b6b; color:#fff; transform: translateX(0); }

    /* ====== Menu lateral do perfil ====== */
    .menu-perfil { position:fixed; top:0; right:-400px; width:350px; height:100vh; background:#fff; box-shadow:-5px 0 25px rgba(0,0,0,.15); display:flex; flex-direction:column; align-items:center; padding:30px 20px; transition:right .3s ease; z-index:2000; }
    .menu-perfil.active { right:0; }
    .menu-perfil .close-btn { position:absolute; top:20px; left:20px; font-size:22px; color:#999; cursor:pointer; transition: 0.2s; }
    .menu-perfil .close-btn:hover { color:#333; transform: scale(1.1); }
    .menu-perfil .foto-grande { width:120px; height:120px; border-radius:50%; object-fit:cover; margin-bottom:15px; background:var(--azul); margin-top:20px; border: 3px solid #f2f4f8; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
    .menu-perfil .nome-usuario { font-size:22px; color:var(--azul); margin-bottom:4px; font-weight: bold; }
    .menu-perfil .cargo { font-size:14px; color:#7a8ba0; margin-bottom:20px; text-transform: uppercase; letter-spacing: 1px; }
    .menu-perfil .btn-editar { border:2px solid var(--azul); border-radius:25px; padding:8px 25px; background-color:transparent; color:var(--azul); cursor:pointer; font-weight: bold; margin-bottom:30px; transition:all .3s; }
    .menu-perfil .btn-editar:hover { background:var(--azul); color:#fff; transform: translateY(-2px); box-shadow: 0 4px 10px rgba(26,58,124,0.2); }
    
    .menu-perfil .calendario { width:100%; margin:10px 0; background: #f8f9fb; padding: 15px; border-radius: 15px; }
    .menu-perfil .calendario h3 { color:var(--azul); margin-bottom:15px; text-align:center; font-size:16px; }
    .menu-perfil .calendario table { width:100%; border-collapse:collapse; color:#555; }
    .menu-perfil .calendario th { padding:8px 5px; font-size:12px; color:#999; font-weight:normal; }
    .menu-perfil .calendario td { padding:8px 5px; font-size:14px; text-align:center; transition: 0.2s; }
    .menu-perfil .calendario td:hover:not(:empty) { background: #eef0f5; border-radius: 5px; cursor: default; }
    .menu-perfil .calendario td.hoje { background-color:var(--azul); color:#fff; border-radius:8px; font-weight:bold; box-shadow: 0 2px 6px rgba(26,58,124,0.4); }

    /* ====== Conteúdo Principal ====== */
    .content {
      max-width: 1100px; margin: 20px auto 60px auto; padding: 0 20px;
      display: flex; flex-direction: column; gap: 30px;
      animation: fadeInUp 0.8s ease forwards;
    }

    /* Card Herói (Cabeçalho da Página) */
    .card-hero {
      background-color: #fff; border-radius: 20px; padding: 40px; text-align: center;
      box-shadow: 0px 10px 30px rgba(0,0,0,0.05); border: 1px solid #eef0f5;
      position: relative; overflow: hidden;
    }
    .card-hero::before {
      content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 6px;
      background: linear-gradient(90deg, #1a3a7c, #4a77d4);
    }
    .card-hero h1 { font-size: 32px; color: var(--azul); margin-bottom: 15px; font-weight: bold; }
    .card-hero p  { font-size: 16px; color: #6b7280; max-width: 700px; margin: 0 auto; line-height: 1.6; }

    /* Layout de termos: TOC + conteúdo */
    .terms-layout {
      display: grid;
      grid-template-columns: 300px 1fr;
      gap: 30px;
      align-items: start;
    }

    /* TOC (Sumário) */
    .toc {
      position: sticky; top: 30px;
      background: #fff; border-radius: 16px; padding: 25px;
      box-shadow: 0 4px 20px rgba(0,0,0,.04); border: 1px solid #eef0f5;
    }
    .toc h3 { color:var(--azul); font-size: 19px; margin-bottom: 15px; font-weight: bold; border-bottom: 2px solid #eef0f5; padding-bottom: 10px;}
    .toc ul { list-style: none; }
    .toc li { margin: 10px 0; }
    .toc a { 
      text-decoration: none; color: #4a5568; font-size: 14px; 
      display: flex; align-items: center; transition: all 0.2s;
    }
    .toc a::before {
      content: '\f105'; font-family: 'Font Awesome 5 Free'; font-weight: 900;
      font-size: 12px; margin-right: 8px; color: #a0aec0; transition: 0.2s;
    }
    .toc a:hover { color: var(--azul); transform: translateX(5px); font-weight: bold;}
    .toc a:hover::before { color: var(--azul); }

    /* Bloco de Termos */
    .terms {
      background: #fff; border-radius: 16px; padding: 40px;
      box-shadow: 0 4px 20px rgba(0,0,0,.04); border: 1px solid #eef0f5;
    }
    .terms h2 {
      color:var(--azul); font-size: 22px; margin: 30px 0 15px;
      padding-bottom: 10px; border-bottom: 1px solid #eef0f5;
      scroll-margin-top: 40px; font-weight: bold; display: flex; align-items: center; gap: 10px;
    }
    .terms h2:first-child { margin-top: 0; }
    .terms h4 { color:var(--azul); font-size: 17px; margin: 20px 0 10px; }
    .terms p  { color:#4a5568; font-size: 15px; line-height: 1.8; margin: 10px 0 15px; }
    .terms ul { padding-left: 20px; margin: 10px 0 20px; }
    .terms li { margin: 8px 0; font-size: 15px; color: #4a5568; line-height: 1.7;}
    .terms .muted { color:#718096; font-size: 14px; background: #f8fafc; padding: 15px; border-radius: 8px; border-left: 4px solid #cbd5e0;}
    
    .badge {
      display: inline-block; background: #e8eefb; color: var(--azul); border-radius: 6px; padding: 4px 10px;
      font-size: 13px; font-weight: bold; margin-right: 5px; border: 1px solid #dce4ef;
    }

    /* Ocultar barra de rolagem mas manter funcionamento */
    html, body { scrollbar-width: none; -ms-overflow-style: none; }
    html::-webkit-scrollbar, body::-webkit-scrollbar { width: 0; height: 0; display: none; }

    /* Responsividade */
    @media (max-width: 980px) {
      .terms-layout { grid-template-columns: 1fr; }
      .toc { position: relative; top: 0; }
    }
    @media (max-width: 768px) {
      .header { padding: 15px 20px; }
      .card-hero { padding: 30px 20px; }
      .card-hero h1 { font-size: 26px; }
      .terms { padding: 25px; }
      .menu-perfil { width: 100%; right: -100%; }
    }
  </style>
</head>
<body>

  <div class="sidebar" id="sidebar">
    <div class="sidebar-header">
      <i class="fas fa-bars close-btn" id="closeSidebar"></i>
      <img src="../assets/logo_menu.png" alt="Avalia+">
    </div>
    <a href="inicio.php"><i class="fas fa-home me-2"></i> Início</a>
    <?php if ($cargoSessao !== 'professor'): ?>
      <a href="../php/coordenador/painel.php"><i class="fas fa-user-tie me-2"></i> Painel Coordenador</a>
    <?php endif; ?>
    <a href="comousar.php"><i class="fas fa-question-circle me-2"></i> Como Usar</a>
    <a href="termosdeuso.php" class="active"><i class="fas fa-file-contract me-2"></i> Termos de Uso</a>
    <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt me-2"></i> Sair da Conta</a>
  </div>

  <div class="header">
    <div class="header-left">
      <i class="fas fa-bars hamburger" id="hamburger"></i>
      <img class="capelo" src="<?= ASSETS_URL ?>/capelo_azul.png" alt="Ícone formatura">
    </div>

    <img class="foto-perfil" id="perfilBtn"
         src="<?= htmlspecialchars($fotoUrlTopo, ENT_QUOTES, 'UTF-8') ?>"
         alt="Perfil" width="45" height="45"
         onerror="this.onerror=null; this.src='<?= htmlspecialchars($FOTO_DEFAULT, ENT_QUOTES, 'UTF-8') ?>'">
  </div>

   <div class="menu-perfil" id="menuPerfil">
    <i class="fas fa-times close-btn" id="closePerfil"></i>
    <img class="foto-grande"
         src="<?= htmlspecialchars($fotoUrlMenu, ENT_QUOTES, 'UTF-8') ?>"
         alt="Perfil"
         onerror="this.onerror=null; this.src='<?= htmlspecialchars($FOTO_DEFAULT, ENT_QUOTES, 'UTF-8') ?>'">

    <p class="nome-usuario"><?= htmlspecialchars($primeiroNome) ?></p>
    <p class="cargo"><?= htmlspecialchars($cargoLabel) ?></p>

    <button class="btn-editar" onclick="window.location.href='editar_perfil.php'">Editar Perfil</button>
    <div class="calendario" id="calendario"></div>
  </div>

  <div class="content" id="mainContent">
    
    <div class="card-hero">
      <h1><i class="fas fa-balance-scale me-2"></i> Termos de Uso e Privacidade</h1>
      <p>Data da última atualização: <strong>11 de setembro de 2025</strong> <br>
      Ao acessar ou utilizar a plataforma Avalia+, você declara que leu e concorda integralmente com as condições dispostas abaixo.</p>
    </div>

    <div class="terms-layout">
      <nav class="toc" aria-label="Sumário dos termos">
        <h3><i class="fas fa-list-ul me-2"></i> Sumário</h3>
        <ul>
          <li><a href="#definicoes">Definições</a></li>
          <li><a href="#objeto">Objeto</a></li>
          <li><a href="#funcionalidades">Funcionalidades da Plataforma</a></li>
          <li><a href="#acesso-cadastro">Requisitos de Acesso e Cadastro</a></li>
          <li><a href="#condicoes-uso">Condições de Uso</a></li>
          <li><a href="#propriedade-intelectual">Propriedade Intelectual</a></li>
          <li><a href="#privacidade">Privacidade e Proteção de Dados</a></li>
          <li><a href="#suspensao">Suspensão e Cancelamento</a></li>
          <li><a href="#atualizacoes">Atualizações dos Termos</a></li>
          <li><a href="#limitacoes">Limitações de Responsabilidade</a></li>
          <li><a href="#disposicoes">Disposições Gerais</a></li>
          <li><a href="#contato">Contato e Suporte</a></li>
        </ul>
      </nav>

      <section class="terms" id="termos">
        
        <h2 id="definicoes"><i class="fas fa-book"></i> 1. Definições</h2>
        <ul>
          <li><span class="badge">Avalia+</span> Plataforma digital destinada ao gerenciamento de questões e avaliações escolares, desenvolvida e mantida por equipe própria.</li>
          <li><span class="badge">Usuário</span> Pessoa física regularmente cadastrada e autorizada a utilizar a plataforma, podendo ser classificada como Professor ou Coordenador, conforme permissões.</li>
          <li><span class="badge">Instituição</span> Pessoa jurídica de direito público ou privado, mantenedora de unidade(s) de ensino, contratante e responsável pela adesão institucional.</li>
          <li><span class="badge">Conta de Acesso</span> Conjunto de credenciais (login e senha) utilizadas pelo usuário para acessar a plataforma de forma segura e restrita.</li>
        </ul>

        <h2 id="objeto"><i class="fas fa-bullseye"></i> 2. Objeto</h2>
        <p>O presente Termo de Uso regula as condições gerais para acesso e uso da plataforma Avalia+, incluindo suas funcionalidades operacionais, limitações técnicas, obrigações e as responsabilidades legais das partes envolvidas durante o período de utilização.</p>

        <h2 id="funcionalidades"><i class="fas fa-layer-group"></i> 3. Funcionalidades da Plataforma</h2>
        <p>O Avalia+ oferece, de forma não exclusiva e intransferível, os seguintes recursos aos usuários autorizados:</p>
        <ul>
          <li>Criação, formatação e edição de questões com alternativas objetivas;</li>
          <li>Organização hierárquica de avaliações separadas por disciplina, turma ou período letivo;</li>
          <li>Registro automático de data de criação e autoria das avaliações;</li>
          <li>Criação e estruturação de folhas de redações oficiais;</li>
          <li>Geração de PDF e impressão direta de provas e redações em formatos padronizados (A4).</li>
        </ul>
        <p class="muted"><i class="fas fa-info-circle me-1"></i> As funcionalidades listadas poderão ser atualizadas, modificadas, otimizadas ou descontinuadas a critério exclusivo da equipe de desenvolvimento, mediante aviso prévio razoável à instituição contratante.</p>

        <h2 id="acesso-cadastro"><i class="fas fa-id-card"></i> 4. Requisitos de Acesso e Cadastro</h2>
        <p>O uso pleno da plataforma é restrito a usuários previamente cadastrados, validados e ativamente autorizados pela instituição de ensino parceira.</p>

        <h4>4.1. Tipos de Usuário</h4>
        <ul>
          <li><strong>Professor(a):</strong> Possui permissão para criar, editar, organizar e excluir questões e avaliações de sua autoria, além de vincular conteúdos às disciplinas e turmas atribuídas ao seu perfil.</li>
          <li><strong>Coordenador(a):</strong> Possui permissões administrativas (acesso a todas as funcionalidades dos professores), além de painéis gerenciais exclusivos, capacidade de cadastrar/remover docentes e supervisão geral das avaliações criadas no sistema.</li>
        </ul>

        <h4>4.2. Responsabilidades no Cadastro</h4>
        <p>Ao realizar o primeiro acesso, o usuário compromete-se irrestritamente a:</p>
        <ul>
          <li>Fornecer dados cadastrais verídicos, completos e atualizá-los sempre que houver mudanças;</li>
          <li>Manter a confidencialidade e segurança de suas credenciais de acesso (login e senha), não as compartilhando com terceiros, nem mesmo colegas de trabalho;</li>
          <li>Utilizar a plataforma de forma estritamente ética, responsável e exclusivamente voltada para fins educacionais e institucionais.</li>
        </ul>

        <h2 id="condicoes-uso"><i class="fas fa-exclamation-triangle"></i> 5. Condições de Uso</h2>
        <p>Ao navegar e utilizar o Avalia+, o usuário declara estar ciente e concordar que:</p>
        <ul>
          <li>É expressamente vedada a inserção de conteúdo ofensivo, difamatório, obsceno, ilegal, protegido por direitos autorais (plágio) ou incompatível com a ética do contexto educacional;</li>
          <li>É proibido divulgar, comercializar, compartilhar ou reproduzir o banco de questões, provas montadas ou relatórios gerados pela plataforma fora do escopo da instituição sem autorização prévia;</li>
          <li>Qualquer tentativa de burlar a segurança, realizar engenharia reversa ou sobrecarregar os servidores do Avalia+ configurará quebra de contrato imediata.</li>
        </ul>
        <p>O descumprimento de quaisquer dessas diretrizes poderá acarretar na suspensão ou banimento imediato da conta e, em casos de danos, na responsabilização administrativa, cível e/ou penal cabível.</p>

        <h2 id="propriedade-intelectual"><i class="fas fa-copyright"></i> 6. Propriedade Intelectual</h2>
        
        <h4>6.1. Conteúdo Gerado</h4>
        <p>Todo o conteúdo pedagógico criado dentro da plataforma, tais como os enunciados de questões e o corpo das avaliações, será considerado:</p>
        <ul>
          <li><strong>Propriedade da Instituição:</strong> Quando elaborado por seus docentes e colaboradores sob contrato, no exercício de suas funções acadêmicas;</li>
          <li><strong>Propriedade do Avalia+:</strong> No que tange única e exclusivamente à estrutura do sistema, layout visual, código-fonte, modelagem do banco de dados, design UX/UI, logomarcas e demais elementos de software estruturais.</li>
        </ul>

        <h4>6.2. Direitos Autorais</h4>
        <p>É expressamente vedada a reprodução, adaptação, engenharia reversa, sublicenciamento, comercialização ou redistribuição de qualquer componente estrutural da plataforma sem autorização prévia e assinada pela equipe desenvolvedora, sob pena de rigorosa responsabilização legal com base na Lei de Direitos Autorais (Lei nº 9.610/1998).</p>

        <h2 id="privacidade"><i class="fas fa-shield-alt"></i> 7. Privacidade e Proteção de Dados</h2>
        <p>O Avalia+ possui o compromisso inegociável de proteger os dados pessoais e institucionais dos seus usuários, operando em estrita conformidade com a Lei Geral de Proteção de Dados Pessoais (LGPD – Lei nº 13.709/2018).</p>
        
        <h4>7.1. Tratamento de Dados</h4>
        <ul>
          <li>Os dados cadastrais e de uso fornecidos pelos usuários ou pela instituição são coletados e processados exclusivamente para garantir a autenticação e o funcionamento adequado da ferramenta;</li>
          <li>Nenhuma informação pessoal, e-mail ou material pedagógico é vendido, alugado ou compartilhado com empresas terceiras sem o expresso consentimento do titular, ressalvadas as exigências judiciais.</li>
        </ul>

        <h4>7.2. Medidas de Segurança</h4>
        <p>A plataforma adota padrões de mercado (criptografia de senhas, conexões seguras, isolamento de banco de dados) para proteger as informações contra acessos não autorizados, vazamentos ou alterações. Em caso de eventual incidente de segurança, a instituição e a autoridade competente serão notificadas tempestivamente, conforme prazos legais.</p>

        <h2 id="suspensao"><i class="fas fa-user-slash"></i> 8. Suspensão e Cancelamento</h2>
        <p>O Avalia+ reserva-se o direito de, a seu critério técnico exclusivo ou mediante solicitação formal da instituição de ensino parceira, suspender, restringir ou cancelar o acesso de qualquer conta de usuário que:</p>
        <ul>
          <li>Descumpra comprovadamente este Termo de Uso ou a legislação brasileira aplicável;</li>
          <li>Faça uso predatório, indevido ou automatizado (bots) das ferramentas da plataforma;</li>
          <li>Atue de forma prejudicial à integridade dos servidores, à segurança dos dados ou à reputação da aplicação.</li>
        </ul>
        <p>Em caso de rescisão ou encerramento da parceria entre o Avalia+ e a Instituição, os acessos serão bloqueados e os dados armazenados poderão ser anonimizados ou excluídos de forma segura, respeitando os prazos de guarda previstos em lei.</p>

        <h2 id="atualizacoes"><i class="fas fa-sync-alt"></i> 9. Atualizações dos Termos</h2>
        <p>Visando a melhoria contínua, adequações tecnológicas ou mudanças legais, estes Termos de Uso poderão ser modificados e revisados a qualquer tempo. Alterações significativas serão destacadas e comunicadas por e-mail ou por avisos internos na plataforma. O uso continuado do sistema após a data de atualização configura ciência e aceitação tácita das novas regras.</p>

        <h2 id="limitacoes"><i class="fas fa-ban"></i> 10. Limitações de Responsabilidade</h2>
        <p>O Avalia+ atua como um facilitador tecnológico e não se responsabiliza por:</p>
        <ul>
          <li>Interrupções temporárias de acesso decorrentes de fatores de força maior alheios à sua atuação (quedas massivas de internet, falhas em datacenters terceirizados ou desastres naturais);</li>
          <li>Danos, perdas ou lucros cessantes decorrentes da má utilização da plataforma por parte do usuário ou por dispositivos infectados por vírus nas dependências da instituição;</li>
          <li>A veracidade, qualidade ou legalidade do conteúdo pedagógico (enunciados) inserido pelos usuários, recaindo a responsabilidade sobre direitos autorais de textos externos integralmente sobre o usuário que os incluiu no sistema.</li>
        </ul>

        <h2 id="disposicoes"><i class="fas fa-gavel"></i> 11. Disposições Gerais</h2>
        <ul>
          <li>Este documento é regido e interpretado segundo as leis da República Federativa do Brasil, em destaque a Lei do Marco Civil da Internet (Lei nº 12.965/2014) e a LGPD.</li>
          <li>Fica eleito o foro da comarca da sede administrativa da instituição contratante como o único competente para processar e julgar eventuais controvérsias oriundas da utilização da plataforma, renunciando-se a qualquer outro.</li>
          <li>Caso qualquer cláusula deste instrumento seja considerada nula ou inaplicável por decisão judicial, as demais disposições permanecerão válidas, vigentes e eficazes em sua totalidade.</li>
        </ul>

        <h2 id="contato"><i class="fas fa-envelope-open-text"></i> 12. Contato e Suporte</h2>
        <p>Para dúvidas, suporte técnico, sugestões de melhorias estruturais ou para o exercício de direitos relativos a dados pessoais, o usuário poderá acionar nossos canais oficiais:</p>
        <p style="font-size: 16px; margin-top: 10px;">
          <i class="fas fa-envelope text-primary me-2"></i> <strong>E-mail Direto:</strong> 
          <a href="mailto:avaliaMais.etec@gmail.com" style="color: var(--azul); text-decoration: none; font-weight: bold;">avaliaMais.etec@gmail.com</a>
        </p>
        <p class="muted" style="margin-top: 20px;">
          <i class="fas fa-clock me-1"></i> Nosso atendimento é realizado em horário comercial. A equipe envidará todos os esforços para responder e resolver sua solicitação com a máxima agilidade.
        </p>

      </section>
    </div>
  </div>

  <script>
    // Sidebar toggle
    const hamburger = document.getElementById('hamburger');
    const closeSidebar = document.getElementById('closeSidebar');
    const sidebar = document.getElementById('sidebar');
    hamburger.addEventListener('click', () => sidebar.classList.add('active'));
    closeSidebar.addEventListener('click', () => sidebar.classList.remove('active'));
    document.addEventListener('click', (e) => {
      if (!sidebar.contains(e.target) && !hamburger.contains(e.target)) {
        sidebar.classList.remove('active');
      }
    });

    // Menu perfil toggle
    const perfilBtn = document.getElementById('perfilBtn');
    const menuPerfil = document.getElementById('menuPerfil');
    const closePerfil = document.getElementById('closePerfil');
    perfilBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      menuPerfil.classList.toggle('active');
    });
    if (closePerfil) closePerfil.addEventListener('click', () => menuPerfil.classList.remove('active'));
    document.addEventListener('click', (e) => {
      if (!menuPerfil.contains(e.target) && !perfilBtn.contains(e.target)) {
        menuPerfil.classList.remove('active');
      }
    });

    // Scroll suave para os links do sumário
    document.querySelectorAll('.toc a[href^="#"]').forEach(link => {
      link.addEventListener('click', function(e) {
        e.preventDefault();
        const alvo = document.querySelector(this.getAttribute('href'));
        if (!alvo) return;
        // O valor de scroll-margin-top no CSS cuida do deslocamento
        alvo.scrollIntoView({
          behavior: 'smooth'
        });
      });
    });
  </script>

  <script>
    function updateFavicon() {
      const favicon = document.getElementById("favicon");
      if (window.matchMedia("(prefers-color-scheme: dark)").matches) {
        favicon.href = "../assets/logo_navegador_branco.png"; 
      } else {
        favicon.href = "../assets/logo_navegador.png"; 
      }
    }
    updateFavicon();
    window.matchMedia("(prefers-color-scheme: dark)").addEventListener("change", updateFavicon);
  </script>
<script src="../js/calendario-sidebar.js"></script>
</body>
</html>