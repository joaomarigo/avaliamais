<script>
  // Sidebar toggle
  const hamburger = document.getElementById('hamburger');
  const closeSidebar = document.getElementById('closeSidebar');
  const sidebar = document.getElementById('sidebar');
  if(hamburger && closeSidebar && sidebar) {
    hamburger.addEventListener('click', () => sidebar.classList.add('active'));
    closeSidebar.addEventListener('click', () => sidebar.classList.remove('active'));
    document.addEventListener('click', (e) => {
      if (!sidebar.contains(e.target) && !hamburger.contains(e.target)) sidebar.classList.remove('active');
    });
  }

  // Menu perfil toggle
  const perfilBtn = document.getElementById('perfilBtn');
  const menuPerfil = document.getElementById('menuPerfil');
  const closePerfil = document.getElementById('closePerfil');
  if(perfilBtn && menuPerfil) {
    perfilBtn.addEventListener('click', (e) => { e.stopPropagation(); menuPerfil.classList.toggle('active'); });
    if (closePerfil) closePerfil.addEventListener('click', () => menuPerfil.classList.remove('active'));
    document.addEventListener('click', (e) => {
      if (!menuPerfil.contains(e.target) && !perfilBtn.contains(e.target)) menuPerfil.classList.remove('active');
    });
  }

  // Calendário dinâmico
  function gerarCalendario() {
    const calEl = document.getElementById("calendario");
    if(!calEl) return;
    
    const hoje = new Date();
    const mes = hoje.getMonth(), ano = hoje.getFullYear(), diaAtual = hoje.getDate();
    const primeiroDia = new Date(ano, mes, 1).getDay(), ultimoDia = new Date(ano, mes + 1, 0).getDate();
    const nomesMeses = ["Janeiro","Fevereiro","Março","Abril","Maio","Junho","Julho","Agosto","Setembro","Outubro","Novembro","Dezembro"];

    let html = `<h3>${nomesMeses[mes]} de ${ano}</h3><table><thead><tr>`;
    const diasSemana = ["Dom","Seg","Ter","Qua","Qui","Sex","Sab"];
    diasSemana.forEach(d => html += `<th>${d}</th>`);
    html += "</tr></thead><tbody><tr>";

    for (let i = 0; i < primeiroDia; i++) html += "<td></td>";
    for (let dia = 1; dia <= ultimoDia; dia++) {
      if ((primeiroDia + dia - 1) % 7 === 0 && dia > 1) html += "</tr><tr>";
      const classeHoje = (dia === diaAtual) ? 'hoje' : '';
      html += `<td class="${classeHoje}">${dia}</td>`;
    }
    html += "</tr></tbody></table>";
    calEl.innerHTML = html;
  }
  gerarCalendario();
</script>
