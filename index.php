<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AVALIA+</title>
  <link id="favicon" rel="icon" type="image/png" href="assets/logo_navegador.png">
  
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  
  <link href="https://fonts.googleapis.com/css2?family=Roboto+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
  
  <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

  <link rel="stylesheet" href="css/style-index.css">
</head>
<body>

  <header class="bg-light shadow-sm py-3 px-4 d-flex flex-wrap justify-content-between align-items-center header">
    <img class="logo" src="assets/logologin.png" alt="Logo Avalia+">
    <div class="d-flex gap-2">
      <a href="php/cadastro_aluno.php" class="btn entrar-btn rounded-pill">SOU ALUNO</a>
      <a href="php/login.php" class="btn entrar-btn rounded-pill">ENTRAR</a>
    </div>
  </header>
  
  <main>
    <section class="hero-banner d-flex align-items-center">
      <div class="container">
        <div class="row align-items-center">
          <div class="col-md-6" data-aos="fade-right">
            <h1 class="hero-title mb-3">TRANSFORME O JEITO DE <br> CRIAR PROVAS</h1>
            <p class="hero-text">
              Professores e coordenadores têm um ambiente centralizado para elaborar, organizar e imprimir avaliações para diversas disciplinas, economizando tempo e aumentando a eficiência.
            </p>
          </div>
          <div class="col-md-6 text-center" data-aos="fade-left" data-aos-delay="200">
            <img src="assets/professores.png" alt="Professores Avalia+" class="img-fluid floating-img" style="max-height: 60vh;">
          </div>
        </div>
      </div>
    </section>

    <div class="w-100" style="height: 12vh; background: linear-gradient(to right, #7a93b5, #b3cdea);"></div>
    
    <section class="container py-5 beneficios">
      <div class="row align-items-center mb-5">
        <div class="col-md-6 text-center" data-aos="zoom-in">
          <img src="assets/pcnew.png" alt="Avalia+" class="img-fluid w-100" style="max-width: 500px;">
        </div>
        <div class="col-md-6 features-right" data-aos="fade-up">
          <h2 class="mb-4 texto-titulo-features">SUA <span class="text-primary titulo-features">FERRAMENTA</span> PARA A CRIAÇÃO DE AVALIAÇÕES ESCOLARES</h2>
          
          <div class="d-flex flex-column gap-4 itens-features-right">
            <div class="d-flex align-items-center">
              <img src="assets/icone-questoes.png" alt="Ícone Questões" class="me-3" style="width:60px;">
              <div>
                <h4 class="mb-1 subtitulo-features">QUESTÕES PERSONALIZADAS</h4>
                <p class="mb-0 texto-features">Crie avaliações com perguntas de múltipla escolha de forma rápida e prática.</p>
              </div>
            </div>
            <div class="d-flex align-items-center">
              <img src="assets/icone-respostas.png" alt="Ícone Respostas" class="me-3" style="width:60px;">
              <div>
                <h4 class="mb-1 subtitulo-features">RESPOSTAS CORRETAS</h4>
                <p class="mb-0 texto-features">Defina a alternativa certa com facilidade e agilidade.</p>
              </div>
            </div>
            <div class="d-flex align-items-center">
              <img src="assets/icone-calendario.png" alt="Ícone Organização" class="me-3" style="width:60px;">
              <div>
                <h4 class="mb-1 subtitulo-features">ORGANIZAÇÃO POR DISCIPLINA</h4>
                <p class="mb-0 texto-features">Classifique provas por matéria e data para manter tudo organizado.</p>
              </div>
            </div>
          </div>
        </div>
      </div>
      
      <div class="row my-5 gy-4 justify-content-center">
        <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
          <div class="card feature-card text-center h-100 meus-cards p-3" onclick="this.classList.toggle('active')">
            <img src="assets/monitor.png" class="card-img-top mx-auto mt-2" style="width:100px;">
            <div class="card-body">
              <h5 class="card-title" style="color: #2d4d8f;">CRIAÇÃO DE REDAÇÃO</h5>
              <p class="card-text text-primary">Layout padronizado de acordo com os vestibulares.</p>
              <div class="extra-text mt-3">No Avalia+, é possível confeccionar redações, garantindo praticidade.</div>
            </div>
          </div>
        </div>
        <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
          <div class="card feature-card text-center h-100 meus-cards p-3" onclick="this.classList.toggle('active')">
            <img src="assets/impressora.png" class="card-img-top mx-auto mt-2" style="width:100px;">
            <div class="card-body">
              <h5 class="card-title" style="color: #2d4d8f;">IMPRESSÃO FÁCIL</h5>
              <p class="card-text text-primary">Layout limpo e organizado para uso imediato.</p>
              <div class="extra-text mt-3">Gere provas e gabaritos prontos para impressão em poucos cliques.</div>
            </div>
          </div>
        </div>
        <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
          <div class="card feature-card text-center h-100 meus-cards p-3" onclick="this.classList.toggle('active')">
            <img src="assets/doc.png" class="card-img-top mx-auto mt-2" style="width:100px;">
            <div class="card-body">
              <h5 class="card-title" style="color: #2d4d8f;">CORREÇÃO AUTOMÁTICA</h5>
              <p class="card-text text-primary">Corrija provas com agilidade e precisão.</p>
              <div class="extra-text mt-3">O sistema identifica respostas corretas e erradas instantaneamente.</div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="cta-bloco py-5">
      <div class="container">
        <div class="row align-items-center text-center text-xl-start">
          <div class="col-xl-5 mb-4 mb-xl-0" data-aos="fade-right">
            <img src="assets/cloud.png" alt="Nuvem motivacional" class="img-fluid floating-img" style="max-width: 300px;">
          </div>
          <div class="col-xl-7" data-aos="fade-left">
            <h3 class="fst-italic mb-3" style="color:#23405a;">Um sistema que transforma avaliações em praticidade</h3>
            <p class="mb-4 fs-5 fw-semibold" style="color:#ffffff;">
              Mais tempo, organização e clareza para o docente focar no que realmente importa: o aprendizado dos alunos.
            </p>
            <a href="php/login.php" class="btn btn-lg rounded-pill fw-bold cta-btn px-5 py-2 bg-white">
              Comece Já
            </a>
          </div>
        </div>
      </div>
    </section>

    <section class="container py-5 mb-5" data-aos="fade-up">
      <h2 class="mb-4 text-center" style="color: #274969;">PERGUNTAS <span style="color:#a3bede;">FREQUENTES</span></h2>
      <div class="accordion shadow-sm" id="faqAccordion">
        <div class="accordion-item border-0 border-bottom">
          <h2 class="accordion-header" id="faq1">
            <button class="accordion-button fw-bold" style="color:#23405a; background-color:#f8f9fa;" type="button" data-bs-toggle="collapse" data-bs-target="#collapse1" aria-expanded="true">
              QUEM PODE USAR?
            </button>
          </h2>
          <div id="collapse1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
            <div class="accordion-body text-muted">
              O Avalia+ é voltado exclusivamente para professores e coordenadores pedagógicos cadastrados na plataforma, garantindo segurança e controle de acesso.
            </div>
          </div>
        </div>
        <div class="accordion-item border-0 border-bottom">
          <h2 class="accordion-header" id="faq2">
            <button class="accordion-button collapsed fw-bold" style="color:#23405a; background-color:#f8f9fa;" type="button" data-bs-toggle="collapse" data-bs-target="#collapse2">
              QUAIS DISCIPLINAS POSSO ADICIONAR?
            </button>
          </h2>
          <div id="collapse2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
            <div class="accordion-body text-muted">
              Não há limitações. A plataforma se adapta às necessidades de cada escola, permitindo criar questões para qualquer área do conhecimento.
            </div>
          </div>
        </div>
        <div class="accordion-item border-0 border-bottom">
          <h2 class="accordion-header" id="faq3">
            <button class="accordion-button collapsed fw-bold" style="color:#23405a; background-color:#f8f9fa;" type="button" data-bs-toggle="collapse" data-bs-target="#collapse3">
              POSSO IMPRIMIR AS PROVAS?
            </button>
          </h2>
          <div id="collapse3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
            <div class="accordion-body text-muted">
              Sim, todas as provas podem ser exportadas em um formato limpo e organizado, pronto para impressão imediata.
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>

  <footer class="pt-5" style="background-color: #f8f9fa;">
    <div class="container pb-4">
      <div class="row gy-4">
        <div class="col-lg-6">
          <h5 class="mb-4" style="color:#23405A;">ENTRE EM CONTATO</h5>
          <ul class="list-unstyled">
            <li class="mb-3 d-flex align-items-center">
              <i class="bi bi-telephone-fill me-3 fs-5 text-primary"></i>
              <span style="color:#23405A;">+55 (11) 00000-0000</span>
            </li>
            <li class="mb-3 d-flex align-items-center">
              <i class="bi bi-envelope-fill me-3 fs-5 text-primary"></i>
              <span style="color:#23405A;">contato@avaliamais.com.br</span>
            </li>
          </ul>
        </div>
        <div class="col-lg-6 text-lg-end text-center">
          <img src="assets/nw.png" alt="AVALIA+" style="width:150px;" class="mb-3">
          <p class="mb-0 mx-auto mx-lg-0 ms-lg-auto text-muted" style="max-width:400px; line-height:1.6;">
            Uma solução completa para a criação de avaliações escolares, otimizando o tempo de professores e coordenadores em um único lugar.
          </p>
        </div>
      </div>
    </div>
    <div class="footer-bottom py-3 text-center fs-6 mt-4">
      <div class="container">
        &copy; 2025 Avalia+. Todos os direitos reservados.
      </div>
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
  
  <script>
    // Inicialização do Animate On Scroll
    AOS.init({
      duration: 800,
      once: true, // Anima apenas uma vez ao descer
      offset: 100 // Dispara a animação 100px antes do elemento aparecer
    });

    // Lógica do Favicon Dark Mode
    function updateFavicon() {
      const favicon = document.getElementById("favicon");
      if (window.matchMedia("(prefers-color-scheme: dark)").matches) {
        favicon.href = "assets/logo_navegador_branco.png";
      } else {
        favicon.href = "assets/logo_navegador.png";
      }
    }
    updateFavicon();
    window.matchMedia("(prefers-color-scheme: dark)").addEventListener("change", updateFavicon);
  </script>
</body>
</html>