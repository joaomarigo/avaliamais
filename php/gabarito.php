<?php
// Inclui configuração do banco e conexão PDO
include_once __DIR__ . '/config.php';

// Obtém o ID do formulário via URL, garantindo que seja inteiro positivo
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { http_response_code(400); die('Faltou id'); }

// Busca o título do formulário no banco
$stmt = $pdo->prepare("SELECT titulo FROM formularios WHERE id = :id");
$stmt->execute([':id'=>$id]);
$formTitulo = $stmt->fetchColumn() ?: 'Prova';

// Busca as perguntas e alternativas do formulário, ordenados
$sql = "
  SELECT p.id AS pergunta_id, p.numero,
         a.letra, a.texto, a.correta
  FROM perguntas p
  LEFT JOIN alternativas a ON a.pergunta_id = p.id
  WHERE p.formulario_id = :fid
  ORDER BY p.numero ASC, FIELD(a.letra,'A','B','C','D')
";
$stmt = $pdo->prepare($sql);
$stmt->execute([':fid'=>$id]);

// Armazena perguntas e alternativas numa estrutura organizada
$qs = [];
while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
  $n = (int)$r['numero'];
  if (!$n) continue;
  if (!isset($qs[$n])) $qs[$n] = ['alts'=>[]];
  if (!empty($r['letra'])) {
    $qs[$n]['alts'][] = [
      'letra' => $r['letra'],
      'texto' => $r['texto'],
      'correta' => (int)$r['correta'] === 1
    ];
  }
}
ksort($qs); // Ordena pelas chaves (número da pergunta)
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="utf-8" />
  <title><?= htmlspecialchars($formTitulo) ?> — Gabarito</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link id="favicon" rel="icon" type="image/png" href="../assets/logo_navegador.png">
  <link href="https://fonts.googleapis.com/css2?family=Questrial&family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  
<style>
  :root {
    --azul: #1a3a7c;
    --cinza: #f2f4f8;
    --tinta: #333;
    --borda: #e2e8f0;
  }
  
  * { box-sizing: border-box; }
  
  html, body {
    margin: 0; padding: 0;
    font-family: 'Inter', system-ui, Arial, sans-serif;
    background: var(--cinza);
    color: var(--tinta);
    overflow-x: hidden;
  }

  /* Animações */
  @keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }

  .wrapper {
    max-width: 950px; margin: 40px auto; padding: 40px;
    background: #fff; border-radius: 20px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, .05);
    position: relative; overflow: hidden;
    animation: fadeInUp 0.6s ease forwards;
  }
  
  .wrapper::before {
    content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 6px;
    background: linear-gradient(90deg, #1a3a7c, #4a77d4);
  }

  header.prova {
    display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;
    margin-bottom: 30px; padding-bottom: 20px; border-bottom: 2px dashed var(--borda);
  }

  .titulo {
    font-size: 24px; font-weight: 800; margin: 0; color: var(--azul);
    display: flex; align-items: center; gap: 10px; font-family: 'Questrial', sans-serif;
  }

  .btns { display: flex; gap: 12px; }

  /* Botões Premium */
  .btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 8px;
    height: 42px; padding: 0 16px; font-size: 15px; font-weight: bold;
    border-radius: 10px; cursor: pointer; transition: all .2s ease;
    text-decoration: none;
  }
  
  .btn-voltar { background: #f4f6fa; color: #4a5568; border: 1px solid #cbd5e0; }
  .btn-voltar:hover { background: #e2e8f0; color: #1a202c; transform: translateY(-2px); }
  
  .btn-imprimir { background: var(--azul); color: #fff; border: none; box-shadow: 0 4px 10px rgba(26,58,124,0.2); }
  .btn-imprimir:hover { background: #122859; transform: translateY(-2px); box-shadow: 0 6px 15px rgba(26,58,124,0.3); }

  /* Grid Masonry (Colunas) */
  .gabarito-grid {
    display: block;
    column-width: 260px;
    column-gap: 20px;
    column-fill: balance;
    max-width: 100%;
  }

  .gab-item {
    break-inside: avoid;
    background: #f8fafc; border: 1px solid var(--borda); border-radius: 12px;
    padding: 12px 15px; margin-bottom: 15px;
    display: grid; grid-template-columns: 35px 1fr; align-items: center; gap: 10px;
    transition: all 0.3s ease;
  }
  
  .gab-item:hover {
    background: #fff; border-color: #cbd5e0; box-shadow: 0 4px 12px rgba(26,58,124,0.05); transform: translateY(-2px);
  }

  .gab-num { font-weight: 800; color: #4a5568; text-align: center; font-size: 16px; }

  .gab-bubbles {
    display: grid; grid-template-columns: repeat(4, minmax(28px, 1fr));
    gap: 8px; align-items: center; justify-items: center;
  }

  .bubble {
    width: 32px; height: 32px; border: 2px solid #cbd5e0; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-weight: 800; color: #a0aec0; background: #fff; font-size: 14px;
    transition: all 0.2s ease;
  }

  .bubble.sel {
    background: var(--azul); border-color: var(--azul); color: #fff;
    box-shadow: 0 4px 8px rgba(26,58,124,0.2);
  }

  @media (max-width: 1024px) {
    .gabarito-grid { column-width: 240px; column-gap: 15px; }
  }
  @media (max-width: 640px) {
    .gabarito-grid { column-width: 100%; }
    .header.prova { flex-direction: column; align-items: flex-start; }
    .btns { width: 100%; justify-content: stretch; }
    .btn { flex: 1; }
  }

  /* Classe para o JS redimensionar na impressão */
  .print-sheet {
    transform: scale(var(--print-scale, 1));
    transform-origin: top center;
  }

  /* Classe para simular layout de impressão e medir conteúdo */
  .preprint {
    background: #fff !important; box-shadow: none !important; border-radius: 0 !important;
    margin: 0 auto !important; padding: 10mm !important; max-width: 210mm !important;
  }
  .preprint .gabarito-grid {
    display: block !important; column-count: 4 !important; column-gap: 5mm !important;
    column-fill: balance !important; max-width: 100% !important;
  }
  .preprint .gab-item {
    break-inside: avoid; margin: 0 0 3.5mm 0; padding: 4mm;
    border: 1px solid #e6eaf0; border-radius: 6px; background: #fff;
    width: 100% !important; min-width: 0 !important; box-sizing: border-box;
    display: grid; grid-template-columns: 30px 1fr; align-items: center; gap: 6px;
  }
  .preprint .gab-bubbles { gap: 2.8mm; }
  .preprint .bubble { width: 7mm; height: 7mm; border-width: 0.35mm; font-size: 10pt; }

  /* =========================
     ESTILOS DE IMPRESSÃO (A4)
     ========================= */
  @media print {
    html, body { background: #fff !important; margin: 0 !important; padding: 0 !important; }
    .wrapper { box-shadow: none; border-radius: 0; margin: 0; padding: 0; max-width: none;}
    .wrapper::before { display: none; }
    .btns { display: none !important; }
    
    header.prova { border-bottom: 2px solid #000; margin-bottom: 15px; padding-bottom: 10px; }
    .titulo { color: #000; font-size: 20px;}
    
    .gabarito-grid { display: block; column-count: 4; column-gap: 15px; --gab-rows: 25; }
    .gab-item { break-inside: avoid; margin-bottom: 10px; padding: 5px; min-width: auto; background: transparent; border: 1px solid #000;}
    .gab-num { color: #000; font-size: 14px;}
    
    .gab-bubbles { grid-template-columns: repeat(4, 1fr); gap: 5px; }
    .bubble { width: 20px; height: 20px; border: 1.5px solid #000; font-size: 10px; background: #fff; color: #000;}
    
    .bubble.sel {
      background: #000 !important; border-color: #000 !important; color: #fff !important;
      -webkit-print-color-adjust: exact; print-color-adjust: exact; box-shadow: none;
    }
  }
</style>
</head>
<body>
  
  <div class="wrapper" id="wrap">
    <header class="prova">
      <h1 class="titulo"><i class="fas fa-list-ol"></i> <?= htmlspecialchars($formTitulo) ?> — Gabarito</h1>
      <div class="btns">
        <a href="javascript:history.back()" class="btn btn-voltar" title="Voltar">
          <i class="fas fa-arrow-left"></i> Voltar
        </a>
        <button class="btn btn-imprimir" id="btnPrint" type="button" title="Imprimir gabarito">
          <i class="fas fa-print"></i> Imprimir
        </button>
      </div>
    </header>

    <div class="gabarito-grid">
      <?php if (empty($qs)): ?>
        <div class="gab-item" style="grid-template-columns: 1fr; text-align: center; color: #718096; font-weight: bold;">
          Sem questões cadastradas na prova.
        </div>
      <?php else: ?>
        <?php foreach ($qs as $num => $q):
          // Determina qual alternativa está correta
          $correta = null;
          foreach ($q['alts'] as $alt) {
            if ($alt['correta']) {
              $correta = $alt['letra'];
              break;
            }
          }
        ?>
          <div class="gab-item">
            <span class="gab-num"><?= (int)$num ?></span>
            <div class="gab-bubbles">
              <?php foreach (['A','B','C','D'] as $L): ?>
                <div class="bubble <?= ($correta === $L ? 'sel' : '') ?>"><?= $L ?></div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

<script>
// Converte milímetros para pixels para cálculo do tamanho na impressão
const mm = v => v * 3.7795275591;

// Mede o tamanho do conteúdo e calcula escala para caber numa página A4
function measureAndScale() {
  const wrap = document.getElementById('wrap');
  if (!wrap) return 1;

  // Aplica classe que simula layout da impressão para medir corretamente
  wrap.classList.add('preprint');

  // Altura útil da página A4 (297mm - 20mm margem)
  const pageHeightPx = mm(297 - 20);
  const buffer = mm(6);
  const limit = pageHeightPx - buffer;

  // Remove escala anterior e classe de impressão
  document.documentElement.style.removeProperty('--print-scale');
  wrap.classList.remove('print-sheet');

  // Mede altura do conteúdo com layout simulado
  const contentHeight = wrap.scrollHeight;

  let scale = 1;
  if (contentHeight > limit) {
    scale = limit / contentHeight;
    // Limite mínimo para legibilidade
    if (scale < 0.45) scale = 0.45;
  }

  // Aplica a escala calculada para caber na página
  document.documentElement.style.setProperty('--print-scale', scale.toString());
  wrap.classList.remove('preprint');
  wrap.classList.add('print-sheet');

  return scale;
}

// Função chamada para preparar e iniciar impressão
function prepareAndPrint() {
  measureAndScale();
  requestAnimationFrame(() => {
    requestAnimationFrame(() => {
      setTimeout(() => window.print(), 60);
    });
  });
}

// Configura o botão imprimir para usar a função prepareAndPrint
document.getElementById('btnPrint')?.addEventListener('click', prepareAndPrint);

// Aplica escala automática quando usar Ctrl+P ou menu imprimir do navegador
window.addEventListener('beforeprint', measureAndScale);
</script>

<script>
    // Atualiza Favicon de acordo com o tema do SO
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
</body>
</html>